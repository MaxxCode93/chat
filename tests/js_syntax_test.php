<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Comprueba que todos los JavaScript propios son sintácticamente válidos
// | y que no quedan rutas de la estructura antigua.
// |
// | Uso:  php tests/js_syntax_test.php
// | Requiere Node.js (para `node --check`). Si no está, se omite el chequeo.
// +------------------------------------------------------------------------+

$root = dirname(__DIR__);
$jsDir = $root . '/assets/js';

$ok = 0;
$fail = 0;
$skip = 0;

// --- ¿Hay Node disponible? ------------------------------------------------
$node = trim((string) shell_exec('command -v node 2>/dev/null'));

echo "CyberOne — validación de JavaScript\n";
echo str_repeat('=', 60) . "\n";

$files = glob($jsDir . '/*.js') ?: [];
sort($files);

foreach ($files as $file) {
    $name = basename($file);

    // Los .min.js y las librerías de terceros no se revisan: no son nuestros
    if (str_ends_with($name, '.min.js') || preg_match('/^(jquery|bootstrap|chart|html5shiv|push)/', $name)) {
        $skip++;
        continue;
    }

    if ($node === '') {
        echo "OMITIDO  $name (Node.js no disponible)\n";
        $skip++;
        continue;
    }

    // node --check no imprime nada si el archivo es válido.
    // Se comprueba la salida en lugar del código de retorno porque algunos
    // entornos (PHP-WASM, contenedores restringidos) no lo propagan.
    $output = (string) shell_exec('node --check ' . escapeshellarg($file) . ' 2>&1');
    $output = trim($output);

    $error = ($output !== '') || str_contains($output, 'SyntaxError');

    if (!$error) {
        echo "OK       $name\n";
        $ok++;
    } else {
        echo "FALLO    $name\n";
        foreach (array_slice(explode("\n", $output), 0, 4) as $line) {
            echo "           " . trim($line) . "\n";
        }
        $fail++;
    }
}

// --- Rutas de la estructura antigua --------------------------------------
echo str_repeat('-', 60) . "\n";
echo "Rutas obsoletas (xc_static / xc_uploads / xc_web)\n";

$legacy = 0;
foreach ($files as $file) {
    $name = basename($file);
    if (str_ends_with($name, '.min.js')) {
        continue;
    }
    $src = (string) file_get_contents($file);
    if (preg_match_all('#(xc_static|xc_uploads|xc_web)/#', $src, $m)) {
        echo "FALLO    $name  ->  " . count($m[0]) . " referencias\n";
        $legacy++;
        $fail++;
    }
}
if ($legacy === 0) {
    echo "OK       sin rutas obsoletas\n";
    $ok++;
}

// --- HTML generado con atributos sin comillas ----------------------------
echo str_repeat('-', 60) . "\n";
echo "HTML generado por JS\n";

$broken = 0;
foreach ($files as $file) {
    $name = basename($file);
    if (str_ends_with($name, '.min.js')) {
        continue;
    }
    $src = (string) file_get_contents($file);
    // src=XC.url(...)  o  src=XC.  -> atributo sin comillas
    if (preg_match('#\bsrc=XC\.|\bhref=XC\.#', $src)) {
        echo "FALLO    $name  -> atributo sin comillas\n";
        $broken++;
        $fail++;
    }
}
if ($broken === 0) {
    echo "OK       todos los atributos están entre comillas\n";
    $ok++;
}

// --- Recursos referenciados que no existen -------------------------------
echo str_repeat('-', 60) . "\n";
echo "Recursos referenciados (xc_url / xc_asset / xc_public)\n";

$prefixes = ['xc_url' => '', 'xc_asset' => 'assets/', 'xc_public' => 'storage/public/'];
$sources  = array_merge(
    glob($jsDir . '/*.js') ?: [],
    glob($root . '/app/views/*.php') ?: []
);

$dangling = [];
foreach ($sources as $file) {
    if (str_ends_with($file, '.min.js')) {
        continue;
    }
    $src = (string) file_get_contents($file);

    // Sólo literales completos: la ruta debe ir entrecomillada y ser cerrada
    $re = '#\b(xc_url|xc_asset|xc_public)\(\s*[\'"]([^\'"]*)[\'"]\s*\)#';
    if (!preg_match_all($re, $src, $matches, PREG_SET_ORDER)) {
        continue;
    }
    foreach ($matches as $m) {
        $path = $m[2];
        if ($path === '' || str_starts_with($path, 'http') || str_starts_with($path, '//')) {
            continue;
        }
        // Las rutas de aplicación (sin extensión) las resuelve el router
        if (!preg_match('#\.[a-z0-9]{2,4}$#i', $path)) {
            continue;
        }
        $full = $root . '/' . $prefixes[$m[1]] . $path;
        if (!file_exists($full)) {
            $key = $prefixes[$m[1]] . $path;
            if (!isset($dangling[$key])) {
                $dangling[$key] = basename($file);
            }
        }
    }
}

if ($dangling === []) {
    echo "OK       todos los recursos existen\n";
    $ok++;
} else {
    foreach ($dangling as $path => $from) {
        echo "FALLO    $path  (referenciado en $from)\n";
        $fail++;
    }
}

echo str_repeat('=', 60) . "\n";
printf("Resultado: %d OK, %d fallos, %d omitidos\n", $ok, $fail, $skip);

exit($fail > 0 ? 1 : 0);
