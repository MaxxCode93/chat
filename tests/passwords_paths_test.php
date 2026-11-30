<?php
define('XC_PASSWORD_ALGO', defined('PASSWORD_ARGON2ID') ? constant('PASSWORD_ARGON2ID') : PASSWORD_BCRYPT);
define('XC_PASSWORD_OPTIONS', defined('PASSWORD_ARGON2ID') ? ['memory_cost'=>65536,'time_cost'=>4,'threads'=>2] : ['cost'=>12]);
require dirname(__DIR__) . '/xc_include/passwords.php';
require dirname(__DIR__) . '/xc_include/security.php';

$ok = 0; $fail = 0;
function check($label, $cond) { global $ok,$fail; if ($cond) { $ok++; echo "  OK   $label\n"; } else { $fail++; echo "  FAIL $label\n"; } }

echo "== 1. Hash nuevo ==\n";
$h = xc_hash('secreto123');
check('formato moderno (' . (defined('PASSWORD_ARGON2ID') ? 'argon2id' : 'bcrypt') . ')', str_starts_with($h, '$argon2id$') || str_starts_with($h, '$2y$'));
check('verify correcto', xc_verify('secreto123', $h));
check('verify incorrecto rechazado', !xc_verify('otra', $h));
check('no necesita rehash', !xc_needs_rehash($h));

echo "== 2. Compatibilidad MD5 legacy ==\n";
$md5 = md5('clavevieja');
check('detecta hash legacy', xc_is_legacy_hash($md5));
check('verify contra MD5 antiguo', xc_verify('clavevieja', $md5));
check('MD5 incorrecto rechazado', !xc_verify('nop', $md5));
check('pide rehash', xc_needs_rehash($md5));

echo "== 3. Casos borde ==\n";
check('hash vacio no valida', !xc_verify('x', ''));
check('basura no valida', !xc_verify('x', 'no-es-un-hash'));
check('hashes distintos por salt', xc_hash('a') !== xc_hash('a'));

echo "== 4. Path traversal ==\n";
file_put_contents('/tmp/base_ok.txt', 'x');
@mkdir('/tmp/xcbase/sub', 0777, true);
file_put_contents('/tmp/xcbase/sub/ok.txt', 'x');
file_put_contents('/tmp/secreto.txt', 'x');
check('ruta legitima permitida', xc_safe_file_path('/tmp/xcbase', 'sub/ok.txt') !== null);
check('../../etc/passwd bloqueado', xc_safe_file_path('/tmp/xcbase', '../../secreto.txt') === null);
check('..\\..\\windows bloqueado', xc_safe_file_path('/tmp/xcbase', '..\\..\\secreto.txt') === null);
check('byte nulo bloqueado', xc_safe_file_path('/tmp/xcbase', "sub/ok.txt\0.png") === null);
check('archivo inexistente -> null', xc_safe_file_path('/tmp/xcbase', 'noexiste.txt') === null);
check('nombre absoluto queda en basename', xc_safe_filename('/etc/passwd') === 'passwd');
check('nombre con ../ saneado', xc_safe_filename('../../evil.php') === 'evil.php');
check('nombre vacio -> null', xc_safe_filename('') === null);

echo "\nRESULTADO: $ok OK / $fail FAIL\n";
exit($fail > 0 ? 1 : 0);
