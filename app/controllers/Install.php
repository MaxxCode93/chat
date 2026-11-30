<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Install — puerta de entrada al instalador.
// |
// | El asistente vive en install/index.php (HTML + lógica del formulario).
// | Aquí se valida que no se pueda ejecutar si el sitio ya está instalado.
// +------------------------------------------------------------------------+

require_once __DIR__ . '/../bootstrap.php';

function index(): void
{
    // Ya instalado: el asistente no debe ejecutarse.
    if (is_file(XC_ROOT . '/storage/INSTALL_YES')) {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">'
            . '<title>Ya instalado</title></head>'
            . '<body style="font-family:system-ui,sans-serif;text-align:center;padding:4rem">'
            . '<h1>El sitio ya está instalado</h1>'
            . '<p>Por seguridad, el instalador está deshabilitado.</p>'
            . '<p><a href="' . xc_url() . '">Ir al sitio</a></p>'
            . '</body></html>';

        return;
    }

    require XC_ROOT . '/install/index.php';
}
