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
require_once XC_ROOT . '/app/lib/Database.php';

// --- Algoritmo de hash de contraseñas (Argon2id si el host lo soporta) ----
//
// CUIDADO: la versión anterior comparaba contra constant('PASSWORD_ARGON2ID')
// sin comprobar antes si existe. En un PHP sin soporte de Argon2 (el caso de
// la mayoría de builds de Windows, incluido XAMPP) esa constante no está
// definida y constant() lanza Error -> 500 en TODAS las peticiones, porque
// este archivo se incluye siempre. La comprobación tiene que ser con
// defined() en los dos sitios, no en uno.
if (!defined('XC_PASSWORD_ALGO')) {
    $xc_argon2 = defined('PASSWORD_ARGON2ID');

    if ($xc_argon2) {
        define('XC_PASSWORD_ALGO', PASSWORD_ARGON2ID);
        define('XC_PASSWORD_OPTIONS', [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 2,
        ]);
    } else {
        define('XC_PASSWORD_ALGO', PASSWORD_BCRYPT);
        define('XC_PASSWORD_OPTIONS', ['cost' => 12]);
    }

    unset($xc_argon2);
}

// --- Long-polling (Fase 4) ------------------------------------------------
//
// Cuánto puede quedarse esperando una petición del chat a que haya novedades.
//
// 0 desactiva el long-polling por completo y deja el comportamiento anterior
// (preguntar cada 5 s aunque no haya nada). Es la salida de emergencia si un
// hosting corta las peticiones largas: PHP-FPM con request_terminate_timeout,
// un proxy con timeout bajo o un hosting compartido que no permite dormir.
//
// 20 s es el valor por defecto porque está por debajo del timeout típico de
// proxies (30-60 s) y del de PHP (30 s), y reduce las peticiones en reposo a
// una cuarta parte. Por encima de 25 s no se acepta: el gateway lo recorta.
if (!defined('XC_LONGPOLL_MS')) {
    define('XC_LONGPOLL_MS', 20000);
}

// Cada cuánto se mira si hay comandos nuevos mientras se espera. Bajarlo hace
// la respuesta más inmediata y sube las consultas por segundo; 500 ms es el
// equilibrio. El gateway lo limita al rango 100-2000.
if (!defined('XC_LONGPOLL_STEP_MS')) {
    define('XC_LONGPOLL_STEP_MS', 500);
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
// Una sola conexión para todo el proyecto (ver app/lib/Database.php).
// Las credenciales resueltas arriba se publican como constantes para que la
// capa de base de datos no tenga que volver a leer config.local.php.
if (!defined('XC_DB_HOST')) {
    define('XC_DB_HOST', (string) $server);
    define('XC_DB_USER', (string) $username);
    define('XC_DB_PASS', (string) $password);
    define('XC_DB_NAME', (string) $database);
}

$db = Database::connection($server, $username, $password, $database);

// Alias histórico: el código PDO antiguo (auth, admin) sigue usando $conn.
// En la Fase 3 se migra a consultas preparadas de mysqli.
$conn = Database::pdo();
