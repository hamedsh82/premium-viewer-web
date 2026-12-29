<?php
// Statistics are optional. A storage failure must never block document access.
function usage_db(): PDO {
    $db = new PDO('sqlite:'.__DIR__.'/../share-storage/analytics.sqlite', null, null, [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT=>1
    ]);
    $db->exec('CREATE TABLE IF NOT EXISTS visits (
        ticket TEXT PRIMARY KEY, doc TEXT, visitor TEXT, mode TEXT, device TEXT,
        started INTEGER, seen INTEGER, seconds INTEGER DEFAULT 0,
        depth INTEGER DEFAULT 0, refreshes INTEGER DEFAULT 0
    )');
    $db->exec('CREATE INDEX IF NOT EXISTS visit_time ON visits(started)');
    return $db;
}

function usage_open(string $doc, bool $edit, array $body): ?string {
    $visitor = $body['visitor'] ?? '';
    if (!is_string($visitor) || !preg_match('/^[a-f0-9]{32}$/D',$visitor)) return null;
    try {
        $db = usage_db();
        $ticket = bin2hex(random_bytes(24));
        $now = time();
        $db->prepare('DELETE FROM visits WHERE started < ?')->execute([$now-90*86400]);
        $db->prepare('INSERT INTO visits(ticket,doc,visitor,mode,device,started,seen) VALUES(?,?,?,?,?,?,?)')
           ->execute([hash('sha256',$ticket),$doc,substr(hash('sha256',$visitor),0,16),
              $edit?'edit':'view',!empty($body['small'])?'small':'large',$now,$now]);
        return $ticket;
    } catch (Throwable $e) { error_log('Analytics unavailable'); return null; }
}

function usage_pulse(array $body): void {
    $ticket = $body['ticket'] ?? '';
    if (!is_string($ticket) || !preg_match('/^[a-f0-9]{48}$/D',$ticket)) return;
    $now = time();
    // Cumulative counters tolerate duplicate and out-of-order requests.
    usage_db()->prepare('UPDATE visits SET seen=?, seconds=max(seconds,min(CAST(? AS INTEGER),?-started)),
        depth=max(depth,min(100,CAST(? AS INTEGER))),refreshes=max(refreshes,min(CAST(? AS INTEGER),?-started+1))
        WHERE ticket=? AND started>=?')->execute([$now,(int)($body['seconds']??0),$now,
            (int)($body['depth']??0),(int)($body['refreshes']??0),$now,hash('sha256',$ticket),$now-86400]);
}

function usage_report(array $body): array {
    $days = max(1,min(90,(int)($body['days']??7)));
    $start = (new DateTimeImmutable('today',new DateTimeZone('Asia/Tehran')))->modify('-'.($days-1).' days');
    $db = usage_db();
    $db->prepare('DELETE FROM visits WHERE started < ?')->execute([time()-90*86400]);
    $query = $db->prepare("SELECT doc,visitor,mode,device,
        date(started,'unixepoch','+210 minutes') AS day,count(*) AS visits,
        sum(seconds) AS seconds,sum(refreshes) AS refreshes,sum(depth>=90) AS finished,
        max(depth) AS depth,min(started) AS first,max(seen) AS last
        FROM visits WHERE started>=? GROUP BY doc,visitor,mode,device,day ORDER BY last DESC");
    $query->execute([$start->getTimestamp()]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}
