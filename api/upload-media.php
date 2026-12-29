<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

require_once __DIR__.'/files.php';
const MEDIA_UPLOAD_ROOT = __DIR__ . '/../uploads/media';
const MEDIA_MAX_BYTES = 10_485_760; // 10 MiB

function media_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function media_error(string $message, int $status = 400): void
{
    media_json_response(['ok' => false, 'error' => $message], $status);
}

function media_ensure_storage(string $dir): void
{
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        media_error('ذخیره انجام نشد. دسترسی پوشه را بررسی کنید.', 500);
    }
}

function media_safe_base_name(string $name): string
{
    $name = preg_replace('/\.[^.]+$/', '', $name);
    $name = strtolower(trim((string) $name));
    $name = preg_replace('/[^a-z0-9_-]+/', '-', $name);
    $name = trim((string) $name, '-_');
    return $name !== '' ? substr($name, 0, 50) : 'image';
}

function media_public_url(string $relativePath): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api'));
    $basePath = preg_replace('#/api$#', '', $scriptDir);
    $basePath = $basePath === '/' ? '' : $basePath;
    return $scheme . '://' . $host . $basePath . '/' . ltrim($relativePath, '/');
}

function media_detect_type(string $tmpPath): array
{
    $info = @getimagesize($tmpPath);
    if (!is_array($info) || empty($info['mime'])) {
        media_error('تصویر معتبر با فرمت جی‌پی‌جی، پی‌ان‌جی، گیف یا وب‌پی انتخاب کنید.', 415);
    }

    $map = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    $mime = (string) $info['mime'];
    if (!isset($map[$mime])) {
        media_error('تصویر معتبر با فرمت جی‌پی‌جی، پی‌ان‌جی، گیف یا وب‌پی انتخاب کنید.', 415);
    }

    return [
        'mime' => $mime,
        'extension' => $map[$mime],
        'width' => (int) ($info[0] ?? 0),
        'height' => (int) ($info[1] ?? 0),
    ];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    media_error('درخواست انجام نشد.', 405);
}

$attachment = isset($_FILES['attachment']);
$field = $attachment ? 'attachment' : 'image';
if (empty($_FILES[$field]) || !is_array($_FILES[$field])) {
    media_error('فایلی دریافت نشد. محدودیت حجم سرور را بررسی کنید.', 400);
}

$file = $_FILES[$field];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    media_error('بارگذاری انجام نشد. محدودیت حجم سرور را بررسی کنید.', 400);
}

$size = (int) ($file['size'] ?? 0);
if ($size <= 0 || $size > MEDIA_MAX_BYTES) {
    media_error('حداکثر حجم مجاز ۱۰ مگابایت است.', 413);
}

$tmpPath = (string) ($file['tmp_name'] ?? '');
if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
    media_error('تصویر معتبر با فرمت جی‌پی‌جی، پی‌ان‌جی، گیف یا وب‌پی انتخاب کنید.', 400);
}

if ($attachment) upload_attachment($file);
$detected = media_detect_type($tmpPath);
$year = gmdate('Y');
$month = gmdate('m');
$targetDir = MEDIA_UPLOAD_ROOT . '/' . $year . '/' . $month;
media_ensure_storage($targetDir);

$originalName = (string) ($file['name'] ?? 'image');
$safeName = media_safe_base_name($originalName);
$storedName = $safeName . '-' . bin2hex(random_bytes(8)) . '.' . $detected['extension'];
$targetPath = $targetDir . '/' . $storedName;

if (!move_uploaded_file($tmpPath, $targetPath)) {
    media_error('تصویر معتبر با فرمت جی‌پی‌جی، پی‌ان‌جی، گیف یا وب‌پی انتخاب کنید.', 500);
}
@chmod($targetPath, 0644);

$relativePath = 'uploads/media/' . $year . '/' . $month . '/' . $storedName;

media_json_response([
    'ok' => true,
    'url' => media_public_url($relativePath),
    'relativeUrl' => $relativePath,
    'name' => $storedName,
    'originalName' => $originalName,
    'mime' => $detected['mime'],
    'bytes' => $size,
    'width' => $detected['width'],
    'height' => $detected['height'],
]);
