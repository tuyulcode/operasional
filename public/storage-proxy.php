<?php

$candidates = [
    __DIR__ . '/storage/app/public',
    __DIR__ . '/../storage/app/public',
];

$base = null;

foreach ($candidates as $candidate) {
    $real = realpath($candidate);

    if ($real !== false) {
        $base = $real;
        break;
    }
}

$rel = ltrim($_GET['path'] ?? '', '/');

if ($base === null || $rel === '') {
    http_response_code(404);
    exit('File tidak ditemukan');
}

$full = realpath($base . DIRECTORY_SEPARATOR . $rel);
$basePrefix = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
$fullPrefix = rtrim(str_replace('/', DIRECTORY_SEPARATOR, (string) $full), DIRECTORY_SEPARATOR);

if (
    $full === false
    || ! str_starts_with(strtolower($fullPrefix), strtolower($basePrefix))
    || ! is_file($full)
) {
    http_response_code(404);
    exit('File tidak ditemukan');
}

$mime = function_exists('mime_content_type') ? mime_content_type($full) : 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($full));
header('Content-Disposition: inline; filename="' . basename($full) . '"');
readfile($full);
exit;
