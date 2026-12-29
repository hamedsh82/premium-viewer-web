<?php
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

require_once __DIR__.'/files.php';
require_once __DIR__.'/access.php';
require_once __DIR__.'/analytics.php';
if (is_file(__DIR__.'/panel-local.php')) require __DIR__.'/panel-local.php';
if (!defined('PANEL_USERNAME')) define('PANEL_USERNAME', getenv('PANEL_USERNAME') ?: '');
if (!defined('PANEL_PASSWORD')) define('PANEL_PASSWORD', getenv('PANEL_PASSWORD') ?: '');
const PANEL_SHARE_STORAGE_DIR = __DIR__ . '/../share-storage/documents';
const PANEL_SHARE_CODES_DIR = __DIR__ . '/../share-storage/codes';

function panel_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function panel_error(string $message, int $status = 400): void
{
    panel_json(['ok' => false, 'error' => $message], $status);
}

function panel_body(): array
{
    $raw = file_get_contents('php://input') ?: '';
    if ($raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        panel_error('درخواست انجام نشد.', 400);
    }
    return $data;
}

function panel_require_auth(): void
{
    if (empty($_SESSION['panel_authenticated'])) {
        panel_error('Authentication required.', 401);
    }
}

function panel_random_token(int $bytes = 32): string
{
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}

function panel_hash_token(string $token): string
{
    return hash('sha256', $token);
}

function panel_is_safe_id(string $id): bool
{
    return (bool) preg_match('/^[A-Za-z0-9_-]{18,80}$/', $id);
}

function panel_is_safe_code(string $code): bool
{
    return (bool) preg_match('/^[A-Za-z0-9_-]{12,48}$/', $code);
}

function panel_ensure_storage(): void
{
    if (!is_dir(PANEL_SHARE_STORAGE_DIR) && !mkdir(PANEL_SHARE_STORAGE_DIR, 0750, true) && !is_dir(PANEL_SHARE_STORAGE_DIR)) {
        panel_error('ذخیره انجام نشد. دسترسی پوشه را بررسی کنید.', 500);
    }
    if (!is_dir(PANEL_SHARE_CODES_DIR) && !mkdir(PANEL_SHARE_CODES_DIR, 0750, true) && !is_dir(PANEL_SHARE_CODES_DIR)) {
        panel_error('ذخیره انجام نشد. دسترسی پوشه را بررسی کنید.', 500);
    }
}

function panel_document_path(string $id): string
{
    if (!panel_is_safe_id($id)) {
        panel_error('درخواست انجام نشد.', 400);
    }
    return PANEL_SHARE_STORAGE_DIR . '/' . $id . '.json';
}

function panel_code_path(string $code): string
{
    if (!panel_is_safe_code($code)) {
        panel_error('درخواست انجام نشد.', 400);
    }
    return PANEL_SHARE_CODES_DIR . '/' . panel_hash_token($code) . '.json';
}

function panel_load_record(string $id): array
{
    $path = panel_document_path($id);
    if (!is_file($path)) {
        panel_error('سند پیدا نشد یا دسترسی لغو شده است.', 404);
    }
    $record = json_decode(file_get_contents($path) ?: '', true);
    if (!is_array($record) || empty($record['id'])) {
        panel_error('درخواست انجام نشد.', 500);
    }
    return $record;
}

function panel_save_record(array $record): void
{
    panel_ensure_storage();
    $path = panel_document_path((string) $record['id']);
    $tmpPath = $path . '.tmp.' . bin2hex(random_bytes(8));
    $json = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false || file_put_contents($tmpPath, $json, LOCK_EX) === false) {
        panel_error('ذخیره انجام نشد. دسترسی پوشه را بررسی کنید.', 500);
    }
    @chmod($tmpPath, 0640);
    if (!rename($tmpPath, $path)) {
        @unlink($tmpPath);
        panel_error('درخواست انجام نشد.', 500);
    }
}

function panel_save_code(string $code, string $id, string $mode): void
{
    panel_ensure_storage();
    $payload = [
        'id' => $id,
        'mode' => $mode,
        'createdAt' => gmdate('c'),
    ];
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents(panel_code_path($code), $json, LOCK_EX) === false) {
        panel_error('ذخیره انجام نشد. دسترسی پوشه را بررسی کنید.', 500);
    }
}

function panel_delete_code(?string $code): void
{
    if (!$code || !panel_is_safe_code($code)) {
        return;
    }
    $path = panel_code_path($code);
    if (is_file($path)) {
        @unlink($path);
    }
}

function panel_random_code(): string
{
    for ($attempt = 0; $attempt < 10; $attempt += 1) {
        $code = panel_random_token(11);
        if (!is_file(panel_code_path($code))) {
            return $code;
        }
    }
    panel_error('درخواست انجام نشد.', 500);
}

function panel_attach_codes(array &$record): bool
{
    $changed = false;
    $id = (string) ($record['id'] ?? '');
    if ($id === '') {
        panel_error('درخواست انجام نشد.', 500);
    }

    if (empty($record['viewCode']) || !panel_is_safe_code((string) $record['viewCode'])) {
        $record['viewCode'] = panel_random_code();
        $record['viewCodeHash'] = panel_hash_token((string) $record['viewCode']);
        panel_save_code((string) $record['viewCode'], $id, 'view');
        $changed = true;
    } elseif (!is_file(panel_code_path((string) $record['viewCode']))) {
        panel_save_code((string) $record['viewCode'], $id, 'view');
    }

    if (empty($record['editCode']) || !panel_is_safe_code((string) $record['editCode'])) {
        $record['editCode'] = panel_random_code();
        $record['editCodeHash'] = panel_hash_token((string) $record['editCode']);
        panel_save_code((string) $record['editCode'], $id, 'edit');
        $changed = true;
    } elseif (!is_file(panel_code_path((string) $record['editCode']))) {
        panel_save_code((string) $record['editCode'], $id, 'edit');
    }

    return $changed;
}

function panel_base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $root = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/api/panel-share.php'))), '/');
    return $scheme . '://' . $host . ($root === '' ? '' : $root) . '/';
}

function panel_share_url(string $code): string
{
    return panel_base_url() . '#s/' . rawurlencode($code);
}

function panel_excerpt(string $content): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $content) ?: '');
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, 160);
    }
    return substr($text, 0, 160);
}

function panel_public_record(array $record): array
{
    panel_attach_codes($record);
    $content = (string) ($record['content'] ?? '');
    return [
        'id' => (string) $record['id'],
        'title' => (string) ($record['title'] ?? 'بدون عنوان'),
        'createdAt' => $record['createdAt'] ?? null,
        'updatedAt' => $record['updatedAt'] ?? null,
        'bytes' => (int) ($record['bytes'] ?? strlen($content)),
        'contentHash' => (string) ($record['contentHash'] ?? panel_hash_token($content)),
        'paused' => !empty($record['paused']),
        'starts' => $record['starts'] ?? null,
        'ends' => $record['ends'] ?? null,
        'protected' => !empty($record['pinHash']),
        'excerpt' => panel_excerpt($content),
        'viewUrl' => panel_share_url((string) $record['viewCode']),
        'editUrl' => panel_share_url((string) $record['editCode']),
    ];
}

function panel_list_documents(): void
{
    panel_ensure_storage();
    $items = [];
    foreach (glob(PANEL_SHARE_STORAGE_DIR . '/*.json') ?: [] as $path) {
        $record = json_decode(file_get_contents($path) ?: '', true);
        if (!is_array($record) || empty($record['id'])) {
            continue;
        }
        $changed = panel_attach_codes($record);
        if ($changed) {
            panel_save_record($record);
        }
        $items[] = panel_public_record($record);
    }

    usort($items, function(array $a, array $b): int {
        return [$b['createdAt'] ?? '',$b['id']] <=> [$a['createdAt'] ?? '',$a['id']];
    });

    panel_json(['ok' => true, 'documents' => $items, 'baseUrl' => panel_base_url()]);
}

function panel_regenerate(array $body): void
{
    $id = (string) ($body['id'] ?? '');
    $mode = (string) ($body['mode'] ?? 'both');
    if (!in_array($mode, ['view', 'edit', 'both'], true)) {
        panel_error('درخواست انجام نشد.', 400);
    }

    $record = panel_load_record($id);
    panel_attach_codes($record);

    if ($mode === 'view' || $mode === 'both') {
        panel_delete_code((string) ($record['viewCode'] ?? ''));
        $record['viewCode'] = panel_random_code();
        $record['viewCodeHash'] = panel_hash_token((string) $record['viewCode']);
        $record['readTokenHash'] = panel_hash_token(panel_random_token(32));
        panel_save_code((string) $record['viewCode'], $id, 'view');
    }

    if ($mode === 'edit' || $mode === 'both') {
        panel_delete_code((string) ($record['editCode'] ?? ''));
        $record['editCode'] = panel_random_code();
        $record['editCodeHash'] = panel_hash_token((string) $record['editCode']);
        $record['writeTokenHash'] = panel_hash_token(panel_random_token(32));
        panel_save_code((string) $record['editCode'], $id, 'edit');
    }

    $record['updatedAt'] = gmdate('c');
    $record['linkUpdatedAt'] = $record['updatedAt'];
    panel_save_record($record);
    panel_json(['ok' => true, 'document' => panel_public_record($record)]);
}

function panel_revoke(array $body): void
{
    $id = (string) ($body['id'] ?? '');
    $record = panel_load_record($id);
    panel_delete_code((string) ($record['viewCode'] ?? ''));
    panel_delete_code((string) ($record['editCode'] ?? ''));
    $path = panel_document_path($id);
    if (is_file($path) && !unlink($path)) {
        panel_error('درخواست انجام نشد.', 500);
    }
    panel_json(['ok' => true, 'id' => $id, 'revoked' => true]);
}

function panel_pause(array $body): void
{
    $id = (string) ($body['id'] ?? '');
    $paused = !empty($body['paused']);
    $record = panel_load_record($id);
    panel_attach_codes($record);
    $record['paused'] = $paused;
    $record['updatedAt'] = gmdate('c');
    panel_save_record($record);
    panel_json(['ok' => true, 'document' => panel_public_record($record)]);
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    panel_json(['ok' => true]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    panel_error('درخواست انجام نشد.', 405);
}

$action = (string) ($_GET['action'] ?? '');
$body = panel_body();

try {
    if ($action === 'login') {
        $username = (string) ($body['username'] ?? '');
        $password = (string) ($body['password'] ?? '');
        if (PANEL_USERNAME !== '' && hash_equals(PANEL_USERNAME, $username) &&
            (defined('PANEL_PASSWORD_HASH') ? password_verify($password, PANEL_PASSWORD_HASH)
                : (PANEL_PASSWORD !== '' && hash_equals(PANEL_PASSWORD, $password)))) {
            session_regenerate_id(true);
            $_SESSION['panel_authenticated'] = true;
            panel_json(['ok' => true]);
        }
        panel_error('نام کاربری یا رمز عبور اشتباه است.', 401);
    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        panel_json(['ok' => true]);
    }

    panel_require_auth();
    if ($action === 'reset-analytics') {
        if (($_SERVER['HTTP_X_VIEWER_PANEL'] ?? '') !== '1' || ($body['confirm'] ?? null) !== 'all-visits') {
            panel_error('درخواست پاک‌سازی تأیید نشده است.',403);
        }
        try {
            usage_db()->exec('DELETE FROM visits');
        } catch (Throwable $e) {
            panel_error('پاک‌سازی گزارش‌ها انجام نشد.',503);
        }
        panel_json(['ok'=>true]);
    }
    if ($action === 'analytics') {
        if (($_SERVER['HTTP_X_VIEWER_PANEL'] ?? '') !== '1') panel_error('درخواست نامعتبر است.',403);
        panel_ensure_storage();
        try {
            $rows = usage_report($body);
        } catch (Throwable $e) {
            panel_error('ذخیره‌سازی آمار در دسترس نیست. افزونهٔ SQLite و مجوز نوشتن را بررسی کنید.',503);
        }
        $titles = [];
        foreach (glob(PANEL_SHARE_STORAGE_DIR.'/*.json') ?: [] as $path) {
            $doc = json_decode(file_get_contents($path),true);
            if (!empty($doc['id'])) $titles[$doc['id']] = $doc['title'] ?? 'بدون عنوان';
        }
        panel_json(['ok'=>true,'rows'=>$rows,'titles'=>$titles,'serverTime'=>time()]);
    }

    if ($action === 'files' || $action === 'delete-files') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_VIEWER_PANEL'] ?? '') !== '1') {
            panel_error('درخواست انجام نشد.', 403);
        }
        panel_files($body, $action === 'delete-files');
    }
    if (($_SERVER['HTTP_X_VIEWER_PANEL'] ?? '') !== '1') panel_error('درخواست نامعتبر است.',403);
    panel_ensure_storage();
    lock_documents();
    if ($action === 'access') {
        $record = panel_load_record((string)($body['id'] ?? ''));
        configure_access($record, $body);
        panel_save_record($record);
        panel_json(['ok'=>true,'document'=>panel_public_record($record)]);
    }
    if ($action === 'me') {
        panel_json(['ok' => true, 'authenticated' => true]);
    } elseif ($action === 'list') {
        panel_list_documents();
    } elseif ($action === 'regenerate') {
        panel_regenerate($body);
    } elseif ($action === 'pause') {
        panel_pause($body);
    } elseif ($action === 'revoke') {
        panel_revoke($body);
    } else {
        panel_error('درخواست انجام نشد.', 404);
    }
} catch (Throwable $error) {
    error_log('[panel-share.php] ' . $error->getMessage());
    panel_error('درخواست انجام نشد.', 500);
}
