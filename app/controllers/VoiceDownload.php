<?php
require_once __DIR__ . '/../bootstrap.php';

function download(string $f): void
{
    // +------------------------------------------------------------------------+
    // @package CyberOne
    // Descarga de notas de voz.
    //
    // Antes: $path = xc_path('public/voice') . '/' . $_GET['f'];  -> path traversal.
    // Ahora: nombre saneado + confinamiento al directorio storage/public/voice.
    // +------------------------------------------------------------------------+

    require_once XC_ROOT . '/app/lib/Security.php';

    $file = $f;
    $fileName = xc_safe_filename($file);

    if ($fileName === null || !preg_match('/^[A-Za-z0-9._-]+\.wav$/i', $fileName)) {
        http_response_code(400);
        exit('Solicitud no valida.');
    }

    $path = xc_safe_file_path(xc_path('public/voice'), $fileName);

    if ($path === null) {
        http_response_code(404);
        exit('Grabacion no encontrada.');
    }

    xc_stream_file($path, $fileName);
}
