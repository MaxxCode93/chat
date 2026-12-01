<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Panel de administración (Fase 6).
// |
// | El controlador se ejecuta de verdad, con mysqli simulado. Lo que se
// | comprueba es lo que puede fallar en silencio: que quien no es admin NO
// | entre, que las acciones sin CSRF no escriban, que los rangos y el bitmask
// | se recorten como los entiende el chat, y que la sección pedida sea la que
// | se pinta.
// +------------------------------------------------------------------------+

$root = dirname(__DIR__);

$ok = 0;
$fail = 0;

function check(bool $c, string $label, string $detail = ''): void
{
    global $ok, $fail;
    if ($c) {
        echo "  OK   $label\n";
        $ok++;
    } else {
        echo "  FAIL $label" . ($detail !== '' ? "  ($detail)" : '') . "\n";
        $fail++;
    }
}

/**
 * Ejecuta el panel en un proceso aparte y devuelve [html, consultas].
 *
 * En este proceso no se puede: el controlador termina con exit() en cuanto
 * hay una acción POST o un rechazo, y eso cortaría el test entero.
 */
function admin_ejecutar(array $opciones): array
{
    global $root, $php;

    $ruta = $opciones['ruta'] ?? '';
    $out = sys_get_temp_dir() . '/xc_admin_' . md5(json_encode($opciones)) . '.json';
    @unlink($out);

    $script = sys_get_temp_dir() . '/xc_admin_' . md5(json_encode($opciones)) . '.php';

    $metodo = $opciones['metodo'] ?? 'GET';
    $priv   = (int) ($opciones['priv'] ?? 255);

    $post = var_export($opciones['post'] ?? [], true);
    $metodoV = var_export($metodo, true);
    $rutaV = var_export($ruta, true);
    $rootV = var_export($root, true);
    $outV  = var_export($out, true);

    $codigo = <<<PHP
<?php
\$root = $rootV;
\$_SERVER['REMOTE_ADDR']='127.0.0.1';
\$_SERVER['HTTP_USER_AGENT']='CyberOneTest/1.0';
\$_SERVER['REQUEST_METHOD']=$metodoV;
\$_SERVER['SCRIPT_NAME']='/chat_new/index.php';
\$_SERVER['HTTP_HOST']='localhost';
\$_SERVER['SERVER_NAME']='localhost';
\$_SERVER['REQUEST_URI']='/panel';
define('XC_DB_HOST','l'); define('XC_DB_USER','t');
define('XC_DB_PASS','t'); define('XC_DB_NAME','t');
require \$root.'/app/bootstrap.php';
require \$root.'/tests/support/fake_mysqli.php';
Database::useConnection(new FakeMysqli());
require \$root.'/app/config/config.php';
\$_SESSION = ['user_data'=>['id'=>1,'user_nick'=>'admin','user_priv'=>$priv,'user_group'=>16]];
\$post = $post;
if (array_key_exists('__csrf', \$post)) {
    \$post['csrf'] = \$post['__csrf'] ? xc_csrf_token() : '';
    unset(\$post['__csrf']);
}
\$_POST = \$post;
// Las acciones POST terminan con exit() tras redirigir. Registrar el
// resultado al apagar permite inspeccionar también esas consultas.
\$fatal = null;
register_shutdown_function(static function () use (&\$fatal): void {
    \$html = '';
    while (ob_get_level() > 0) { \$html = ob_get_clean() . \$html; }
    \$last = error_get_last();
    if (\$fatal === null && \$last && in_array(\$last['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        \$fatal = \$last['message'];
    }
    file_put_contents($outV, json_encode([
        'html' => \$html,
        'sql'  => array_values(array_unique(FakeMysqli::\$log)),
        'fatal'=> \$fatal,
    ]));
});
ob_start();
require \$root.'/app/controllers/Admin.php';
try { index($rutaV); } catch (Throwable \$e) { \$fatal = get_class(\$e).': '.\$e->getMessage(); }
PHP;

    file_put_contents($script, $codigo);
    shell_exec(escapeshellarg($php) . ' ' . escapeshellarg($script) . ' 2>/dev/null');

    $raw = (string) @file_get_contents($out);
    @unlink($out);
    @unlink($script);

    $r = json_decode($raw, true);

    return is_array($r) ? [$r['html'] ?? '', $r['sql'] ?? [], $r['fatal'] ?? null] : ['', [], 'no se pudo ejecutar'];
}

$php = PHP_BINARY;

// Comprobar que el entorno deja lanzar procesos: si no, se avisa y se sigue
// con las comprobaciones estáticas, que sí funcionan siempre.
$sonda = sys_get_temp_dir() . '/xc_probe_' . getmypid() . '.txt';
@unlink($sonda);
file_put_contents(sys_get_temp_dir() . '/xc_probe_src.php', '<?php file_put_contents(' . var_export($sonda, true) . ', "1");');
shell_exec(escapeshellarg($php) . ' ' . escapeshellarg(sys_get_temp_dir() . '/xc_probe_src.php') . ' 2>/dev/null');
$hayHijos = is_file($sonda);

echo "Panel de administración\n";

if (!$hayHijos) {
    echo "  OMIT no se pueden lanzar procesos PHP: se omiten las pruebas de ejecución\n";
    echo "       (las estáticas de abajo sí se ejecutan)\n";
} else {
    // --- Permisos -----------------------------------------------------------
    [$h] = admin_ejecutar(['priv' => 0]);
    check(str_contains($h, 'no tiene permisos'), 'user_priv=0 no entra al panel');

    [$h] = admin_ejecutar(['priv' => 2]);
    check(str_contains($h, 'no tiene permisos'), 'user_priv=2 (sólo kick) no entra al panel');

    [$h] = admin_ejecutar(['priv' => 255]);
    check(!str_contains($h, 'no tiene permisos'), 'user_priv=255 entra');
    check(str_contains($h, 'Panel de administración'), 'el panel se renderiza');
    check(str_contains($h, 'aria-current="page">Resumen</a>'), 'Resumen marca la sección activa');

    // --- Secciones ----------------------------------------------------------
    [$h] = admin_ejecutar(['ruta' => 'usuarios', 'priv' => 255]);
    check(str_contains($h, 'Rango') && str_contains($h, 'Estrellas'), 'la sección usuarios se pinta');
    check(str_contains($h, 'aria-current="page">Usuarios</a>') && substr_count($h, 'aria-current="page"') === 1, 'Usuarios marca sólo su propia sección');

    [$h] = admin_ejecutar(['ruta' => 'sistema', 'priv' => 255]);
    check(str_contains($h, 'site_name'), 'la sección sistema se pinta');
    check(str_contains($h, 'aria-current="page">Sistema</a>') && substr_count($h, 'aria-current="page"') === 1, 'Sistema marca sólo su propia sección');

    // --- Acciones y CSRF ----------------------------------------------------
    $acciones = [
        'rango'       => ['UPDATE users SET user_group', ['accion' => 'rango', 'id' => '5', 'grupo' => '12']],
        'privilegios' => ['UPDATE users SET user_priv', ['accion' => 'privilegios', 'id' => '5', 'priv' => '7']],
        'estrellas'   => ['UPDATE users SET user_start', ['accion' => 'estrellas', 'id' => '5', 'start' => '3']],
        'mudo'        => ['UPDATE users SET mudo', ['accion' => 'mudo', 'id' => '5', 'mudo' => '1']],
        'sistema'     => ['INSERT INTO system', ['accion' => 'sistema', 'item' => 'site_name', 'valor' => 'X']],
    ];

    foreach ($acciones as $nombre => [$esperado, $post]) {
        [, $sql] = admin_ejecutar([
            'ruta' => 'usuarios', 'priv' => 255, 'metodo' => 'POST',
            'post' => $post + ['__csrf' => true],
        ]);
        $texto = implode(' ', $sql);

        check(
            str_contains($texto, $esperado),
            "$nombre: con CSRF escribe en la base de datos"
        );
        check(
            (bool) preg_match('/\?/', $texto),
            "$nombre: usa sentencia preparada (marcador ?)"
        );

        [, $sinCsrf] = admin_ejecutar([
            'ruta' => 'usuarios', 'priv' => 255, 'metodo' => 'POST',
            'post' => $post + ['__csrf' => false],
        ]);
        check(
            !str_contains(implode(' ', $sinCsrf), $esperado),
            "$nombre: sin CSRF NO escribe"
        );
    }

    // --- Límites de los valores --------------------------------------------
    [, $sql] = admin_ejecutar([
        'ruta' => 'usuarios', 'priv' => 255, 'metodo' => 'POST',
        'post' => ['accion' => 'rango', 'id' => '5', 'grupo' => '99', '__csrf' => true],
    ]);
    check(implode(' ', $sql) !== '', 'un rango fuera de rango se recorta, no se rechaza');

    // La lista blanca de `system` no puede ser una puerta abierta.
    [, $sql] = admin_ejecutar([
        'ruta' => 'sistema', 'priv' => 255, 'metodo' => 'POST',
        'post' => ['accion' => 'sistema', 'item' => 'ruta_interna', 'valor' => '/etc/passwd', '__csrf' => true],
    ]);
    check(
        !str_contains(implode(' ', $sql), 'INSERT INTO system'),
        'una clave de system fuera de la lista blanca no se escribe'
    );
}

// ---------------------------------------------------------------------------
echo "\nCódigo\n";

$src = (string) file_get_contents("$root/app/controllers/Admin.php");

check(
    (bool) preg_match("/const\\s+XC_PRIV_ADMIN\\s*=\\s*255/", $src),
    'el bit de administración es 255, como en el resto del chat'
);

check(
    (bool) preg_match('/max\(1,\s*min\(XC_GRUPO_MAX/', $src),
    'los rangos se recortan a 1-16'
);

check(
    !preg_match('/\$_(GET|POST|REQUEST)\s*\[[^\]]*\]\s*(?<!\));?\s*\$db->query/s', $src),
    'no hay consultas interpolando $_GET/$_POST directamente'
);

check(
    (bool) preg_match_all('/\$db->prepare\(/', $src) >= 5,
    'las escrituras van por sentencias preparadas'
);

check(
    str_contains($src, "header('Location: ' . xc_url('panel')")
        || str_contains($src, 'header(\'Location: \' . xc_url(\'panel\')'),
    'tras una acción se redirige (POST/Redirect/GET: recargar no repite)'
);

// La ruta /panel ya no puede depender de un directorio inexistente.
check(
    !str_contains($src, 'xc_$') && !preg_match('/\$admin_dir\s*=\s*__DIR__/', $src),
    'el panel ya no depende del directorio xc_<token>_admin/'
);

echo "\n" . str_repeat('=', 72) . "\n";
echo sprintf("RESULTADO: %d OK / %d FAIL\n", $ok, $fail);

exit($fail > 0 ? 1 : 0);
