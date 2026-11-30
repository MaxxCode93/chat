<?php
require_once __DIR__ . '/../bootstrap.php';

function download(string $u, string $f): void
{
    // +------------------------------------------------------------------------+
    // @package CyberOne
    // Descarga de archivos adjuntos del chat.
    //
    // Antes: $path = "uploads/files/" . $_GET['u'] . "/" . $_GET['f'] . ".tmp";
    //        sin ningún saneado -> path traversal (../../config.php) y lectura de
    //        cualquier archivo del servidor.
    //
    // Ahora: nombre saneado + resolución con realpath() + comprobación de que el
    //        resultado sigue dentro de storage/public/files.
    // +------------------------------------------------------------------------+

    require_once XC_ROOT . '/app/lib/Security.php';

    $user = $u;
    $file = $f;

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

    $base = xc_path('public/files');
    $path = xc_safe_file_path($base . '/' . $user, $fileName);

    if ($path === null) {
        http_response_code(404);
        exit('Archivo no encontrado.');
    }

    xc_stream_file($path, $file);
}
