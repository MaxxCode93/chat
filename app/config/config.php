<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | config.php — configuración y conexión a la base de datos.
// |
// | ESTE ARCHIVO NO CONTIENE CREDENCIALES y por eso sí va al repositorio.
// | Las credenciales viven en config.local.php (ignorado por git), en
// | variables de entorno, o las genera el instalador.
// |
// | Orden de resolución:
// |   1. app/config/config.local.php  (producción / desarrollo local)
// |   2. Variables de entorno XC_DB_HOST / XC_DB_USER / XC_DB_PASS / XC_DB_NAME
// +------------------------------------------------------------------------+

require_once XC_ROOT . '/app/lib/Security.php';
require_once XC_ROOT . '/app/lib/Password.php';

// --- Algoritmo de hash de contraseñas (Argon2id si el host lo soporta) ----
if (!defined('XC_PASSWORD_ALGO')) {
    $xc_algo = defined('PASSWORD_ARGON2ID') ? constant('PASSWORD_ARGON2ID') : PASSWORD_BCRYPT;

    define('XC_PASSWORD_ALGO', $xc_algo);
    define('XC_PASSWORD_OPTIONS', $xc_algo === constant('PASSWORD_ARGON2ID')
        ? ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 2]
        : ['cost' => 12]);

    unset($xc_algo);
}

// --- Sesión ---------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Credenciales ---------------------------------------------------------
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

$server   = $server   ?? (getenv('XC_DB_HOST') !== false ? getenv('XC_DB_HOST') : 'localhost');
$username = $username ?? (getenv('XC_DB_USER') !== false ? getenv('XC_DB_USER') : 'root');
$password = $password ?? (getenv('XC_DB_PASS') !== false ? getenv('XC_DB_PASS') : '');
$database = $database ?? (getenv('XC_DB_NAME') !== false ? getenv('XC_DB_NAME') : 'chat');

$now = time();

// --- Conexión -------------------------------------------------------------
$db = @mysqli_connect($server, $username, $password, $database);

if (!$db) {
    error_log(sprintf(
        '[CyberOne] Fallo de conexión MySQL: %s (host=%s db=%s)',
        mysqli_connect_error(),
        $server,
        $database
    ));

    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
    }

    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">'
        . '<title>Servicio no disponible</title></head>'
        . '<body style="font-family:system-ui,sans-serif;text-align:center;padding:4rem">'
        . '<h1>Servicio temporalmente no disponible</h1>'
        . '<p>No se pudo conectar con la base de datos. Inténtalo de nuevo en unos minutos.</p>'
        . '</body></html>';

    exit;
}

$db->set_charset('utf8mb4');
