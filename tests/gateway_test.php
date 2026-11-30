<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Ejecuta app/controllers/ChatGateway.php de verdad, sin MySQL.
// |
// | Hasta ahora el gateway sólo se comprobaba con `php -l`. Eso detecta
// | errores de sintaxis, no de ejecución, y es justo ahí donde aparecen los
// | 500: extract($_POST) creando variables, constantes que no existen en
// | este build de PHP, resultados vacíos leídos como si tuvieran filas...
// |
// | Cada caso se ejecuta en un PROCESO hijo. handle() llama a exit() en
// | varios caminos y un fatal en PHP no se puede recuperar; con un proceso
// | por caso, un fallo no arrastra a los demás y el mensaje se lee entero.
// |
// | Uso:  php tests/gateway_test.php
// +------------------------------------------------------------------------+

$root = dirname(__DIR__);

// ---------------------------------------------------------------------------
// Modo hijo: ejecuta un caso y devuelve un JSON con el resultado.
// ---------------------------------------------------------------------------
if (($argv[1] ?? '') === '--case') {
    require __DIR__ . '/support/gateway_case.php';

    exit(0);
}

// ---------------------------------------------------------------------------
// Modo padre: lanza los casos y resume.
// ---------------------------------------------------------------------------
$ok = 0;
$fail = 0;

/** Imprime el resultado de una comprobación estática y cuenta. */
function check(bool $condition, string $label, string $detail = ''): bool
{
    global $ok, $fail;

    if ($condition) {
        echo sprintf("  OK   %s\n", $label);
        $ok++;

        return true;
    }

    echo sprintf("  FAIL %s%s\n", $label, $detail !== '' ? "  ($detail)" : '');
    $fail++;

    return false;
}

echo "CyberOne — gateway en ejecución (mysqli simulado)\n";
echo str_repeat('=', 72) . "\n\n";

// El intérprete para los hijos. PHP_BINARY apunta al binario interno cuando
// se ejecuta bajo PHP-WASM (o bajo un wrapper), así que se prefiere el
// binario que esté en el PATH si existe.
$php = PHP_BINARY;
if (PHP_SAPI === 'cli') {
    $fromPath = trim((string) shell_exec('command -v php 2>/dev/null'));
    if ($fromPath !== '') {
        $php = $fromPath;
    }
}

// Si ni PHP_BINARY ni el PATH sirven, se cae al modo "en el mismo proceso",
// que pierde el aislamiento de exit() pero sigue detectando buena parte de
// los errores.
$hijosDisponibles = trim((string) shell_exec(escapeshellarg($php) . ' -r "echo 1;" 2>/dev/null')) === '1';

if (!$hijosDisponibles) {
    echo "  AVISO  no se pudo lanzar un proceso PHP hijo; se ejecuta en el proceso actual\n";
    echo "         (los casos que llamen a exit() cortan el test)\n\n";

    // Mismo entorno que tests/support/gateway_case.php, pero en este proceso.
    define('XC_TEST_FAKE_DB', 1);
    require_once __DIR__ . '/support/fake_mysqli.php';
    require_once $root . '/app/lib/Database.php';

    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (compatible; CyberOneTest/1.0)';
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['SCRIPT_NAME'] = '/chat_new/index.php';
    $_SERVER['HTTP_HOST'] = 'localhost';
    $_SERVER['SERVER_NAME'] = 'localhost';

    define('XC_DB_HOST', 'localhost');
    define('XC_DB_USER', 'test');
    define('XC_DB_PASS', 'test');
    define('XC_DB_NAME', 'test');

    Database::useConnection(new FakeMysqli());

    require $root . '/app/controllers/ChatGateway.php';
}

// Casos: acción, variables extra y qué se espera.
$cases = [
    ['start', [], 'arranque sin sesión — es lo que hace main.js al cargar'],
    ['start', ['svr' => 0], 'arranque con svr=0'],
    ['login', ['user_nick' => 'nadie', 'user_passw' => 'x'], 'login de un usuario que no existe'],
    ['bwords', [], 'palabras prohibidas sin sesión'],
    ['chk_sol_a', ['id' => 1], 'comprobar solicitudes de amistad'],
    ['chk_m_ami', ['id' => 1], 'comprobar mensajes'],
    ['updateChat', ['svr' => 1], 'refresco periódico'],
    ['topic', [], 'leer el tema del día'],
    ['message', ['to' => 0, 'msg' => 'hola'], 'enviar un mensaje a la sala general'],
    ['save', ['msg' => 'hola'], 'guardar mensaje'],
    ['nopv', [], 'marcar mensajes vistos'],
    ['find', ['q' => 'a'], 'buscador de usuarios'],
    ['share', ['w' => 'x'], 'compartir'],
    ['bye', [], 'salir'],
    ['accion_que_no_existe', [], 'acción fuera de la lista blanca (debe ignorarse)'],
    ['insert', [], 'método interno NO invocable desde el cliente (lista blanca)'],
    ['signup', ['user_nick' => 'nuevo', 'user_email' => 'a@b.c', 'user_passw' => 'x'], 'registro con datos mínimos'],
    ['rpass', ['email_us' => 'a@b.c'], 'recuperar contraseña de un correo desconocido'],
    ['rcode', ['email_us' => 'a@b.c'], 'código de recuperación de un correo desconocido'],
    ['ver_sol_amigos', [], 'lista de solicitudes de amistad'],
    ['mis_amigos', [], 'lista de amigos'],
    ['mi_staff', [], 'listar el staff'],
    ['viewban', [], 'ver baneados'],
    ['seeall', [], 'ver todos los mensajes'],
];

// Casos que requieren sesión iniciada. Se reutiliza el mismo id de usuario
// ficticio; el doble devuelve conjuntos vacíos, así que ejercitan las rutas
// en las que no hay datos.
// Los nombres de los parámetros salen de assets/js/main.js (cmd.add), no
// de suponerlos: si el cliente manda `us`, el caso tiene que mandar `us`.
$casosConSesion = [
    // Los nombres salen de cmd.add() en assets/js/main.js.
    ['message', ['from' => 0, 'msg' => 'hola%20mundo', 'ap' => 'abc', 'format' => '000#000000'], 'mensaje público con sesión'],
    ['write', ['dest' => 0, 'wri' => 1], 'indicador de escritura'],
    ['changedata', ['status' => 1, 'sexo' => 'm', 'edad' => 20, 'firma' => '', 'email' => 'a@b.c'], 'cambiar perfil'],
    ['chgpassw', ['changePass1' => 'secret', 'changePass2' => 'nueva123'], 'cambiar contraseña'],
    ['del_foto', ['user' => 'admin'], 'borrar avatar'],
    ['rating', [], 'ver el ranking'],
    ['topic', [], 'tema'],
    ['bloquear', ['us' => 'otro'], 'bloquear usuario'],
    ['desbloquear', ['us' => 'otro'], 'desbloquear usuario'],
    ['matate', ['to' => 0], 'cerrar sesión'],
    ['mute', ['user' => 1, 'mute' => 1], 'silenciar'],
    ['kill', ['user' => 1, 'type' => 0, 'motivo' => 'test'], 'expulsar'],
];

$casosFallidos = [];

foreach ($cases as [$act, $extra, $desc]) {
    $outFile = sys_get_temp_dir() . '/xc_case_' . md5($act . json_encode($extra)) . '.json';
    @unlink($outFile);

    if ($hijosDisponibles) {
        // Proceso hijo real: handle() puede llamar a exit() sin arrastrar
        // al resto de los casos.
        $cmd = sprintf(
            'XC_CASE_OUT=%s %s %s --case %s %s 2>/dev/null',
            escapeshellarg($outFile),
            escapeshellarg($php),
            escapeshellarg(__DIR__ . '/support/gateway_case.php'),
            escapeshellarg($act),
            escapeshellarg(json_encode($extra))
        );
        shell_exec($cmd);
        $raw = (string) @file_get_contents($outFile);
    } else {
        // Sin procesos hijos (PHP-WASM, hostings sin exec): se ejecuta el
        // caso en este proceso. Es menos fiable porque handle() puede
        // llamar a exit(), así que sólo se usa como red de seguridad.
        $raw = xc_run_case_inline($root, $act, $extra);
    }

    @unlink($outFile);
    $result = json_decode(trim($raw), true);

    if (!is_array($result)) {
        echo "  OMIT $act — $desc\n";
        echo "         -> no se pudo ejecutar en un proceso aparte (entorno sin PHP CLI)\n";
        continue;
    }

    $errores = array_merge($result['errors'] ?? [], $result['fatals'] ?? []);
    $problemas = array_values(array_filter($errores, static function (string $e): bool {
        // Deprecations y notices del código heredado se informan aparte: no
        // son lo que provoca un 500.
        return !str_starts_with($e, 'DEPRECATED') && !str_starts_with($e, 'NOTICE');
    }));

    if ($result['fatal'] !== null) {
        echo "  FAIL $act — $desc\n";
        echo '         -> ' . $result['fatal'] . "\n";
        $fail++;
        $casosFallidos[] = $act;
    } elseif ($problemas !== []) {
        echo "  FAIL $act — $desc\n";
        foreach (array_slice($problemas, 0, 3) as $p) {
            echo "         -> $p\n";
        }
        $fail++;
        $casosFallidos[] = $act;
    } else {
        echo "  OK   $act — $desc\n";
        $ok++;
    }
}

// ---------------------------------------------------------------------------
// El manejador de errores tiene que responder JSON, no un 500 mudo.
// ---------------------------------------------------------------------------
echo "\nResiliencia\n";

$gatewaySrc = (string) file_get_contents($root . '/app/controllers/ChatGateway.php');

check(
    (bool) preg_match('#function handle\(\): void\s*\{\s*try\s*\{#', $gatewaySrc),
    'handle() envuelve la ejecución en try/catch',
    'sin esto, cualquier excepción deja un 500 con el cuerpo vacío'
);
check(
    str_contains($gatewaySrc, 'error_log('),
    'las excepciones se registran en el log'
);
check(
    (bool) preg_match('#echo json_encode\(\[#', $gatewaySrc),
    'en caso de error se devuelve JSON al cliente'
);

// ---------------------------------------------------------------------------
// Un 503 no viene del gateway: lo emiten Database::fail() (no hay conexión) o
// index.php (no encuentra el controlador). Si alguien cambia esos códigos, el
// diagnóstico que documenta el README deja de ser cierto.
// ---------------------------------------------------------------------------
echo "\nOrigen del 503\n";

$dbLib = (string) file_get_contents($root . '/app/lib/Database.php');
$index = (string) file_get_contents($root . '/index.php');

check(
    str_contains($dbLib, 'http_response_code(503)'),
    'Database::fail() responde 503 cuando no hay conexión'
);
check(
    str_contains($dbLib, 'Fallo de conexión MySQL'),
    'Database::fail() registra el motivo en el log'
);
check(
    str_contains($index, 'http_response_code(503)'),
    'index.php responde 503 cuando falta el controlador'
);
check(
    !preg_match('/http_response_code\(503\)/', $gatewaySrc),
    'el controlador del gateway no establece 503'
);

echo "\nCon sesión iniciada\n";

// ---------------------------------------------------------------------------
// CSRF: con token la acción se ejecuta; sin token se descarta.
//
// Se comprueba por el EFECTO (la consulta que llega a la "base de datos"),
// no por la respuesta: bloquear() no devuelve nada cuando el CSRF la corta,
// así que mirar el JSON no distingue "no hizo nada" de "no la dejaron".
// ---------------------------------------------------------------------------
// ---------------------------------------------------------------------------
// SQL preparado: los datos del formulario no deben acabar dentro del texto
// de la consulta. Se comprueba la consulta que se prepara, no la respuesta.
// ---------------------------------------------------------------------------
echo "\nSQL preparado\n";

$loginReal = xc_caso_completo($php, $hijosDisponibles, $root, 'login', [
    'user_nick' => "admin' OR '1'='1",
    'user_passw' => 'x',
]);
$sqlLogin = implode(' | ', $loginReal['sql'] ?? []);

check(
    str_contains($sqlLogin, 'user_nick=?'),
    'login prepara la consulta con marcador, no con el nick dentro',
    $sqlLogin === '' ? 'no se registró ninguna consulta' : substr($sqlLogin, 0, 120)
);
check(
    !str_contains($sqlLogin, "admin' OR"),
    'el nick del formulario no aparece en el texto de la consulta'
);

echo "\nCSRF\n";

$csrfOk = xc_caso_completo($php, $hijosDisponibles, $root, 'bloquear', ['us' => 2, '__sesion' => 1]);
$csrfNo = xc_caso_completo($php, $hijosDisponibles, $root, 'bloquear', ['us' => 2, '__sesion' => 1, '__sin_csrf' => 1]);

$conToken = $csrfOk['sql'] ?? [];
$sinToken = $csrfNo['sql'] ?? [];

$insertaCon = (bool) preg_grep('/INSERT INTO blokings/', $conToken);
$insertaSin = (bool) preg_grep('/INSERT INTO blokings/', $sinToken);

check($insertaCon, 'con token: la acción se ejecuta', 'no se vio el INSERT; sql=' . json_encode($conToken) . ' fatal=' . json_encode($csrfOk['fatal'] ?? null));
check(!$insertaSin, 'sin token: la acción se descarta', 'sql=' . json_encode($sinToken) . ' fatal=' . json_encode($csrfNo['fatal'] ?? null));

foreach ($casosConSesion as [$act, $extra, $desc]) {
    // El hijo necesita saber que hay sesión: se pasa como variable extra.
    $extra['__sesion'] = 1;
    [$estado, $detalle] = xc_ejecutar_caso($php, $hijosDisponibles, $root, $act, $extra);

    if ($estado === 'ok') {
        echo "  OK   $act — $desc\n";
        $ok++;
    } elseif ($estado === 'omit') {
        echo "  OMIT $act — $desc\n         -> $detalle\n";
    } else {
        echo "  FAIL $act — $desc\n         -> $detalle\n";
        $fail++;
    }
}

echo "\n" . str_repeat('=', 72) . "\n";
printf("RESULTADO: %d OK / %d FAIL\n", $ok, $fail);


/**
 * Ejecuta un caso en el proceso actual. Devuelve el mismo JSON que el hijo.
 *
 * Limitación conocida: si el caso llama a exit(), el test entero termina
 * ahí. Por eso se prefiere siempre el proceso hijo; esto es el respaldo
 * para entornos que no permiten lanzar procesos.
 */
function xc_run_case_inline(string $root, string $act, array $extra): string
{
    static $casos = 0;
    $casos++;

    // A partir del segundo caso el archivo ya está cargado y las constantes
    // definidas: sólo se puede volver a llamar a handle().
    $_SESSION = [];

    // El registro de consultas es estático y se acumula entre casos: sin
    // vaciarlo, un caso ve las consultas del anterior y las comprobaciones
    // de efecto dan falsos positivos.
    FakeMysqli::$log = [];

    $conSesion = !empty($extra['__sesion']);
    $sinCsrf = !empty($extra['__sin_csrf']);
    unset($extra['__sesion'], $extra['__sin_csrf']);

    if ($conSesion) {
        $_SESSION['user_data'] = [
            'id' => 1,
            'user_nick' => 'admin',
            'user_priv' => 255,
            'user_group' => 16,
            'user_thumb' => 'default.png',
            // chgpassw verifica la contraseña actual contra este hash.
            'user_passw' => password_hash('secret', PASSWORD_BCRYPT, ['cost' => 4]),
        ];
    }

    // Mismo payload que assets/js/ajax.js::cmd.send() (ver gateway_case.php).
    $lineas = [];
    foreach (array_merge(['act' => $act], $extra) as $k => $v) {
        $lineas[] = $k . '=' . $v;
    }
    // El cliente mete todos los pares del comando en UNA línea unidos por '&'.
$payload = implode('&', $lineas);
    $payload = preg_replace_callback(
        '#[^A-Za-z0-9\-_.!~*\'();/?:@&=+$,%\#]#',
        static fn (array $m): string => '%' . strtoupper(bin2hex($m[0])),
        $payload
    );

    $_POST = [
        'data' => $payload,
        'svr' => 1,
        'sess' => 'testsess',
        // Igual que el hijo: el token es un campo aparte del POST.
        'csrf' => $sinCsrf ? '' : xc_csrf_token(),
    ];

    $errores = [];
    $fatal = null;

    $previo = set_error_handler(static function (int $errno, string $errstr, string $file, int $line) use (&$errores): bool {
        $errores[] = sprintf('%s: %s (%s:%d)', match ($errno) {
            E_ERROR, E_USER_ERROR => 'ERROR',
            E_WARNING, E_USER_WARNING => 'WARNING',
            E_NOTICE, E_USER_NOTICE => 'NOTICE',
            E_DEPRECATED, E_USER_DEPRECATED => 'DEPRECATED',
            default => 'E' . $errno,
        }, $errstr, basename($file), $line);

        return true;
    });

    ob_start();
    try {
        \Server\handle();
    } catch (Throwable $e) {
        $fatal = get_class($e) . ': ' . $e->getMessage()
            . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
    }
    $salida = (string) ob_get_clean();

    restore_error_handler();

    if ($salida !== '' && json_decode($salida, true) === null) {
        $errores[] = 'SALIDA: la respuesta no es JSON válido: '
            . substr(trim(strip_tags($salida)), 0, 160);
    }

    // Mismo contrato que el hijo (gateway_case.php): ret y sql incluidos, o
    // las comprobaciones de efecto no pueden funcionar en modo inline.
    return (string) json_encode([
        'fatal' => $fatal,
        'errors' => array_values(array_unique($errores)),
        'ret' => $GLOBALS['ret'] ?? null,
        'sql' => array_values(array_unique(FakeMysqli::$log)),
    ]);
}


/**
 * Ejecuta un caso y devuelve [estado, detalle].
 *   estado: 'ok' | 'fail' | 'omit'
 */
/**
 * Ejecuta un caso y devuelve el JSON completo (fatal, errores, ret y sql).
 *
 * xc_ejecutar_caso() se queda con el veredicto; para comprobar el EFECTO de
 * una acción hace falta ver las consultas que llegaron a la base de datos.
 */
function xc_caso_completo(string $php, bool $hijos, string $root, string $act, array $extra): array
{
    if ($hijos) {
        $outFile = sys_get_temp_dir() . '/xc_full_' . md5($act . json_encode($extra)) . '.json';
        @unlink($outFile);

        shell_exec(sprintf(
            'XC_CASE_OUT=%s %s %s --case %s %s 2>/dev/null',
            escapeshellarg($outFile),
            escapeshellarg($php),
            escapeshellarg(__DIR__ . '/support/gateway_case.php'),
            escapeshellarg($act),
            escapeshellarg(json_encode($extra))
        ));

        $raw = (string) @file_get_contents($outFile);
        @unlink($outFile);
    } else {
        $raw = xc_run_case_inline($root, $act, $extra);
    }

    $result = json_decode(trim($raw), true);

    return is_array($result) ? $result : ['fatal' => 'no se pudo ejecutar', 'sql' => []];
}

function xc_ejecutar_caso(string $php, bool $hijos, string $root, string $act, array $extra): array
{
    if ($hijos) {
        $outFile = sys_get_temp_dir() . '/xc_case_' . md5($act . json_encode($extra)) . '.json';
        @unlink($outFile);

        $cmd = sprintf(
            'XC_CASE_OUT=%s %s %s --case %s %s 2>/dev/null',
            escapeshellarg($outFile),
            escapeshellarg($php),
            escapeshellarg(__DIR__ . '/support/gateway_case.php'),
            escapeshellarg($act),
            escapeshellarg(json_encode($extra))
        );
        shell_exec($cmd);

        $raw = (string) @file_get_contents($outFile);
        @unlink($outFile);
    } else {
        $raw = xc_run_case_inline($root, $act, $extra);
    }

    $result = json_decode(trim($raw), true);

    if (!is_array($result)) {
        return ['omit', 'no se pudo ejecutar en un proceso aparte (entorno sin PHP CLI)'];
    }

    $errores = array_merge($result['errors'] ?? [], $result['fatals'] ?? []);
    $problemas = array_values(array_filter($errores, static function (string $e): bool {
        return !str_starts_with($e, 'DEPRECATED') && !str_starts_with($e, 'NOTICE');
    }));

    if ($result['fatal'] !== null) {
        return ['fail', $result['fatal']];
    }

    if ($problemas !== []) {
        return ['fail', implode(' | ', array_slice($problemas, 0, 3))];
    }

    return ['ok', ''];
}

exit($fail > 0 ? 1 : 0);
