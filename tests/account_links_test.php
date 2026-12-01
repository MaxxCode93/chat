<?php
// Pruebas puras: no requieren MySQL ni envían correo.
define('XC_BASE', '/chat');
require dirname(__DIR__) . '/app/lib/AccountLinks.php';
$ok = 0; $fail = 0;
function check($condition, $message) {
    global $ok, $fail;
    echo ($condition ? 'OK   ' : 'FAIL ') . $message . "\n";
    if ($condition) $ok++; else $fail++;
}

putenv('XC_PUBLIC_URL');
$_SERVER['HTTP_HOST'] = 'localhost:8080';
$_SERVER['HTTPS'] = 'off';
check(xc_account_email_link('activar/abc') === 'http://localhost:8080/chat/index.php/activar/abc', 'origen local y subcarpeta');
$_SERVER['HTTP_HOST'] = 'evil.example';
check(xc_account_email_link('activar/abc') === null, 'Host arbitrario no controla el enlace');
$_SERVER['HTTP_HOST'] = 'localhost:99999';
check(xc_account_base_url() === null, 'se rechaza un puerto inválido');
putenv('XC_PUBLIC_URL=https://comunidad.example/chat');
check(xc_account_email_link('recuperar/abc') === 'https://comunidad.example/chat/index.php/recuperar/abc', 'URL pública configurada ignora Host');
putenv('XC_PUBLIC_URL=https://user:pass@comunidad.example/chat');
check(xc_account_base_url() === null, 'se rechazan credenciales dentro de la URL');
putenv('XC_PUBLIC_URL=https://comunidad.example/chat?destino=otro');
check(xc_account_base_url() === null, 'se rechazan parámetros en la URL base');
putenv('XC_PUBLIC_URL');

$first = xc_recovery_issue(1700000000);
$second = xc_recovery_issue(1700000000);
check(strlen($first['token']) === 58 && strlen($first['record']) === 64, 'token y hash caben en el esquema');
check($first['token'] !== $second['token'] && $first['record'] !== $second['record'], 'cada solicitud tiene entropía nueva');
check(strpos($first['record'], $first['token']) === false, 'el token no se guarda en texto claro');
check(xc_recovery_record($first['token'], 1700003599) === $first['record'], 'válido antes de una hora');
check(xc_recovery_record($first['token'], 1700003600) === null, 'caduca al cumplirse una hora');
check(xc_recovery_record('1', 1700000000) === null, 'el ID predecible antiguo no es un token');
check(xc_recovery_record(strtoupper($first['token']), 1700000000) === null, 'se exige el formato exacto del token');

echo "RESULTADO: $ok OK / $fail FAIL\n";
exit($fail ? 1 : 0);
