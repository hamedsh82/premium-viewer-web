<?php
declare(strict_types=1);
require_once __DIR__.'/files.php';
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: sandbox; default-src 'none'");
$key = $_GET['file'] ?? '';
$name = is_string($key) ? attachment_name($key) : null;
if (!$name || !is_file($path = FILE_ROOT.'/'.$key.'.bin') || is_link($path)) {
    http_response_code(404);
    exit;
}
header('Content-Type: application/octet-stream');
header("Content-Disposition: attachment; filename*=UTF-8''".rawurlencode($name));
header('Content-Length: '.filesize($path));
readfile($path);
