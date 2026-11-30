<?php
// Regresiones de IP/GeoIP y escape() del cliente, sin MySQL ni red.
$root = dirname(__DIR__);
define('XC_ROOT', $root);
require_once $root . '/app/modules/Autenticacion.php';
require_once $root . '/app/lib/ChatHelpers.php';

final class AuthNetworkTestChat
{
    use \Server\Modules\Autenticacion;
}

$ok = 0;
$fail = 0;
function check(bool $condition, string $label): void
{
    global $ok, $fail;
    if ($condition) {
        ++$ok;
        echo "  OK   $label\n";
    } else {
        ++$fail;
        echo "  FAIL $label\n";
    }
}

foreach (['REMOTE_ADDR', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR'] as $name) {
    unset($_SERVER[$name]);
    putenv($name);
}
$_POST = [];
$chat = new AuthNetworkTestChat();
check($chat->dataip() === ['0'], 'IP ausente no causa índice indefinido');
check($chat->getip() === '0.0.0.0', 'IP ausente tiene un valor de respaldo');
check($chat->dataip('127.0.0.1') === ['7f000001'], 'IPv4 conserva el formato hexadecimal heredado');
check($chat->dataip('2001:db8::1') === ['2001:db8::1'], 'IPv6 válida se conserva');

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_X_FORWARDED_FOR'] = "1.2.3.4, ' OR 1=1 --";
$_POST['remote_ip'] = ['08080808'];
check($chat->dataip() === ['1020304', '7f000001'], 'descarta entradas inválidas y conserva la IP del servidor');
check($chat->getip() === '127.0.0.1', 'REMOTE_ADDR prevalece en getip');
if (!is_readable($root . '/storage/public/geoip/GeoIP.dat')) {
    check($chat->getcou('127.0.0.1') === 0, 'sin GeoIP.dat se usa país desconocido');
} else {
    echo "  OMIT GeoIP.dat existe; no se puede probar su ausencia sin modificarlo\n";
}

check(\Server\chat_decode_escape('Hola%20O%27Brien+%26%20caf%E9%20%uD83D%uDE00') === "Hola O'Brien+& café 😀",
    'comandos descodifican escape() sin perder + ni Unicode');
check(\Server\chat_decode_escape('%uD800') === "\xEF\xBF\xBD", 'un surrogate UTF-16 incompleto se sustituye');

echo "\nRESULTADO: $ok OK / $fail FAIL\n";
exit($fail > 0 ? 1 : 0);
