<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | bootstrap.php — punto de arranque común.
// |
// | Debe incluirse como PRIMERA línea de cualquier controlador.
// | Resuelve, en cualquier subcarpeta del servidor (/chat/, /cualquiernombre/…):
// |
// |   XC_ROOT      ruta absoluta en disco del proyecto
// |   XC_BASE      ruta base pública ('' si está en la raíz, '/chat' si no)
// |   xc_url()     URL absoluta-portable a un recurso: xc_url('assets/js/x.js')
// |   xc_path()    ruta en disco dentro de storage/
// |   xc_asset()   igual que xc_url() pero para assets/
// |
// | Nada de Composer: las dependencias se cargan con require_once.
// +------------------------------------------------------------------------+

if (defined('XC_BOOTSTRAPPED')) {
    return;
}
define('XC_BOOTSTRAPPED', true);

// --- Rutas base -----------------------------------------------------------
define('XC_ROOT', dirname(__DIR__));

// --- Autoload propio ------------------------------------------------------
spl_autoload_register(static function (string $class): void {
    $map = [
        'Password'      => '/app/lib/Password.php',
        'Security'      => '/app/lib/Security.php',
        'GeoIP'         => '/app/lib/GeoIP.php',
        'ImageResizer'  => '/app/lib/ImageResizer.php',
        'Database'      => '/app/lib/Database.php',
        'Router'        => '/app/lib/Router.php',
    ];

    $class = ltrim($class, '\\');
    if (isset($map[$class])) {
        require_once XC_ROOT . $map[$class];
    }
});

require_once XC_ROOT . '/app/lib/Security.php';
require_once XC_ROOT . '/app/lib/Password.php';

// ---------------------------------------------------------------------------
// Detección de la ruta base pública.
//
// Ejemplos (documento servido por Apache con el proyecto en una subcarpeta):
//   /chat/index.php          -> XC_BASE = '/chat'
//   /cualquiernombre/index.php -> XC_BASE = '/cualquiernombre'
//   /index.php               -> XC_BASE = ''
// ---------------------------------------------------------------------------
if (!defined('XC_BASE')) {
    $script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', (string) $_SERVER['SCRIPT_NAME']) : '';

    // Con DirectoryIndex, SCRIPT_NAME es siempre la ruta del archivo
    // (/chat/index.php). Si por lo que sea llega una carpeta con barra
    // final (/chat/), se normaliza antes de calcular el directorio.
    if ($script !== '' && substr($script, -1) === '/') {
        $script .= 'index.php';
    }

    $dir = rtrim(dirname($script), '/');

    if ($dir === '.' || $dir === '/') {
        $dir = '';
    }

    define('XC_BASE', $dir);
}

if (!function_exists('xc_url')) {
    /**
     * URL portable hacia un recurso público.
     *   xc_url('assets/img/x.png') -> '/chat/assets/img/x.png'
     *   xc_url()                   -> '/chat/'
     */
    function xc_url(string $path = ''): string
    {
        $path = ltrim($path, '/');

        return XC_BASE . '/' . $path;
    }
}

if (!function_exists('xc_asset')) {
    /**
     * URL portable hacia un archivo de assets/ (con cache-busting opcional).
     */
    function xc_asset(string $path, bool $version = true): string
    {
        $path = ltrim($path, '/');
        $url  = xc_url('assets/' . $path);

        if ($version) {
            $file = XC_ROOT . '/assets/' . $path;
            if (is_file($file)) {
                $url .= '?v=' . substr((string) filemtime($file), -6);
            }
        }

        return $url;
    }
}

if (!function_exists('xc_public')) {
    /**
     * URL portable hacia un archivo de storage/public/ (lo que ve el navegador).
     *   xc_public('avatars/44/x.png') -> '/chat/storage/public/avatars/44/x.png'
     */
    function xc_public(string $path = ''): string
    {
        return xc_url('storage/public/' . ltrim($path, '/'));
    }
}

if (!function_exists('xc_path')) {
    /**
     * Ruta en disco dentro de storage/.
     *   xc_path('public/voice/a.wav') -> '/var/www/chat/storage/public/voice/a.wav'
     */
    function xc_path(string $path = ''): string
    {
        return XC_ROOT . '/storage/' . ltrim($path, '/');
    }
}

// --- Configuración compartida --------------------------------------------
require_once XC_ROOT . '/app/config/settings.php';
