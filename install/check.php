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

// --- Resultado ------------------------------------------------------------
echo "\n" . str_repeat('=', 76) . "\n";
printf("Resultado: %d OK, %d avisos, %d fallos\n\n", $ok, $warn, $fail);

exit($fail > 0 ? 1 : 0);
