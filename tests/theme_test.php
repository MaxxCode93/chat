<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Invariantes del tema v5 (Fase 5).
// |
// | El tema es una CAPA sobre main.css. Lo que hay que garantizar es que
// | siga siendo eso: que no reescriba la estructura, que se cargue después,
// | que el modo oscuro salga de variables y no de reglas duplicadas, y que
// | las clases que usa el chat de verdad estén cubiertas.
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

$css    = (string) file_get_contents("$root/assets/css/v5/theme.css");
$v4     = (string) file_get_contents("$root/assets/css/v4/main.css");
$js     = (string) file_get_contents("$root/assets/js/theme.js");
$home   = (string) file_get_contents("$root/app/views/home.php");

// ---------------------------------------------------------------------------
echo "Capa, no sustituto\n";

check(
    strlen($css) > 3000,
    'theme.css tiene contenido real',
    strlen($css) . ' bytes'
);

// Se mira el CSS de PANTALLA. En @media print quitar el margen del body es
// lo correcto, y ahí sí está.
preg_match('/@media print.*\z/s', $css, $mPrint);
$cssPantalla = $css;
if (isset($mPrint[0])) {
    $cssPantalla = substr($css, 0, -strlen($mPrint[0]));
}

check(
    !preg_match('/(^|\})\s*(html|body)\s*\{[^}]*margin\s*:\s*0\s*;/s', $cssPantalla),
    'no resetea márgenes globales en pantalla (rompería main.css)'
);

// El tema no debe redefinir el layout: nada de display:flex sobre contenedores
// estructurales de Bootstrap, ni anchos fijos en columnas.
$prohibidos = ['col-md-', 'col-sm-', 'container-fluid', 'row'];
$encontrados = [];
foreach ($prohibidos as $p) {
    if (str_contains($css, $p)) {
        $encontrados[] = $p;
    }
}
check($encontrados === [], 'no toca las clases de rejilla de Bootstrap', implode(', ', $encontrados));

check(
    !preg_match('/\.(chat-content|messages)[^{]*\{[^}]*position\s*:\s*absolute/s', $css),
    'no recoloca la zona de mensajes con position:absolute'
);

// ---------------------------------------------------------------------------
echo "\nModo oscuro\n";

check(
    substr_count($css, 'prefers-color-scheme: dark') === 1,
    'el modo automático se apoya en prefers-color-scheme'
);

check(
    str_contains($css, ':root[data-theme="dark"]'),
    'existe un modo oscuro explícito (data-theme="dark")'
);

// La gracia de las variables es no duplicar reglas: el bloque oscuro debe
// redefinir variables, no selectores de componentes.
preg_match('/:root\[data-theme="dark"\]\s*\{(.*?)\n\}/s', $css, $m);
$bloqueOscuro = $m[1] ?? '';
check($bloqueOscuro !== '', 'el bloque oscuro está delimitado');
check(
    !preg_match('/\.[a-z][\w-]*\s*[,{]/i', $bloqueOscuro),
    'el bloque oscuro sólo redefine variables, no selectores',
    substr(trim($bloqueOscuro), 0, 80)
);

// Contraste: los tres colores de texto sobre su fondo deben ser legibles.
function xc_luminancia(string $hex): float
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $rgb = [];
    foreach ([0, 2, 4] as $i) {
        $c = hexdec(substr($hex, $i, 2)) / 255;
        $rgb[] = $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
    }

    return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
}

function xc_contraste(string $a, string $b): float
{
    $la = xc_luminancia($a);
    $lb = xc_luminancia($b);

    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
}

preg_match('/--x-text:\s*(#[0-9a-f]{3,6});/i', $css, $t);
preg_match('/--x-bg:\s*(#[0-9a-f]{3,6});/i', $css, $b);
$ratio = xc_contraste($t[1] ?? '#000', $b[1] ?? '#fff');

check(
    $ratio >= 7.0,
    'texto sobre fondo cumple contraste AAA (>= 7:1)',
    sprintf('%.1f:1', $ratio)
);

preg_match('/--x-text-soft:\s*(#[0-9a-f]{3,6});/i', $css, $ts);
$ratioSoft = xc_contraste($ts[1] ?? '#333', $b[1] ?? '#fff');
check(
    $ratioSoft >= 4.5,
    'el texto secundario cumple AA (>= 4.5:1)',
    sprintf('%.1f:1', $ratioSoft)
);

// ---------------------------------------------------------------------------
echo "\nCobertura de componentes\n";

// Clases que el chat usa de verdad (vistas y CSS de la v4).
$componentes = [
    '.navbar', '.dropdown-menu', '.panel', '.form-control', '.btn-primary',
    '.modal-content', '.table', '.user-list', '.msg', '.badge', '.label',
];

foreach ($componentes as $c) {
    check(str_contains($css, $c), "cubre $c");
}

// ---------------------------------------------------------------------------
echo "\nAccesibilidad\n";

check(
    str_contains($css, 'focus-visible'),
    'el foco de teclado se ve (la v4 lo quitaba)'
);

check(
    str_contains($css, 'prefers-reduced-motion'),
    'respeta prefers-reduced-motion'
);

check(
    str_contains($css, '@media print'),
    'tiene estilos de impresión'
);

check(
    str_contains($css, '@media (max-width: 767px)'),
    'tiene ajustes para móvil'
);

// ---------------------------------------------------------------------------
echo "\nCarga en la vista\n";

$posV4  = strpos($home, 'css/v4/main.css');
$posV5  = strpos($home, 'css/v5/theme.css');

check($posV4 !== false && $posV5 !== false, 'la vista carga main.css y theme.css');
check($posV5 > $posV4, 'theme.css se carga DESPUÉS de main.css (si no, no gana)');

check(
    str_contains($home, 'id="xc-theme-toggle"'),
    'hay un control de tema en la barra'
);

check(
    str_contains($home, "localStorage.getItem('xc-theme')"),
    'el tema se aplica antes de pintar (sin destello blanco)'
);

// ---------------------------------------------------------------------------
echo "\nControl de tema\n";

foreach (['auto', 'light', 'dark'] as $modo) {
    check(str_contains($js, "'$modo'"), "el control soporta el modo $modo");
}

check(
    str_contains($js, "removeAttribute('data-theme')"),
    'el modo automático quita el atributo y deja decidir al sistema'
);

check(
    substr_count($js, 'try {') >= 2,
    'localStorage va protegido (falla en modo privado)'
);

// ---------------------------------------------------------------------------
echo "\nAvisos accesibles\n";

$a11y = (string) file_get_contents("$root/assets/js/a11y.js");

check($a11y !== '', 'assets/js/a11y.js existe');
check(
    str_contains($a11y, "setAttribute('aria-live', 'polite')"),
    'la región viva usa aria-live="polite" (no interrumpe)'
);
check(
    str_contains($a11y, "setAttribute('role', 'status')"),
    'la región viva tiene role="status"'
);
check(
    str_contains($css, '.x-sr-only'),
    'el CSS tiene la clase de texto sólo para lectores (display:none NO se lee)'
);
check(
    !preg_match('/\.x-sr-only\s*\{[^}]*display\s*:\s*none/s', $css),
    'x-sr-only no usa display:none (los lectores lo ignorarían)'
);
check(
    str_contains($home, "assets/js/a11y.js"),
    'la vista carga a11y.js'
);

// alertify no trae ARIA: tiene que ser la capa la que lo supla.
check(
    !str_contains((string) @file_get_contents("$root/assets/plugins/alertify/alertify.js"), 'aria-live'),
    'alertify no trae región viva propia (por eso hace falta la capa)'
);

echo "\n" . str_repeat('=', 72) . "\n";
echo sprintf("RESULTADO: %d OK / %d FAIL\n", $ok, $fail);

exit($fail > 0 ? 1 : 0);
