<?php
declare(strict_types=1);

const FILE_ROOT = __DIR__ . '/../share-storage/files';
const MEDIA_ROOT = __DIR__ . '/../uploads/media';
const FILE_TYPES = 'pdf txt md markdown csv tsv json xml log yaml yml doc docx xls xlsx ppt pptx odt ods odp rtf epub zip rar 7z tar gz png jpg jpeg gif webp avif bmp ico mp3 wav ogg m4a mp4 webm mov mkv stl psd ai ttf woff woff2';

// Only opaque, server-generated names ever reach the filesystem.
function attachment_name(string $key): ?string
{
    if (!preg_match('/^[a-f0-9]{32}-([A-Za-z0-9_-]{1,192})$/D', $key, $parts)) return null;
    $name = base64_decode(strtr($parts[1], '-_', '+/'), true);
    if (!$name || !preg_match('/^[\pL\pM\pN ._()-]+$/uD', $name)) return null;
    return in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), explode(' ', FILE_TYPES), true) ? $name : null;
}

function upload_attachment(array $file): void
{
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, explode(' ', FILE_TYPES), true)) media_error('این نوع فایل پشتیبانی نمی‌شود.', 415);
    $stem = preg_replace('/[^\pL\pM\pN ._()-]+/u', '-', pathinfo($file['name'], PATHINFO_FILENAME));
    $stem = trim((string)$stem, '. ');
    while (strlen($stem) > 125) $stem = preg_replace('/.$/u', '', $stem);
    $name = ($stem ?: 'file') . '.' . $ext;
    $key = bin2hex(random_bytes(16)) . '-' . rtrim(strtr(base64_encode($name), '+/', '-_'), '=');
    media_ensure_storage(FILE_ROOT);
    if (!move_uploaded_file($file['tmp_name'], FILE_ROOT . '/' . $key . '.bin')) {
        media_error('ذخیرهٔ فایل انجام نشد.', 500);
    }
    media_json_response(['ok'=>true, 'attachment'=>true, 'name'=>$name,
        'url'=>media_public_url('api/download.php?file=' . $key), 'bytes'=>$file['size']]);
}

function panel_files(array $body, bool $delete): void
{
    $files = [];
    $paths = [];
    foreach ([FILE_ROOT=>'files', MEDIA_ROOT=>'media'] as $root=>$type) {
        if (!is_dir($root) || is_link($root)) continue;
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $item) {
            if (!$item->isFile() || $item->isLink()) continue;
            $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($root)+1));
            if ($type === 'files') {
                $key = $item->getBasename('.bin');
                if ($relative !== $key.'.bin' || !($name = attachment_name($key))) continue;
                $url = '../api/download.php?file='.$key;
            } else {
                if (!preg_match('~^\d{4}/\d{2}/[\w-]+\.(png|jpe?g|gif|webp)$~iD', $relative)) continue;
                $name = $item->getFilename();
                $url = '../uploads/media/'.$relative;
            }
            $id = $type.'/'.$relative;
            $paths[$id] = $item->getPathname();
            $files[$id] = ['id'=>$id, 'name'=>$name, 'url'=>$url, 'bytes'=>$item->getSize(),
                'date'=>gmdate('c', $item->getMTime()), 'ext'=>strtolower(pathinfo($name, PATHINFO_EXTENSION))];
        }
    }
    $failed = 0;
    if ($delete) {
        $ids = $body['ids'] ?? null;
        if (!is_array($ids) || !$ids) panel_error('فایلی انتخاب نشده است.');
        foreach ($ids as $id) {
            if (!is_string($id) || !isset($paths[$id])) panel_error('فهرست فایل‌ها را تازه کنید.', 409);
        }
        foreach (array_unique($ids) as $id) {
            if (@unlink($paths[$id])) unset($files[$id]);
            else $failed++;
        }
    }
    panel_json(['ok'=>true, 'files'=>array_values($files), 'failed'=>$failed]);
}
