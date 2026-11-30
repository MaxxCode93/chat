<?php
// Smoke test del despacho de acciones de server.php sin tocar la BD.
$src = file_get_contents(dirname(__DIR__) . '/app/controllers/ChatGateway.php');

// Extraer las constantes de whitelist del código real (no duplicarlas a mano)
preg_match('/const ACCIONES_PUBLICAS = \[(.*?)\];/s', $src, $m1);
preg_match('/const ACCIONES_ANONIMAS = \[(.*?)\];/s', $src, $m2);
eval('$pub = [' . $m1[1] . '];');
eval('$anon = [' . $m2[1] . '];');

// Métodos reales de la clase chat.
// Desde la Fase 3 los métodos no viven en ChatGateway.php: la clase chat se
// compone con los traits de app/modules/. Hay que mirar los dos sitios o el
// test se queda sin métodos y marca todo como "sin implementar".
$fuentes = [$src];
foreach (glob(dirname(__DIR__) . '/app/modules/*.php') as $modulo) {
    $fuentes[] = (string) file_get_contents($modulo);
}
$metodos = [];
foreach ($fuentes as $fuente) {
    preg_match_all('/^\s*function\s+([a-zA-Z_]\w*)\s*\(/m', $fuente, $m3);
    $metodos = array_merge($metodos, $m3[1]);
}

echo "Métodos definidos en la clase chat: " . count($metodos) . "\n";
echo "Acciones en la lista blanca:        " . count($pub) . "\n";
echo "Acciones anónimas:                  " . implode(', ', $anon) . "\n\n";

$fail = 0;

// 1) Toda la lista blanca debe corresponder a un método existente
$fantasma = array_diff($pub, $metodos);
if ($fantasma) { echo "FAIL acciones en whitelist sin método: " . implode(', ', $fantasma) . "\n"; $fail++; }
else echo "OK   todas las acciones de la whitelist existen como método\n";

// 2) Los métodos internos NO deben ser invocables
$internos = ['insert','querystr','getdata','getvar','putvar','get','getip','dataip','getcou','navig','iscmd','thelog','sms_cmd','myfiles'];
$peligrosos = array_intersect($internos, $pub);
if ($peligrosos) { echo "FAIL métodos internos expuestos: " . implode(', ', $peligrosos) . "\n"; $fail++; }
else echo "OK   ningún método interno está expuesto al cliente\n";

// 3) Métodos sensibles que antes eran invocables por cualquiera
$antes = ['save','kill','viewban','deletefil','chgpassw','adm_del_foto'];
$sinWhitelist = array_diff($antes, $pub);
echo (count($sinWhitelist) ? "AVISO no alcanzables por whitelist: " . implode(', ', $sinWhitelist) : "OK   acciones sensibles conservadas y protegidas por sesión") . "\n";

// 4) Las acciones anónimas deben ser un subconjunto de la whitelist
if (array_diff($anon, $pub)) { echo "FAIL anónimas fuera de la whitelist\n"; $fail++; }
else echo "OK   las acciones anónimas son subconjunto válido\n";

// 5) Simulación de la condición de despacho
function permitido(string $act, bool $sesion, array $pub, array $anon, array $metodos): bool {
    return $act !== ''
        && in_array($act, $pub, true)
        && in_array($act, $metodos, true)
        && ($sesion || in_array($act, $anon, true));
}

echo "\n== Simulación de peticiones ==\n";
$casos = [
    ['start',        false, true,  'visitante abre el chat'],
    ['login',        false, true,  'visitante inicia sesión'],
    ['signup',       false, true,  'visitante se registra'],
    ['insert',       false, false, 'inyección: método interno sin sesión'],
    ['insert',       true,  false, 'inyección: método interno CON sesión'],
    ['eval',         true,  false, 'método inexistente'],
    ['getvar',       true,  false, 'lectura de configuración interna'],
    ['message',      false, false, 'escribir sin sesión'],
    ['message',      true,  true,  'escribir con sesión'],
    ['save',         false, false, 'cambiar rangos sin sesión'],
    ['save',         true,  true,  'cambiar rangos con sesión (sujeto a privilegios)'],
    ['kill',         false, false, 'expulsar sin sesión'],
    ['deletefil',    false, false, 'borrar archivos sin sesión'],
];
foreach ($casos as [$act, $sesion, $esperado, $desc]) {
    $real = permitido($act, $sesion, $pub, $anon, $metodos);
    $okc = ($real === $esperado);
    if (!$okc) $fail++;
    printf("  %s %-12s sesión=%-5s -> %-7s  %s\n", $okc ? 'OK  ' : 'FAIL', $act, $sesion ? 'sí' : 'no', $real ? 'PERMITE' : 'bloquea', $desc);
}

echo "\nRESULTADO: " . ($fail === 0 ? "TODO CORRECTO" : "$fail FALLOS") . "\n";
exit($fail ? 1 : 0);
