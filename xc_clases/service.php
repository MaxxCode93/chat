<?php
// +------------------------------------------------------------------------+
// @package CyberOne
// Sirve las miniaturas de los avatares (thumbs/0, /1, /2).
//
// Antes: $fil = $pt[$_GET['src']] . $_GET['thumb'];  -> path traversal + el
//        índice "src" no se validaba (warning si no existía).
// Ahora: whitelist de directorios, nombre saneado y confinamiento con realpath.
// +------------------------------------------------------------------------+

require_once __DIR__ . '/../xc_include/security.php';

if (!isset($_GET['src'], $_GET['thumb'])) {
    http_response_code(400);
    exit;
}

$folders = [
    '0' => __DIR__ . '/../xc_uploads/thumbs/0',
    '1' => __DIR__ . '/../xc_uploads/thumbs/1',
    '2' => __DIR__ . '/../xc_uploads/thumbs/2',
];

$src = (string) $_GET['src'];
if (!isset($folders[$src])) {
    http_response_code(400);
    exit;
}

$thumb = xc_safe_filename((string) $_GET['thumb']);
if ($thumb === null || !preg_match('/^[A-Za-z0-9._-]+\.(png|jpe?g|gif|webp)$/i', $thumb)) {
    http_response_code(400);
    exit;
}

$path = xc_safe_file_path($folders[$src], $thumb);
if ($path === null) {
    http_response_code(404);
    exit;
}

$mime = 'application/octet-stream';
$info = @getimagesize($path);
if (is_array($info) && !empty($info['mime'])) {
    $mime = $info['mime'];
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Cache-Control: public, max-age=604800');
readfile($path);
