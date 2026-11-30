<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Un caso del arnés del gateway. Se ejecuta como proceso hijo desde
// | tests/gateway_test.php y devuelve un JSON por stdout.
// |
// |   php tests/gateway_case.php --case <accion> <json con extras>
// |
// | No se llama directamente.
// +------------------------------------------------------------------------+

$root = dirname(__DIR__, 2);   // tests/support/ -> raíz del proyecto

define('XC_TEST_FAKE_DB', 1);

require_once __DIR__ . '/fake_mysqli.php';
require_once $root . '/app/lib/Database.php';

// --- Entorno de servidor mínimo -----------------------------------------
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (compatible; CyberOneTest/1.0)';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['SCRIPT_NAME'] = '/chat_new/index.php';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_NAME'] = 'localhost';

// --- Credenciales ficticias ----------------------------------------------
// Se definen como constantes para que Database no intente conectar.
define('XC_DB_HOST', 'localhost');
define('XC_DB_USER', 'test');
define('XC_DB_PASS', 'test');
define('XC_DB_NAME', 'test');

// --- Captura de errores ---------------------------------------------------
$errors = [];
$fatal = null;

set_error_handler(static function (int $errno, string $errstr, string $errfile, int $errline) use (&$errors): bool {
    $errors[] = sprintf('%s: %s (%s:%d)', match ($errno) {
        E_ERROR, E_USER_ERROR => 'ERROR',
        E_WARNING, E_USER_WARNING => 'WARNING',
        E_NOTICE, E_USER_NOTICE => 'NOTICE',
        E_DEPRECATED, E_USER_DEPRECATED => 'DEPRECATED',
        default => 'E' . $errno,
    }, $errstr, basename($errfile), $errline);

    return true;
});

// Los fatales no pasan por el handler: se recogen al cerrar.
register_shutdown_function(static function () use (&$errors, &$fatal): void {
    $last = error_get_last();

    if ($last !== null && in_array($last['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        $fatal = sprintf(
            '%s: %s (%s:%d)',
            'FATAL',
            $last['message'],
            basename($last['file']),
            $last['line']
        );
    }

    // Lo que el gateway haya escrito por su cuenta (HTML de error, avisos
    // de PHP que se hayan escapado) también invalida la respuesta.
    $buffer = '';
    while (ob_get_level() > 0) {
        $buffer = (string) ob_get_clean() . $buffer;
    }

    if ($buffer !== '') {
        $decoded = json_decode($buffer, true);
        if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            $errors[] = 'SALIDA: la respuesta no es JSON válido: '
                . substr(trim(strip_tags($buffer)), 0, 200);
        }
    }

    // El JSON va por un descriptor aparte (STDERR de PHP no sirve porque
    // también lleva avisos): se escribe en un archivo que el padre lee.
    $out = getenv('XC_CASE_OUT');
    $payload = json_encode([
        'fatal' => $fatal,
        'errors' => array_values(array_unique($errors)),
    ]);

    if ($out !== false && $out !== '' && $out !== null) {
        file_put_contents($out, $payload);
    } else {
        echo $payload;
    }
});

ob_start();

// --- Conexión falsa -------------------------------------------------------
// Database::$link es estático y privado: se inyecta antes de cargar el
// gateway, para que config.php encuentre la conexión y no llame a
// mysqli_connect (que fallaría y haría exit()).
Database::useConnection(new FakeMysqli());

// --- Entrada -------------------------------------------------------------
$act = $argv[2] ?? 'start';
$extra = json_decode($argv[3] ?? '{}', true) ?: [];

$_SESSION = [];

// El protocolo real: los parámetros de la acción viajan DENTRO de 'data',
// separados por %0D%0A, y handle() los saca con parse_str. Si se pasaran
// sueltos en $_POST, los métodos no los verían (hacen extract($POST), que es
// la variable global que handle() rellena con parse_str).
// Sesión simulada: el arnés lo pide con __sesion=1, que no es un parámetro
// del protocolo y por eso se retira antes de construir el payload.
$conSesion = !empty($extra['__sesion']);
unset($extra['__sesion']);

if ($conSesion) {
    $_SESSION['user_data'] = [
        'id' => 1,
        'user_nick' => 'admin',
        'user_priv' => 255,
        'user_group' => 16,
        'user_thumb' => 'default.png',
        // chgpassw verifica la contraseña actual contra este hash. Es el
        // de 'secret', generado con el mismo algoritmo de la app.
        'user_passw' => password_hash('secret', PASSWORD_BCRYPT, ['cost' => 4]),
    ];
}

// Se reproduce EXACTAMENTE lo que hace assets/js/ajax.js::cmd.send():
//   d += k + '=' + w[k], unidos por '\r\n', y luego encodeURI(str).
// encodeURI no escapa \r ni \n, así que el payload llega con saltos de
// línea reales. Si esto se cambia, el arnés deja de probar el caso real.
$lineas = [];

foreach (array_merge(['act' => $act], $extra) as $k => $v) {
    $lineas[] = $k . '=' . $v;
}

// El cliente mete todos los pares del comando en UNA línea unidos por '&'.
$payload = implode('&', $lineas);

// encodeURI equivalente: escapa todo lo que encodeURI escapa, y deja
// intactos los caracteres que también deja intactos.
$payload = preg_replace_callback(
    '#[^A-Za-z0-9\-_.!~*\'();/?:@&=+$,%\#]#',
    static fn (array $m): string => '%' . strtoupper(bin2hex($m[0])),
    $payload
);

$_SESSION = [];
$_POST = [
    'data' => $payload,
    'svr' => 1,
    'sess' => 'testsess',
];

// --- Ejecución ------------------------------------------------------------
// require en ámbito global: index.php hace lo mismo. Si se cargara desde
// una función, las variables de config.php ($db, $now) quedarían locales y
// `global $db` dentro de chat daría null.
try {
    require $root . '/app/controllers/ChatGateway.php';

    \Server\handle();
} catch (Throwable $e) {
    $fatal = get_class($e) . ': ' . $e->getMessage()
        . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
}
