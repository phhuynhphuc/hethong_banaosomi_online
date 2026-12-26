<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
$file = (string) ($_GET['file'] ?? '');
if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $file)) {
    http_response_code(404);
    exit();
}
$path = UPLOAD_DIR . '/' . $file;
if (!is_file($path)) {
    http_response_code(404);
    exit();
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code(404);
    exit();
}
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
header('Content-Length: ' . filesize($path));
readfile($path);
