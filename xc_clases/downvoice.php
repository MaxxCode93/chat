<?php
// +------------------------------------------------------------------------+
// @package CyberOne
// Descarga de notas de voz.
//
// Antes: $path = "../xc_uploads/record/" . $_GET['f'];  -> path traversal.
// Ahora: nombre saneado + confinamiento al directorio xc_uploads/record.
// +------------------------------------------------------------------------+

require_once __DIR__ . '/../xc_include/security.php';

$file = isset($_GET['f']) ? (string) $_GET['f'] : '';
$fileName = xc_safe_filename($file);

if ($fileName === null || !preg_match('/^[A-Za-z0-9._-]+\.wav$/i', $fileName)) {
    http_response_code(400);
    exit('Solicitud no valida.');
}

$path = xc_safe_file_path(__DIR__ . '/../xc_uploads/record', $fileName);

if ($path === null) {
    http_response_code(404);
    exit('Grabacion no encontrada.');
}

xc_stream_file($path, $fileName);
