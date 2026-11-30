<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Comprueba que la configuración de Apache no rompe la portabilidad.
// |
// | Este test existe por un fallo real: el .htaccess original tenía
// |     RewriteBase /
// |     ErrorDocument 404 /index.php
// | Ambas rutas son absolutas contra el DocumentRoot del servidor. Con el
// | proyecto en /chat_new/, Apache reescribía /chat_new/gateway a /index.php
// | (que no existe en la raíz) y el cliente recibía un 404 al cargar.
// |
// | Uso:  php tests/htaccess_test.php
// +------------------------------------------------------------------------+

$root = dirname(__DIR__);
$ok = 0;
$fail = 0;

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

echo "CyberOne — portabilidad de Apache\n";
echo str_repeat('=', 62) . "\n\n";

// --- .htaccess raíz -------------------------------------------------------
$file = $root . '/.htaccess';
echo "Raíz .htaccess\n";

if (!check(is_file($file), 'existe')) {
    echo "\nRESULTADO: $ok OK / $fail FAIL\n";
    exit(1);
}

$rules = (string) file_get_contents($file);

// Ninguna regla puede fijar la raíz del servidor
check(
    !preg_match('#^\s*RewriteBase\s+/\s*$#mi', $rules),
    'sin "RewriteBase /"',
    'fija el DocumentRoot y rompe las subcarpetas'
);

// ErrorDocument con ruta absoluta se resuelve contra el DocumentRoot
check(
    !preg_match('#^\s*ErrorDocument\s+\d+\s+/#mi', $rules),
    'sin "ErrorDocument N /ruta"',
    'los 404 los resuelve el Router'
);

// El front controller tiene que estar enganchado
check(
    (bool) preg_match('#RewriteRule\s+\^\s+index\.php#i', $rules),
    'reescribe todo a index.php'
);

// mod_rewrite tiene que estar activo
check(
    (bool) preg_match('#RewriteEngine\s+On#i', $rules),
    'RewriteEngine On'
);

// Los archivos reales no se reescriben (css, js, imágenes)
check(
    (bool) preg_match('#REQUEST_FILENAME\}\s+-f#i', $rules),
    'respeta archivos existentes (-f)'
);

// storage/ no público bloqueado en el servidor, no sólo en PHP
check(
    (bool) preg_match('#RewriteRule\s+\^storage/\(\?!public/\)#i', $rules),
    'bloquea storage/ salvo storage/public/'
);

// El código de la aplicación no se sirve
check(
    (bool) preg_match('#RewriteRule\s+\^app/#i', $rules),
    'bloquea /app/'
);

// --- .htaccess de storage -------------------------------------------------
echo "\nstorage/\n";

foreach (['storage/.htaccess', 'storage/public/.htaccess'] as $rel) {
    $path = $root . '/' . $rel;
    if (!check(is_file($path), "$rel existe")) {
        continue;
    }
    $src = (string) file_get_contents($path);
    check((bool) preg_match('#Options\s+-Indexes#i', $src), "$rel sin listado de directorios");
    check(
        (bool) preg_match('#php_flag\s+engine\s+off#i', $src),
        "$rel no ejecuta PHP"
    );
}

// --- Rutas de la aplicación ----------------------------------------------
echo "\nRutas\n";

$front = (string) file_get_contents($root . '/index.php');

// Todas las rutas de controlador apuntan a archivos que existen
preg_match_all("#'(GET|POST)\s+(/[^']*)'\s*=>\s*\['(\w+)',\s*'([^']+)'\]#", $front, $m, PREG_SET_ORDER);

$missing = [];
foreach ($m as $route) {
    [, , $path, $controller] = $route;
    $target = $root . '/app/controllers/' . $controller . '.php';
    if (!is_file($target)) {
        $missing[] = "$path -> $controller";
    }
}
check($missing === [], count($m) . ' rutas apuntan a controladores existentes', implode(', ', $missing));

// El gateway que consulta ajax.js tiene que existir en la tabla de rutas
check(
    str_contains($front, "'POST /gateway'"),
    'existe la ruta POST /gateway',
    'es la que llama ajax.js al arrancar'
);
check(
    str_contains($front, var_export('Server\\handle', true)),
    'el gateway despacha a Server\\handle (namespace real)'
);
check(
    str_contains($front, "'POST /panel'") && str_contains($front, "'POST /panel/{any}'"),
    'el panel acepta POST en el resumen y en las secciones'
);
$home = (string) file_get_contents($root . '/app/controllers/Home.php');
$csrfPos = strpos($home, 'xc_csrf_token();');
$viewPos = strpos($home, "xc_view('home');");
check(
    $csrfPos !== false && $viewPos !== false && $csrfPos < $viewPos,
    'la sesión CSRF se inicia antes de renderizar la portada'
);
$homeView = (string) file_get_contents($root . '/app/views/home.php');
check(
    str_contains($homeView, "xc_asset('js/ajax.js')"),
    'ajax.js incluye versión para no conservar el protocolo anterior en caché'
);

echo "\n" . str_repeat('=', 62) . "\n";
printf("RESULTADO: %d OK / %d FAIL\n", $ok, $fail);

exit($fail > 0 ? 1 : 0);
