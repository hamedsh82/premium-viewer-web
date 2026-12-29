<?php
declare(strict_types=1);

// All operations on the same JSON record share one lock across both APIs.
function lock_documents(): void
{
    static $lock;
    $lock = fopen(__DIR__.'/../share-storage/.records.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) {
        http_response_code(503);
        exit;
    }
}

function viewer_admin(): bool
{
    session_start(['cookie_httponly'=>true, 'cookie_samesite'=>'Strict', 'read_and_close'=>true]);
    return !empty($_SESSION['panel_authenticated']) && ($_SERVER['HTTP_X_VIEWER_PANEL'] ?? '') === '1';
}

function configure_access(array &$record, array $body): void
{
    foreach (['starts','ends'] as $field) {
        $value = $body[$field] ?? null;
        if ($value !== null && (!is_int($value) || $value < 1 || $value > 253402300799)) {
            panel_error('تاریخ انتخاب‌شده معتبر نیست.');
        }
        $record[$field] = $value;
    }
    if ($record['starts'] && $record['ends'] && $record['starts'] >= $record['ends']) {
        panel_error('زمان پایان باید بعد از شروع باشد.');
    }
    if (isset($body['pin'])) {
        $pin = $body['pin'];
        if (!is_string($pin) || ($pin !== '' && !preg_match('/^[0-9]{4}$/D', $pin))) {
            panel_error('رمز باید چهار رقم باشد.');
        }
        unset($record['pinHash'], $record['grantKey'], $record['attempts']);
        if ($pin !== '') {
            $record['pinHash'] = password_hash($pin, PASSWORD_DEFAULT);
            $record['grantKey'] = bin2hex(random_bytes(32));
        }
    }
}

function view_gate(string $gate, int $until = 0): void
{
    share_json_response(['ok'=>false,'gate'=>$gate,'serverTime'=>time(),'until'=>$until], 403);
}

function check_view_access(array $record, array $body): void
{
    $now = time();
    if (($record['starts'] ?? 0) > $now) view_gate('waiting', $record['starts']);
    if (($record['ends'] ?? PHP_INT_MAX) <= $now) view_gate('expired');
    if (empty($record['pinHash'])) return;

    $cookie = 'viewer_'.$record['id'];
    $sign = static fn($until) => hash_hmac('sha256', $record['viewCode'].'|'.$until, $record['grantKey']);
    [$until, $tag] = array_pad(explode('.', (string)($_COOKIE[$cookie] ?? ''), 2), 2, '');
    if ((int)$until > $now && hash_equals($sign($until), $tag)) return;

    $attempts = $record['attempts'] ?? [];
    if (($attempts['until'] ?? 0) <= $now) $attempts = ['until'=>$now+300,'count'=>0];
    if ($attempts['count'] >= 8) view_gate('limited', $attempts['until']);
    if (!isset($body['pin'])) view_gate('pin');
    $pin = $body['pin'];
    if (!is_string($pin) || !preg_match('/^[0-9]{4}$/D', $pin) || !password_verify($pin, $record['pinHash'])) {
        $attempts['count']++;
        $record['attempts'] = $attempts;
        share_save_record($record);
        view_gate('wrong');
    }
    if (isset($record['attempts'])) {
        unset($record['attempts']);
        share_save_record($record);
    }
    $until = $now + 30*86400;
    setcookie($cookie, $until.'.'.$sign($until), [
        'expires'=>$until,'path'=>dirname($_SERVER['SCRIPT_NAME']).'/',
        'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly'=>true,'samesite'=>'Lax',
    ]);
}
