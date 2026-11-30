<?php
// +------------------------------------------------------------------------+
// @package CyberOne
// Descarga de archivos adjuntos del chat.
//
// Antes: $path = "xc_uploads/files/" . $_GET['u'] . "/" . $_GET['f'] . ".tmp";
//        sin ningún saneado -> path traversal (../../config.php) y lectura de
//        cualquier archivo del servidor.
//
// Ahora: nombre saneado + resolución con realpath() + comprobación de que el
//        resultado sigue dentro de xc_uploads/files.
// +------------------------------------------------------------------------+

require_once __DIR__ . '/xc_include/security.php';

$user = isset($_GET['u']) ? (string) $_GET['u'] : '';
$file = isset($_GET['f']) ? (string) $_GET['f'] : '';

// El "u" es el id numérico del usuario; cualquier otra cosa se rechaza.
if (!preg_match('/^\d{1,10}$/', $user)) {
    http_response_code(400);
    exit('Solicitud no valida.');
}

$fileName = xc_safe_filename($file);
$fileName = xc_safe_filename($fileName . '.tmp');
if ($fileName === null) {
    http_response_code(400);
    exit('Solicitud no valida.');
}

$base = __DIR__ . '/xc_uploads/files';
$path = xc_safe_file_path($base . '/' . $user, $fileName);

if ($path === null) {
    http_response_code(404);
    exit('Archivo no encontrado.');
}

xc_stream_file($path, $file);
