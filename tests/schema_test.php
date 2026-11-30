<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Invariantes del esquema de base de datos (Fase 2).
// |
// | No necesita MySQL: lee install/schema.sql y comprueba las reglas que
// | el proyecto NO puede romper. Si alguien toca el esquema y se salta una,
// | el test falla antes de llegar a producción.
// |
// | Uso:  php tests/schema_test.php
// +------------------------------------------------------------------------+

$root = dirname(__DIR__);
$file = $root . '/install/schema.sql';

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

if (!is_file($file)) {
    echo "No existe install/schema.sql\n";
    exit(1);
}

$sql = (string) file_get_contents($file);

echo "CyberOne — esquema de base de datos\n";
echo str_repeat('=', 64) . "\n\n";

// ---------------------------------------------------------------------------
// Tablas: las 17 de siempre. Ni una menos, ni renombrada.
// ---------------------------------------------------------------------------
echo "Tablas\n";

$expected = [
    'admins', 'banners', 'blokings', 'bwords', 'chistes', 'cmds', 'config',
    'files', 'friends', 'ip_ban', 'mail_templates', 'mess', 'messages',
    'staff', 'system', 'users', 'visitas',
];

preg_match_all('#CREATE TABLE `(\w+)`#', $sql, $m);
$found = $m[1];

sort($found);
$sorted = $expected;
sort($sorted);

check($found === $sorted, count($expected) . ' tablas esperadas', implode(', ', array_diff($sorted, $found)));

// Nombres exactos de las columnas que el código consulta
foreach (['users' => ['user_group', 'user_priv', 'user_start', 'user_nick', 'user_passw']] as $table => $cols) {
    $block = tableBlock($sql, $table);
    $missing = array_filter($cols, static fn (string $c): bool => !str_contains($block, "`$c`"));
    check($missing === [], "$table conserva " . implode(', ', $cols), implode(', ', $missing));
}

// ---------------------------------------------------------------------------
// Motor y codificación
// ---------------------------------------------------------------------------
echo "\nMotor y codificación\n";

check(!preg_match('#ENGINE\s*=\s*MyISAM#i', $sql), 'ninguna tabla en MyISAM');

$engines = preg_match_all('#ENGINE\s*=\s*InnoDB#i', $sql);
check($engines === count($expected), "las $engines tablas son InnoDB");

check(!preg_match('#CHARSET\s*=\s*utf8\s*;#i', $sql), 'nada en utf8 de 3 bytes');
check(!preg_match('#CHARSET\s*=\s*latin1#i', $sql), 'nada en latin1');
check(
    preg_match_all('#CHARSET\s*=\s*utf8mb4#i', $sql) === count($expected),
    'todas en utf8mb4'
);
check(str_contains($sql, 'SET NAMES utf8mb4'), 'SET NAMES utf8mb4 en la cabecera');

// ---------------------------------------------------------------------------
// Índices: los que evitan escaneos completos en cada ping del chat
// ---------------------------------------------------------------------------
echo "\nÍndices\n";

$users = tableBlock($sql, 'users');
check(str_contains($users, 'UNIQUE KEY `user_nick`'), 'users.user_nick único (login)');
check(str_contains($users, 'UNIQUE KEY `user_email`'), 'users.user_email único (recuperar)');
check(str_contains($users, 'KEY `user_online_status`'), 'users(user_online, user_status) para la lista de conectados');

$cmds = tableBlock($sql, 'cmds');
check(str_contains($cmds, 'KEY `mfrom_mdest`'), 'cmds(mfrom, mdest) para el filtro del gateway');
check(str_contains($cmds, 'KEY `mtime`'), 'cmds.mtime para la purga de mensajes viejos');

$friends = tableBlock($sql, 'friends');
check(str_contains($friends, 'KEY `de_estado`'), 'friends(de, estado)');
check(str_contains($friends, 'KEY `para_estado`'), 'friends(para, estado)');

$messages = tableBlock($sql, 'messages');
check(str_contains($messages, 'KEY `para_visto`'), 'messages(para, visto) para el contador de no leídos');

check(str_contains(tableBlock($sql, 'system'), 'PRIMARY KEY (`item`)'), 'system.item es clave primaria');
check(str_contains(tableBlock($sql, 'visitas'), 'UNIQUE KEY `fecha`'), 'visitas: una fila por día');

// ---------------------------------------------------------------------------
// Tipos: nada de int(255) ni booleanos de 255 bits
// ---------------------------------------------------------------------------
echo "\nTipos de columna\n";

check(!preg_match('#\bint\(\d+\)#i', $sql), 'sin anchos de INT obsoletos (int(255))');

// Los flags son tinyint(1)
foreach (['acp', 'mudo', 'visto', 'online', 'user_online'] as $flag) {
    check(
        (bool) preg_match('#`' . $flag . '`\s+tinyint\(1\)#i', $sql),
        "$flag es tinyint(1)"
    );
}

// Los ids no pueden ser signed si nunca son negativos
check(
    (bool) preg_match('#`id`\s+int unsigned NOT NULL AUTO_INCREMENT#i', tableBlock($sql, 'users')),
    'users.id unsigned'
);

// IPs en IPv6 (varchar(45)), no varchar(11)
foreach (['ip_ban' => 'ip', 'users' => 'user_ip'] as $table => $col) {
    $block = tableBlock($sql, $table);
    check(
        (bool) preg_match('#`' . $col . '`\s+varchar\((4[0-9])\)#i', $block),
        "$table.$col admite IPv6 (varchar(45))"
    );
}

// Una PK no puede ser nullable
check(
    substr_count($sql, 'PRIMARY KEY') === substr_count($sql, 'CREATE TABLE'),
    'todas las tablas declaran PRIMARY KEY'
);

// ---------------------------------------------------------------------------
// Datos iniciales coherentes
// ---------------------------------------------------------------------------
echo "\nDatos iniciales\n";

check(str_contains($sql, "'Webmaster'") === false, 'no se duplican nombres de rango en el SQL', 'los rangos viven en el código, no aquí');

// El admin por defecto debe ser Webmaster (16); 17 no existe.
preg_match("#INSERT INTO `admins`[^;]+#s", $sql, $ma);
check(
    isset($ma[0]) && (bool) preg_match("#\(\s*1,\s*1,\s*'admin',\s*255,\s*\d+,\s*16,#", $ma[0]),
    'admin sembrado con user_group = 16 (Webmaster)',
    'el máximo de la tabla groups es 16'
);

preg_match("#INSERT INTO `users`[^;]+#s", $sql, $mu);
check(
    isset($mu[0]) && str_contains($mu[0], '{admin_password}') && str_contains($mu[0], '{email_admin}'),
    'users: el instalador sustituye correo y contraseña',
    'sin marcadores no habría forma de crear el primer admin'
);
// El valor de user_passw debe ser exactamente el marcador que el instalador
// sustituye por un hash. Si alguien deja una contraseña real, esto falla.
$hasPlainPass = false;
if (isset($mu[0]) && preg_match("#\(\s*1,\s*'admin',\s*'[^']*',\s*'([^']*)'#", $mu[0], $mp)) {
    $hasPlainPass = $mp[1] !== '{admin_password}';
}
check(isset($mu[0]) && !$hasPlainPass, 'users: no hay contraseña en claro en el SQL', 'user_passw debe ser {admin_password}');

// Placeholders que el instalador espera encontrar
foreach (['{email_admin}', '{admin_password}', '{admin_create_date}'] as $ph) {
    check(str_contains($sql, $ph), "marcador $ph presente");
}

// ---------------------------------------------------------------------------
// Deriva entre el código y el esquema
//
// Si alguien renombra una columna en el SQL pero no en el gateway (o al
// revés), aquí salta. Se revisan los INSERT y los UPDATE del controlador
// del chat, que es el que escribe en la base en cada petición.
// ---------------------------------------------------------------------------
echo "\nDeriva código/esquema\n";

$gateway = $root . '/app/controllers/ChatGateway.php';
$drift = [];

if (is_file($gateway)) {
    $code = (string) file_get_contents($gateway);

    // INSERT INTO tabla (cols) VALUES ...
    preg_match_all('#INSERT INTO (\w+)\s*\(([^)]*)\)#i', $code, $ins, PREG_SET_ORDER);
    foreach ($ins as $m) {
        $table = $m[1];
        $cols = array_map(static fn (string $c): string => trim($c, " \t'\""), explode(',', $m[2]));
        foreach ($cols as $col) {
            if ($col === '') {
                continue;
            }
            $block = tableBlock($sql, $table);
            if ($block === '') {
                $drift[] = "tabla inexistente en el esquema: $table";
            } elseif (!str_contains($block, "`$col`")) {
                $drift[] = "$table.$col (INSERT)";
            }
        }
    }

    // UPDATE tabla SET col = ...
    preg_match_all('#UPDATE (\w+) SET ([^\']*?)(?:WHERE|$)#i', $code, $upd, PREG_SET_ORDER);
    foreach ($upd as $m) {
        $table = $m[1];
        $block = tableBlock($sql, $table);
        preg_match_all('#(\w+)\s*=#', $m[2], $sets);
        foreach ($sets[1] as $col) {
            if ($col === '') {
                continue;
            }
            if ($block === '') {
                $drift[] = "tabla inexistente en el esquema: $table";
            } elseif (!str_contains($block, "`$col`")) {
                $drift[] = "$table.$col (UPDATE)";
            }
        }
    }

    check($drift === [], 'el gateway sólo escribe columnas que existen', implode(', ', array_unique($drift)));
} else {
    check(false, 'app/controllers/ChatGateway.php existe');
}

// El instalador espera estos tres marcadores y el esquema los ofrece
$installer = $root . '/install/index.php';
if (is_file($installer)) {
    $inst = (string) file_get_contents($installer);
    $used = preg_match_all("#\{([a-z_]+)\}#", $inst, $im) ? array_unique($im[1]) : [];
    $missing = [];
    foreach ($used as $marker) {
        if (!str_contains($sql, '{' . $marker . '}')) {
            $missing[] = $marker;
        }
    }
    check($missing === [], 'el instalador no sustituye marcadores inexistentes', implode(', ', $missing));
}

// El instalador ya no puede sobrescribir el .htaccess
if (is_file($installer)) {
    $inst = (string) file_get_contents($installer);
    check(
        !preg_match("#fopen\s*\(\s*['\"]\.htaccess#i", $inst),
        'el instalador no sobrescribe el .htaccess',
        'sobrescribirlo deshacía el enrutado'
    );
}

echo "\n" . str_repeat('=', 64) . "\n";
printf("RESULTADO: %d OK / %d FAIL\n", $ok, $fail);

exit($fail > 0 ? 1 : 0);

// ---------------------------------------------------------------------------

function tableBlock(string $sql, string $table): string
{
    $start = strpos($sql, "CREATE TABLE `$table`");
    if ($start === false) {
        return '';
    }

    $end = strpos($sql, ';', $start);

    return $end === false ? substr($sql, $start) : substr($sql, $start, $end - $start);
}
