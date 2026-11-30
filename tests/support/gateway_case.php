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
        // $ret es la respuesta que el gateway acababa de codificar. Se
        // publica para poder comprobar el EFECTO de una acción, no sólo que
        // no haya avisos: "bloquear" sin token no da error, simplemente no
        // bloquea, y eso sólo se ve aquí.
        'ret' => $GLOBALS['ret'] ?? null,
        // Consultas que llegaron a la "base de datos". Es la única forma de
        // comprobar acciones que no devuelven nada ($ret vacío) pero que sí
        // escriben: si el CSRF las bloquea, no aparece su INSERT/UPDATE.
        'sql' => array_values(array_unique(FakeMysqli::$log)),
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

// Security.php PRIMERO, antes de tocar $_SESSION: llama a session_start()
// con session.use_strict_mode=1, y eso REINICIA $_SESSION a lo que haya en
// disco (aquí, nada). Si se poblara antes, session_start() la borraba y
// todos los casos "con sesión" corrían en realidad como anónimos.
// session.save_path viene vacío en algunos entornos (PHP-WASM): entonces los
// ficheros de sesión no se escriben y session_start() devuelve una sesión
// vacía. Se fija una ruta que existe para que la sesión simulada sobreviva.
ini_set('session.save_path', sys_get_temp_dir());


require_once $root . '/app/lib/Security.php';

$_SESSION = [];

// session_start() ANTES de poblar la sesión, y una sola vez.
//
// Dato clave de PHP: si una sesión ya está activa y se vuelve a llamar a
// session_start(), PHP la CIERRA y la vuelve a leer de disco, descartando todo
// lo que haya en memoria. Aquí dentro se llama dos veces (Security.php y
// después xc_csrf_token()), y eso basta para perder la sesión simulada. Con
// session_start() explícito aquí, las dos llamadas de dentro se saltan porque
// la sesión ya está activa.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// El protocolo real: los parámetros de la acción viajan DENTRO de 'data',
// separados por %0D%0A, y handle() los saca con parse_str. Si se pasaran
// sueltos en $_POST, los métodos no los verían (hacen extract($POST), que es
// la variable global que handle() rellena con parse_str).
// Sesión simulada: el arnés lo pide con __sesion=1, que no es un parámetro
// del protocolo y por eso se retira antes de construir el payload.
$conSesion = !empty($extra['__sesion']);
// Se guarda ANTES del unset: si no, la marca se borraba aquí y el caso
// "sin token" acababa enviando un token válido.
$sinCsrf = !empty($extra['__sin_csrf']);
unset($extra['__sesion'], $extra['__sin_csrf']);

// __filas simula las filas que devuelve una sentencia preparada. Sin esto
// sólo se podía probar el camino "el usuario no existe", que es el fácil.
if (isset($extra['__filas'])) {
    FakeMysqliStmt::$filas = (array) $extra['__filas'];
    unset($extra['__filas']);
}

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

// OJO: aquí NO se reinicia $_SESSION. La línea de arriba ya la pobló si el
// caso pedía sesión; vaciarla dejaba a todos los casos "con sesión"
// corriendo en realidad como anónimos (y por eso el CSRF los descartaba a
// todos por igual).

// Token CSRF, igual que lo manda assets/js/ajax.js: campo aparte del POST.
// La sesión de arriba ya está poblada si el caso la pedía; aquí sólo se pide
// el token. Sin esto, el gateway descarta las acciones que cambian estado.
// __sin_csrf reproduce a un atacante: sesión válida, sin token.
$csrf = $sinCsrf ? '' : xc_csrf_token();

$_POST = [
    'data' => $payload,
    'svr' => 1,
    'sess' => 'testsess',
    'csrf' => $csrf,
];

// __longpoll activa la espera con un tope corto, para probarla sin que el
// test tarde 20 s. El tope se recorta en el gateway a 25 s como mucho.
if (isset($extra['__lp_ms'])) {
    define('XC_LONGPOLL_MS', (int) $extra['__lp_ms']);
    $_POST['lp'] = 1;
}

// La sesión se deja ABIERTA a propósito.
//
// config.php sólo llama a session_start() si no hay sesión activa. Con la
// sesión ya abierta aquí, esa llamada se salta y la sesión simulada llega
// intacta al gateway. Si se cerrara, PHP la recargaría de disco al final del
// script y, con session.use_strict_mode=1, descartaría el ID: los casos "con
// sesión" corrían como anónimos sin que se notara.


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
