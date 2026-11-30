<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Invariantes del reparto por módulos (Fase 3).
// |
// | El refactor movió 57 métodos de un archivo de 1600 líneas a ocho traits.
// | El riesgo es que con el tiempo vuelvan a cruzarse dependencias: un módulo
// | que llama a métodos privados de otro, o un helper que se duplica. Estas
// | comprobaciones fijan las reglas.
// +------------------------------------------------------------------------+

$root = dirname(__DIR__) . '/app';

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

$modulos = [
    'Nucleo', 'Autenticacion', 'Recuperacion', 'Mensajes',
    'Amigos', 'Perfil', 'Moderacion', 'Multimedia',
];

echo "Módulos\n";

foreach ($modulos as $m) {
    $ruta = "$root/modules/$m.php";
    check(is_file($ruta), "existe app/modules/$m.php");

    $src = (string) file_get_contents($ruta);
    check(
        (bool) preg_match('/^namespace Server\\\\Modules;/m', $src),
        "$m declara namespace Server\\Modules"
    );
    check(
        (bool) preg_match('/^trait ' . $m . '\b/m', $src),
        "$m es un trait"
    );
    check(
        !preg_match('/^\s*(class|interface|enum)\s+\w+/m', $src),
        "$m no declara clases sueltas"
    );
}

// ---------------------------------------------------------------------------
// La clase chat debe ser sólo composición, no lógica.
// ---------------------------------------------------------------------------
echo "\nComposición\n";

$gateway = (string) file_get_contents("$root/controllers/ChatGateway.php");

$cuerpoClase = '';
if (preg_match('/class chat \{(.*?)\n\}/s', $gateway, $m)) {
    $cuerpoClase = $m[1];
}

check($cuerpoClase !== '', 'la clase chat existe y está delimitada');

$metodosEnClase = preg_match_all('/function\s+\w+\s*\(/', $cuerpoClase);
check(
    $metodosEnClase === 0,
    'la clase chat no declara métodos propios (todo va en módulos)',
    $metodosEnClase === false ? 'error de regex' : "$metodosEnClase encontrados"
);

preg_match_all('/^\s*use Modules\\\\(\w+);/m', $cuerpoClase, $m);
$usados = $m[1] ?? [];
sort($usados);
$esperados = $modulos;
sort($esperados);
check(
    $usados === $esperados,
    'la clase chat usa los ocho módulos',
    'usa: ' . implode(', ', $usados)
);

foreach ($modulos as $m) {
    check(
        (bool) preg_match('#^require_once XC_ROOT \. \'/app/modules/' . $m . '\.php\';#m', $gateway),
        "ChatGateway.php carga $m.php"
    );
}

check(
    str_contains($gateway, "require_once XC_ROOT . '/app/lib/ChatHelpers.php';"),
    'ChatGateway.php carga los helpers compartidos'
);

// ---------------------------------------------------------------------------
// Los helpers compartidos no deben duplicarse en los módulos.
// ---------------------------------------------------------------------------
echo "\nHelpers compartidos\n";

$helpers = (string) file_get_contents("$root/lib/ChatHelpers.php");
check(
    (bool) preg_match('/^namespace Server;/m', $helpers),
    'ChatHelpers.php está en el namespace Server (no en Modules)'
);

foreach (['thelog', 'sms_cmd', 'iscmd'] as $f) {
    check(
        (bool) preg_match('/^function ' . $f . '\s*\(/m', $helpers),
        "$f() vive en ChatHelpers.php"
    );

    $duplicado = false;
    foreach ($modulos as $m) {
        $src = (string) file_get_contents("$root/modules/$m.php");
        if (preg_match('/^\s*function ' . $f . '\s*\(/m', $src)) {
            $duplicado = true;
        }
    }
    check(!$duplicado, "$f() no está duplicada en ningún módulo");
}

// ---------------------------------------------------------------------------
// Nada de Composer: el proyecto carga todo con require_once.
// ---------------------------------------------------------------------------
echo "\nSin Composer\n";

foreach (array_merge(["$root/controllers/ChatGateway.php", "$root/lib/ChatHelpers.php"],
    array_map(fn ($m) => "$root/modules/$m.php", $modulos)) as $ruta) {
    $src = (string) file_get_contents($ruta);
    check(
        !preg_match('/vendor\/autoload\.php|^\s*use Composer\\\\/m', $src),
        basename($ruta) . ' no depende de Composer'
    );
}

echo "\n" . str_repeat('=', 72) . "\n";
echo sprintf("RESULTADO: %d OK / %d FAIL\n", $ok, $fail);

exit($fail > 0 ? 1 : 0);
