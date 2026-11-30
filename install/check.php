<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Comprobador de entorno y utilidades de la Fase 0.
// |
// | Uso por línea de comandos (no accesible por web):
// |     php install/check.php
// +------------------------------------------------------------------------+

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo por línea de comandos.');
}

$root = dirname(__DIR__);
$ok = 0;
$warn = 0;
$fail = 0;

function line_out(string $icon, string $label, string $detail = ''): void
{
    echo sprintf("%s %-46s %s\n", $icon, $label, $detail);
}

echo "\nCyberOne — comprobación de entorno\n";
echo str_repeat('=', 76) . "\n\n";

// --- .htaccess: reglas que rompen la portabilidad -------------------------
$htaccess = $root . '/.htaccess';
if (!is_file($htaccess)) {
    line_out('FAIL', '.htaccess', 'no existe: sin rutas amigables');
    $fail++;
} else {
    $rules = (string) file_get_contents($htaccess);

    // RewriteBase con "/" fija la raíz del servidor y rompe las subcarpetas.
    if (preg_match('#^\s*RewriteBase\s+/\s*$#mi', $rules)) {
        line_out('FAIL', '.htaccess RewriteBase /', 'rompe la portabilidad en subcarpeta');
        $fail++;
    } else {
        line_out('OK  ', '.htaccess sin RewriteBase absoluto');
        $ok++;
    }

    // ErrorDocument con ruta absoluta apunta al DocumentRoot, no al proyecto.
    if (preg_match('#^\s*ErrorDocument\s+\d+\s+/#mi', $rules)) {
        line_out('FAIL', '.htaccess ErrorDocument con ruta /', 'debe ser relativa o resolverse en PHP');
        $fail++;
    } else {
        line_out('OK  ', '.htaccess sin ErrorDocument absoluto');
        $ok++;
    }

    // Las reglas de reescritura del front controller
    if (preg_match('#RewriteRule\s+\^\s+index\.php#i', $rules)) {
        line_out('OK  ', '.htaccess reescribe a index.php');
        $ok++;
    } else {
        line_out('FAIL', '.htaccess', 'falta la regla ^ -> index.php');
        $fail++;
    }
}

// --- Instalación -----------------------------------------------------------
$install = (is_file($root . '/storage/INSTALL_YES')) ? 'instalado' : 'pendiente de /instalar';
line_out('OK  ', 'Estado', $install);
$ok++;

// --- Versión de PHP -------------------------------------------------------
$minPhp = '8.0.0';
$recommended = '8.4.0';
if (version_compare(PHP_VERSION, $recommended, '>=')) {
    line_out('OK  ', 'PHP ' . PHP_VERSION, '(recomendado >= ' . $recommended . ')');
    $ok++;
} elseif (version_compare(PHP_VERSION, $minPhp, '>=')) {
    line_out('WARN', 'PHP ' . PHP_VERSION, '(funciona, pero se recomienda ' . $recommended . ')');
    $warn++;
} else {
    line_out('FAIL', 'PHP ' . PHP_VERSION, '(mínimo requerido ' . $minPhp . ')');
    $fail++;
}

// --- Extensiones ----------------------------------------------------------
$extensions = [
    'mysqli'       => true,
    'pdo_mysql'    => true,
    'mbstring'     => true,
    'gd'           => true,   // redimensionado de avatares
    'openssl'      => true,   // SMTP con TLS
    'fileinfo'     => false,  // opcional pero deseable para validar subidas
    'exif'         => false,
];
foreach ($extensions as $ext => $required) {
    if (extension_loaded($ext)) {
        line_out('OK  ', 'Extensión ' . $ext);
        $ok++;
    } elseif ($required) {
        line_out('FAIL', 'Extensión ' . $ext, '(obligatoria)');
        $fail++;
    } else {
        line_out('WARN', 'Extensión ' . $ext, '(recomendada)');
        $warn++;
    }
}

// --- Hash de contraseñas --------------------------------------------------
$algo = defined('PASSWORD_ARGON2ID') ? 'argon2id' : 'bcrypt';
line_out('OK  ', 'Algoritmo de hash disponible', $algo);
$ok++;

// --- Código que rompía en PHP 8 ------------------------------------------
echo "\n" . str_repeat('-', 76) . "\n";
echo "Compatibilidad PHP 8 (patrones que rompían la ejecución)\n";
echo str_repeat('-', 76) . "\n";

$legacyPatterns = [
    'each()'        => '/= *@?each\s*\(/',
    'utf8_encode()' => '/utf8_encode\s*\(/',
    'utf8_decode()' => '/utf8_decode\s*\(/',
    'create_function()' => '/create_function\s*\(/',
    'ereg()'        => '/\bereg\s*\(/',
    'mysql_*()'     => '/\bmysql_(query|connect|fetch)/',
];

$phpFiles = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

$hits = array_fill_keys(array_keys($legacyPatterns), []);
foreach ($phpFiles as $file) {
    $path = $file->getPathname();
    if ($file->getExtension() !== 'php') {
        continue;
    }
    // Ignorar dependencias de terceros, node_modules y este mismo archivo
    if (preg_match('#/(node_modules|vendor|\.git)/#', $path)) {
        continue;
    }
    if (realpath($path) === realpath(__FILE__)) {
        continue;
    }
    $src = @file_get_contents($path);
    if ($src === false) {
        continue;
    }
    foreach ($legacyPatterns as $name => $regex) {
        if (preg_match_all($regex, $src, $m)) {
            $hits[$name][] = str_replace($root . '/', '', $path) . ' (' . count($m[0]) . ')';
        }
    }
}

foreach ($hits as $name => $files) {
    if (empty($files)) {
        line_out('OK  ', 'Sin usos de ' . $name);
        $ok++;
    } else {
        line_out('FAIL', 'Usos de ' . $name, implode(', ', $files));
        $fail++;
    }
}

// --- Configuración y seguridad -------------------------------------------
echo "\n" . str_repeat('-', 76) . "\n";
echo "Configuración\n";
echo str_repeat('-', 76) . "\n";

if (is_file($root . '/app/config/config.local.php')) {
    line_out('OK  ', 'config.local.php presente', '(credenciales fuera de git)');
    $ok++;
} elseif (is_file($root . '/app/config/config.php')) {
    line_out('WARN', 'Solo config.php', 'mueve las credenciales a config.local.php');
    $warn++;
} else {
    line_out('FAIL', 'Sin configuración de base de datos', 'ejecuta install.php');
    $fail++;
}

if (is_file($root . '/storage/.htaccess')) {
    line_out('OK  ', 'storage/ protegido con .htaccess');
    $ok++;
} else {
    line_out('FAIL', 'Falta storage/.htaccess', 'riesgo de ejecución de código subido');
    $fail++;
}

if (is_file($root . '/storage/INSTALL_YES')) {
    line_out('OK  ', 'Instalador bloqueado', '(storage/INSTALL_YES presente)');
    $ok++;
} else {
    line_out('WARN', 'Sitio no instalado', 'install.php sigue accesible');
    $warn++;
}

// --- Fase 2: base de datos -----------------------------------------------
echo "\n" . str_repeat('-', 76) . "\n";
echo "Base de datos\n";
echo str_repeat('-', 76) . "\n";

$schema = $root . '/install/schema.sql';

if (!is_file($schema)) {
    line_out('FAIL', 'install/schema.sql', 'no existe');
    $fail++;
} else {
    $sql = (string) file_get_contents($schema);
    $tablas = preg_match_all('#CREATE TABLE#i', $sql);

    line_out('OK  ', "Esquema: $tablas tablas", '(install/schema.sql)');
    $ok++;

    if (preg_match('#ENGINE\s*=\s*MyISAM#i', $sql)) {
        line_out('FAIL', 'Motor de tablas', 'quedan tablas MyISAM; ejecuta tests/schema_test.php');
        $fail++;
    } else {
        line_out('OK  ', 'Todas las tablas InnoDB', '(transacciones y bloqueo por fila)');
        $ok++;
    }

    if (preg_match('#CHARSET\s*=\s*(utf8|latin1)\s*;#i', $sql)) {
        line_out('FAIL', 'Codificación', 'queda utf8 de 3 bytes o latin1');
        $fail++;
    } else {
        line_out('OK  ', 'utf8mb4 en todo el esquema', '(emojis y caracteres fuera del BMP)');
        $ok++;
    }
}

// Conexión real, si hay credenciales. Nunca se muestra la contraseña.
if (is_file($root . '/app/config/config.local.php')) {
    try {
        require_once $root . '/app/lib/Database.php';

        $cfg = (static function (string $file): array {
            $server = $username = $password = $database = null;
            require $file;

            return compact('server', 'username', 'password', 'database');
        })($root . '/app/config/config.local.php');

        // En PHP 8 la comprobación de error de mysqli lanza excepciones por
        // defecto, y @ no las silencia. Sin esto, unas credenciales
        // incorrectas provocan un fatal en vez de un mensaje del chequeo.
        if (function_exists('mysqli_report')) {
            mysqli_report(MYSQLI_REPORT_OFF);
        }

        $link = @mysqli_connect($cfg['server'], $cfg['username'], $cfg['password'], $cfg['database']);

        if (!$link instanceof mysqli) {
            line_out('FAIL', 'Conexión MySQL', mysqli_connect_error() . ' (revisa config.local.php)');
            $fail++;
        } else {
            line_out('OK  ', 'Conexión MySQL', $cfg['server'] . '/' . $cfg['database']);
            $ok++;

            $charset = $link->query('SELECT @@character_set_database AS c')->fetch_assoc()['c'] ?? '?';
            if (str_starts_with($charset, 'utf8mb4')) {
                line_out('OK  ', 'Charset de la base', $charset);
                $ok++;
            } else {
                line_out('FAIL', 'Charset de la base', $charset . ' (debería ser utf8mb4)');
                $fail++;
            }

            // Tablas del esquema que no están en la base (o al revés)
            $res = $link->query('SHOW TABLES');
            $existentes = [];
            while ($row = $res->fetch_array(MYSQLI_NUM)) {
                $existentes[] = $row[0];
            }

            if (preg_match_all('#CREATE TABLE `(\w+)`#', (string) file_get_contents($schema), $m)) {
                $faltan = array_diff($m[1], $existentes);
                if ($faltan === []) {
                    line_out('OK  ', 'Todas las tablas del esquema existen');
                    $ok++;
                } else {
                    line_out('FAIL', 'Faltan tablas', implode(', ', $faltan));
                    $fail++;
                }
            }

            $motores = [];
            $res = $link->query("SELECT ENGINE, COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() GROUP BY ENGINE");
            while ($row = $res->fetch_assoc()) {
                $motores[$row['ENGINE']] = (int) $row['n'];
            }
            if (isset($motores['MyISAM'])) {
                line_out('FAIL', 'Tablas MyISAM en la base', $motores['MyISAM'] . ' tabla(s)');
                $fail++;
            } else {
                line_out('OK  ', 'Base de datos en InnoDB');
                $ok++;
            }

            mysqli_close($link);
        }
    } catch (Throwable $e) {
        line_out('FAIL', 'Comprobación de base de datos', $e->getMessage());
        $fail++;
    }
} else {
    line_out('WARN', 'Comprobación de conexión omitida', 'falta config.local.php');
    $warn++;
}

// --- Resultado ------------------------------------------------------------
echo "\n" . str_repeat('=', 76) . "\n";
printf("Resultado: %d OK, %d avisos, %d fallos\n\n", $ok, $warn, $fail);

exit($fail > 0 ? 1 : 0);
