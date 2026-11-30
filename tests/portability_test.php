<?php
// Simula distintos despliegues para comprobar la detección de subcarpeta.
function detectar(string $scriptName): string {
    if ($scriptName !== '' && substr($scriptName, -1) === '/') { $scriptName .= 'index.php'; }
    $dir = rtrim(dirname($scriptName), '/');
    if ($dir === '.' || $dir === '/') { $dir = ''; }
    return $dir;
}
$casos = [
    '/index.php'              => '',
    '/chat/index.php'         => '/chat',
    '/cualquiernombre/index.php' => '/cualquiernombre',
    '/a/b/c/index.php'        => '/a/b/c',
    '/chat/'                  => '/chat',
];
$ok=0;$fail=0;
foreach ($casos as $script => $esperado) {
    $real = detectar($script);
    if ($real === $esperado) { $ok++; echo "  OK   $script -> '$real'\n"; }
    else { $fail++; echo "  FAIL $script -> '$real' (esperado '$esperado')\n"; }
}
// Y que un enlace generado respete la base
function url(string $base, string $path): string { return rtrim($base,'/') . '/' . ltrim($path,'/'); }
$checks = [
    ['','assets/js/app.js','/assets/js/app.js'],
    ['/chat','assets/js/app.js','/chat/assets/js/app.js'],
    ['/cualquiernombre','storage/public/avatars/0/x.png','/cualquiernombre/storage/public/avatars/0/x.png'],
];
foreach ($checks as [$b,$p,$e]) {
    $real = url($b,$p);
    if ($real === $e) { $ok++; echo "  OK   base '$b' -> $real\n"; }
    else { $fail++; echo "  FAIL base '$b' -> $real (esperado '$e')\n"; }
}
echo "\nRESULTADO: $ok OK / $fail FAIL\n"; exit($fail?1:0);
