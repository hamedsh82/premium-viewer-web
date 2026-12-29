<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

const SHARE_STORAGE_DIR = __DIR__ . '/../share-storage/documents';
const SHARE_CODES_DIR = __DIR__ . '/../share-storage/codes';
const SHARE_MAX_CONTENT_BYTES = 10_485_760; // 10 MiB
const SHARE_MAX_TITLE_BYTES = 180;

function share_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function share_error(string $message, int $status = 400): void
{
    share_json_response(['ok' => false, 'error' => $message], $status);
}

function share_ensure_storage(): void
{
    if (!is_dir(SHARE_STORAGE_DIR) && !mkdir(SHARE_STORAGE_DIR, 0750, true) && !is_dir(SHARE_STORAGE_DIR)) {
        share_error('ذخیره انجام نشد. دسترسی پوشه را بررسی کنید.', 500);
    }

    if (!is_dir(SHARE_CODES_DIR) && !mkdir(SHARE_CODES_DIR, 0750, true) && !is_dir(SHARE_CODES_DIR)) {
        share_error('ذخیره انجام نشد. دسترسی پوشه را بررسی کنید.', 500);
    }
}

function share_random_token(int $bytes = 32): string
{
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}

function share_hash_token(string $token): string
{
    return hash('sha256', $token);
}

function share_is_safe_id(string $id): bool
{
    return (bool) preg_match('/^[A-Za-z0-9_-]{18,80}$/', $id);
}

function share_is_safe_code(string $code): bool
{
    return (bool) preg_match('/^[A-Za-z0-9_-]{12,48}$/', $code);
}

function share_document_path(string $id): string
{
    if (!share_is_safe_id($id)) {
        share_error('درخواست انجام نشد.', 400);
    }
    return SHARE_STORAGE_DIR . '/' . $id . '.json';
}

function share_code_path(string $code): string
{
    if (!share_is_safe_code($code)) {
        share_error('درخواست انجام نشد.', 400);
    }
    return SHARE_CODES_DIR . '/' . share_hash_token($code) . '.json';
}

function share_request_body(): array
{
    $raw = file_get_contents('php://input') ?: '';
    if ($raw === '') {
        return [];
    }

    if (strlen($raw) > SHARE_MAX_CONTENT_BYTES + 4096) {
        share_error('حجم محتوا بیشتر از حد مجاز است.', 413);
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        share_error('درخواست انجام نشد.', 400);
    }

    return $data;
}

function share_load_record(string $id): array
{
    $path = share_document_path($id);
    if (!is_file($path)) {
        share_error('سند پیدا نشد یا دسترسی لغو شده است.', 404);
    }

    $raw = file_get_contents($path);
    $record = json_decode($raw ?: '', true);
    if (!is_array($record) || !isset($record['id'])) {
        share_error('درخواست انجام نشد.', 500);
    }

    return $record;
}

function share_save_record(array $record): void
{
    share_ensure_storage();
    $path = share_document_path((string) $record['id']);
    $tmpPath = $path . '.tmp.' . bin2hex(random_bytes(8));
    $json = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

    if ($json === false || file_put_contents($tmpPath, $json, LOCK_EX) === false) {
        share_error('ذخیره انجام نشد. دسترسی پوشه را بررسی کنید.', 500);
    }

    @chmod($tmpPath, 0640);
    if (!rename($tmpPath, $path)) {
        @unlink($tmpPath);
        share_error('درخواست انجام نشد.', 500);
    }
}

function share_save_code(string $code, string $id, string $mode): void
{
    share_ensure_storage();
    $path = share_code_path($code);
    $payload = [
        'id' => $id,
        'mode' => $mode,
        'createdAt' => gmdate('c'),
    ];
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents($path, $json, LOCK_EX) === false) {
        share_error('ذخیره انجام نشد. دسترسی پوشه را بررسی کنید.', 500);
    }
    @chmod($path, 0640);
}

function share_delete_code(?string $code): void
{
    if (!$code || !share_is_safe_code($code)) {
        return;
    }
    $path = share_code_path($code);
    if (is_file($path)) {
        @unlink($path);
    }
}

function share_load_code(string $code): array
{
    $path = share_code_path($code);
    if (!is_file($path)) {
        share_error('سند پیدا نشد یا دسترسی لغو شده است.', 404);
    }
    $raw = file_get_contents($path);
    $data = json_decode($raw ?: '', true);
    if (!is_array($data) || empty($data['id']) || empty($data['mode'])) {
        share_error('درخواست انجام نشد.', 500);
    }
    return $data;
}

function share_random_code(): string
{
    for ($attempt = 0; $attempt < 10; $attempt += 1) {
        $code = share_random_token(11);
        if (!is_file(share_code_path($code))) {
            return $code;
        }
    }
    share_error('درخواست انجام نشد.', 500);
}

function share_attach_codes(array &$record): bool
{
    $changed = false;
    $id = (string) ($record['id'] ?? '');
    if ($id === '') {
        share_error('درخواست انجام نشد.', 500);
    }

    if (empty($record['viewCode']) || !share_is_safe_code((string) $record['viewCode'])) {
        $record['viewCode'] = share_random_code();
        $record['viewCodeHash'] = share_hash_token((string) $record['viewCode']);
        share_save_code((string) $record['viewCode'], $id, 'view');
        $changed = true;
    } else {
        $record['viewCodeHash'] = $record['viewCodeHash'] ?? share_hash_token((string) $record['viewCode']);
        if (!is_file(share_code_path((string) $record['viewCode']))) {
            share_save_code((string) $record['viewCode'], $id, 'view');
        }
    }

    if (empty($record['editCode']) || !share_is_safe_code((string) $record['editCode'])) {
        $record['editCode'] = share_random_code();
        $record['editCodeHash'] = share_hash_token((string) $record['editCode']);
        share_save_code((string) $record['editCode'], $id, 'edit');
        $changed = true;
    } else {
        $record['editCodeHash'] = $record['editCodeHash'] ?? share_hash_token((string) $record['editCode']);
        if (!is_file(share_code_path((string) $record['editCode']))) {
            share_save_code((string) $record['editCode'], $id, 'edit');
        }
    }

    return $changed;
}

function share_normalized_title($title): string
{
    $title = trim((string) ($title ?? 'بدون عنوان'));
    if ($title === '') {
        return 'بدون عنوان';
    }

    if (function_exists('mb_strcut')) {
        return mb_strcut($title, 0, SHARE_MAX_TITLE_BYTES, 'UTF-8');
    }

    return substr($title, 0, SHARE_MAX_TITLE_BYTES);
}

function share_normalized_content($content): string
{
    $content = (string) ($content ?? '');
    if (strlen($content) > SHARE_MAX_CONTENT_BYTES) {
        share_error('حجم محتوا بیشتر از حد مجاز است.', 413);
    }

    if (strpos(substr($content, 0, 8192), "\0") !== false) {
        share_error('درخواست انجام نشد.', 415);
    }

    return $content;
}

function share_content_hash(string $content): string
{
    return hash('sha256', $content);
}

function share_can_read(array $record, string $token): bool
{
    $hash = share_hash_token($token);
    return hash_equals((string) ($record['readTokenHash'] ?? ''), $hash)
        || hash_equals((string) ($record['writeTokenHash'] ?? ''), $hash);
}

function share_can_write(array $record, string $token): bool
{
    return hash_equals((string) ($record['writeTokenHash'] ?? ''), share_hash_token($token));
}

function share_can_read_code(array $record, string $code): bool
{
    $hash = share_hash_token($code);
    return hash_equals((string) ($record['viewCodeHash'] ?? ''), $hash)
        || hash_equals((string) ($record['editCodeHash'] ?? ''), $hash)
        || hash_equals((string) ($record['viewCode'] ?? ''), $code)
        || hash_equals((string) ($record['editCode'] ?? ''), $code);
}

function share_can_write_code(array $record, string $code): bool
{
    $hash = share_hash_token($code);
    return hash_equals((string) ($record['editCodeHash'] ?? ''), $hash)
        || hash_equals((string) ($record['editCode'] ?? ''), $code);
}

function share_create_document(array $body): void
{
    $id = share_random_token(18);
    $readToken = share_random_token(32);
    $writeToken = share_random_token(32);
    $now = gmdate('c');
    $content = share_normalized_content($body['content'] ?? '');
    $contentHash = share_content_hash($content);

    $record = [
        'version' => 1,
        'id' => $id,
        'title' => share_normalized_title($body['title'] ?? null),
        'content' => $content,
        'contentHash' => $contentHash,
        'readTokenHash' => share_hash_token($readToken),
        'writeTokenHash' => share_hash_token($writeToken),
        'createdAt' => $now,
        'updatedAt' => $now,
        'paused' => false,
        'bytes' => strlen($content),
    ];
    share_attach_codes($record);

    share_save_record($record);

    share_json_response([
        'ok' => true,
        'id' => $id,
        'readToken' => $readToken,
        'writeToken' => $writeToken,
        'viewCode' => $record['viewCode'],
        'editCode' => $record['editCode'],
        'title' => $record['title'],
        'createdAt' => $record['createdAt'],
        'updatedAt' => $record['updatedAt'],
        'paused' => !empty($record['paused']),
        'bytes' => $record['bytes'],
        'contentHash' => $contentHash,
    ]);
}

function share_update_document(array $body): void
{
    $id = (string) ($body['id'] ?? '');
    $token = (string) ($body['token'] ?? '');
    $code = (string) ($body['code'] ?? '');

    if ($code !== '') {
        $codeInfo = share_load_code($code);
        $id = (string) $codeInfo['id'];
    }

    if ($id === '' || ($token === '' && $code === '')) {
        share_error('درخواست انجام نشد.', 400);
    }

    $record = share_load_record($id);
    $codesChanged = share_attach_codes($record);

    $canWrite = $token !== '' ? share_can_write($record, $token) : false;
    if (!$canWrite && $code !== '') {
        $canWrite = share_can_write_code($record, $code);
    }
    if (!$canWrite) {
        share_error('درخواست انجام نشد.', 403);
    }

    $content = share_normalized_content($body['content'] ?? '');
    $title = share_normalized_title($body['title'] ?? ($record['title'] ?? null));
    $contentHash = share_content_hash($content);
    $storedHash = (string) ($record['contentHash'] ?? share_content_hash((string) ($record['content'] ?? '')));

    if (!$codesChanged && $title === (string) ($record['title'] ?? 'بدون عنوان') && hash_equals($storedHash, $contentHash)) {
        share_json_response([
            'ok' => true,
            'id' => $record['id'],
            'viewCode' => $record['viewCode'],
            'editCode' => $record['editCode'],
            'title' => $record['title'],
            'updatedAt' => $record['updatedAt'] ?? null,
            'paused' => !empty($record['paused']),
            'bytes' => (int) ($record['bytes'] ?? strlen($content)),
            'contentHash' => $contentHash,
            'noChange' => true,
        ]);
    }

    $record['title'] = $title;
    $record['content'] = $content;
    $record['contentHash'] = $contentHash;
    $record['updatedAt'] = gmdate('c');
    $record['bytes'] = strlen($content);

    share_save_record($record);

    share_json_response([
        'ok' => true,
        'id' => $record['id'],
        'viewCode' => $record['viewCode'],
        'editCode' => $record['editCode'],
        'title' => $record['title'],
        'updatedAt' => $record['updatedAt'],
        'paused' => !empty($record['paused']),
        'bytes' => $record['bytes'],
        'contentHash' => $contentHash,
        'noChange' => false,
    ]);
}

function share_load_document(array $body): void
{
    $id = (string) ($body['id'] ?? '');
    $token = (string) ($body['token'] ?? '');
    $code = (string) ($body['code'] ?? '');
    $mode = 'view';

    if ($code !== '') {
        $codeInfo = share_load_code($code);
        $id = (string) $codeInfo['id'];
        $mode = (string) $codeInfo['mode'];
    }

    if ($id === '' || ($token === '' && $code === '')) {
        share_error('درخواست انجام نشد.', 400);
    }

    $record = share_load_record($id);
    $codesChanged = share_attach_codes($record);

    $canRead = $token !== '' ? share_can_read($record, $token) : false;
    if (!$canRead && $code !== '') {
        $canRead = share_can_read_code($record, $code);
    }
    if (!$canRead) {
        share_error('سند پیدا نشد یا دسترسی لغو شده است.', 403);
    }

    if ($codesChanged) {
        share_save_record($record);
    }

    $canEdit = $code !== '' ? share_can_write_code($record, $code) : share_can_write($record, $token);

    if (!empty($record['paused'])) {
        share_error('نمایش سند موقتاً متوقف شده است.', 403);
    }

    if (!$canEdit) check_view_access($record, $body);
    share_json_response([
        'ok' => true,
        'ticket' => usage_open($id,$canEdit,$body),
        'ends' => $canEdit ? null : ($record['ends'] ?? null),
        'serverTime' => time(),
        'id' => $record['id'],
        'mode' => $mode,
        'viewCode' => $record['viewCode'],
        'editCode' => $canEdit ? $record['editCode'] : null,
        'title' => $record['title'] ?? 'بدون عنوان',
        'content' => $record['content'] ?? '',
        'createdAt' => $record['createdAt'] ?? null,
        'updatedAt' => $record['updatedAt'] ?? null,
        'bytes' => (int) ($record['bytes'] ?? strlen((string) ($record['content'] ?? ''))),
        'contentHash' => (string) ($record['contentHash'] ?? share_content_hash((string) ($record['content'] ?? ''))),
        'paused' => !empty($record['paused']),
        'permissions' => [
            'canEdit' => $canEdit,
        ],
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    share_json_response(['ok' => true]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    share_error('درخواست انجام نشد.', 405);
}

$action = (string) ($_GET['action'] ?? '');
$body = share_request_body();

require_once __DIR__.'/access.php';
require_once __DIR__.'/analytics.php';
try {
    if ($action === 'pulse') {
        usage_pulse($body);
        share_json_response(['ok'=>true]);
    }
    share_ensure_storage();
    $creating = $action === 'save' && empty($body['id']) && empty($body['code']);
    if ($creating && !viewer_admin()) share_error('فقط مدیر می‌تواند سند اشتراکی بسازد.', 403);
    lock_documents();
    if ($action === 'save') {
        if (!empty($body['id']) || !empty($body['code'])) {
            share_update_document($body);
        }
        share_create_document($body);
    } elseif ($action === 'load') {
        share_load_document($body);
    } else {
        share_error('درخواست انجام نشد.', 404);
    }
} catch (Throwable $error) {
    error_log('[share.php] ' . $error->getMessage());
    share_error('درخواست انجام نشد.', 500);
}
