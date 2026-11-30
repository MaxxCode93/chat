<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Home — portada del sitio.
// |
// | Sustituye a home.php + func.inc.php::checkinstall().
// | Misma lógica de siempre:
// |   - sin ONLINE_YES  -> plantilla de mantenimiento
// |   - sin INSTALL_YES -> redirige al instalador
// |   - si todo está ok  -> chat
// +------------------------------------------------------------------------+

require_once __DIR__ . '/../bootstrap.php';
require_once XC_ROOT . '/app/lib/helpers.php';

function index(): void
{
    // Sitio en mantenimiento
    if (!xc_flag('ONLINE_YES')) {
        xc_view('offline');

        return;
    }

    // Sin instalar
    if (!xc_flag('INSTALL_YES')) {
        header('Location: ' . xc_url('instalar'));
        exit;
    }

    // El token de la portada necesita una sesión con cookie. Iniciarla ANTES
    // de renderizar evita perder la cookie cuando output_buffering está a 0.
    xc_csrf_token();

    // Chat
    xc_view('home');
}
