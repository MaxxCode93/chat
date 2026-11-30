<?php
// Pruebas del instalador. Sin opciones ejecuta las comprobaciones locales.
// Para pruebas reales de MySQL, usa una cuenta de TEST con permisos para
// CREATE/DROP DATABASE y establece XC_INSTALL_TEST_HOST, XC_INSTALL_TEST_USER
// y XC_INSTALL_TEST_PASS. Sólo se borran bases aleatorias creadas por el test.

require_once dirname(__DIR__) . '/app/lib/Installer.php';

// Evita que una configuración del sitio real influya en las raíces temporales.
foreach (['XC_DB_HOST', 'XC_DB_USER', 'XC_DB_PASS', 'XC_DB_NAME'] as $envName) {
    putenv($envName);
}

$ok = 0;
$fail = 0;
function check(bool $condition, string $label, string $detail = ''): void
{
    global $ok, $fail;
    if ($condition) {
        $ok++;
        echo "  OK   $label\n";
    } else {
        $fail++;
        echo '  FAIL ' . $label . ($detail !== '' ? ' (' . $detail . ')' : '') . "\n";
    }
}

function makeRoot(string $suffix): string
{
    $root = sys_get_temp_dir() . '/cyberone-installer-' . $suffix . '-' . bin2hex(random_bytes(5));
    mkdir($root . '/app/config', 0777, true);
    mkdir($root . '/install', 0777, true);
    mkdir($root . '/storage', 0777, true);
    copy(dirname(__DIR__) . '/install/schema.sql', $root . '/install/schema.sql');
    return $root;
}

function removeTestRoot(string $root): void
{
    if (!is_dir($root)) {
        return;
    }
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($files as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($root);
}

function localConfig(string $host, string $user, string $pass, string $name): string
{
    return "<?php\n" . '$server = ' . var_export($host, true) . ";\n"
        . '$username = ' . var_export($user, true) . ";\n"
        . '$password = ' . var_export($pass, true) . ";\n"
        . '$database = ' . var_export($name, true) . ";\n";
}

echo "CyberOne — instalación segura\n" . str_repeat('=', 65) . "\n\n";
$project = dirname(__DIR__);
$sql = (string) file_get_contents($project . '/install/schema.sql');
check(!preg_match('/^\s*(DROP|TRUNCATE)\s+TABLE\b/im', $sql), 'el esquema nunca borra tablas existentes');
check(substr_count($sql, '{email_admin}') === 1 && substr_count($sql, '{admin_password}') === 1
    && substr_count($sql, '{admin_create_date}') === 1, 'los tres marcadores aparecen una sola vez');
$entry = (string) file_get_contents($project . '/install/index.php');
check(str_contains($entry, "'/instalar'") && !str_contains($entry, 'multi_query'), '/install/ redirige a la ruta protegida');
$rules = (string) file_get_contents($project . '/.htaccess');
check(str_contains($rules, '^install/schema\\.sql$') && !str_contains($rules, 'schema\\.sql|css/|js/'), 'el esquema está protegido sin bloquear CSS y JS');

$root = makeRoot('local');
$installer = new Installer($root);
try {
    check(!$installer->isLocked(), 'sin marcador se puede iniciar el asistente');
    file_put_contents($root . '/storage/INSTALL_YES', '');
    $out = $installer->install(['admin_email' => 'test@example.com', 'admin_password' => 'secret']);
    check(!$out['ok'] && str_contains(implode(' ', $out['errors']), 'bloqueado'), 'el marcador bloquea también las peticiones POST');
    check(!is_file($root . '/app/config/config.local.php'), 'la petición bloqueada no escribe credenciales');
    unlink($root . '/storage/INSTALL_YES');

    // El serializador no debe interpolar $, comillas o barras en las claves.
    $method = new ReflectionMethod(Installer::class, 'writeConfiguration');
    $method->setAccessible(true);
    $credentials = ['host' => 'host\\test', 'user' => "u'ser", 'pass' => "p'\\\$x", 'name' => 'db'];
    $created = $method->invoke($installer, $credentials);
    check($created && $installer->configuredCredentials() === $credentials, 'las credenciales con caracteres especiales sobreviven sin cambios');
    $before = file_get_contents($root . '/app/config/config.local.php');
    $again = $method->invoke($installer, ['host' => 'otro', 'user' => 'otro', 'pass' => '', 'name' => 'otra']);
    check(!$again && file_get_contents($root . '/app/config/config.local.php') === $before, 'nunca se sobrescribe un config.local.php existente');
} finally {
    removeTestRoot($root);
}

$host = getenv('XC_INSTALL_TEST_HOST');
if ($host === false || $host === '') {
    echo "\n  OMIT Pruebas con MySQL real: define XC_INSTALL_TEST_HOST/USER/PASS para ejecutarlas.\n";
} elseif (!extension_loaded('mysqli')) {
    check(false, 'mysqli necesario para las pruebas reales');
} else {
    $user = getenv('XC_INSTALL_TEST_USER');
    $pass = getenv('XC_INSTALL_TEST_PASS');
    $user = $user === false ? 'root' : $user;
    $pass = $pass === false ? '' : $pass;
    mysqli_report(MYSQLI_REPORT_OFF);
    $connection = @mysqli_connect($host, $user, $pass);
    if (!$connection instanceof mysqli) {
        check(false, 'conectar a MySQL de pruebas', (string) mysqli_connect_error());
    } else {
        $databases = [];
        $roots = [];
        try {
            $newDatabase = static function () use ($connection, &$databases): string {
                $name = 'xc_install_test_' . bin2hex(random_bytes(8));
                if (!$connection->query('CREATE DATABASE `' . $name . '` CHARACTER SET latin1')) {
                    throw new RuntimeException('CREATE DATABASE: ' . $connection->error);
                }
                $databases[] = $name;
                return $name;
            };
            $newRoot = static function (string $name) use ($host, $user, $pass, &$roots): string {
                $root = makeRoot('mysql');
                $roots[] = $root;
                file_put_contents($root . '/app/config/config.local.php', localConfig($host, $user, $pass, $name));
                return $root;
            };
            $input = ['admin_email' => "o'brien@example.com", 'admin_password' => "secreto'\\\$123"];

            $name = $newDatabase();
            $testRoot = $newRoot($name);
            $ins = new Installer($testRoot);
            $connection->select_db($name);
            $connection->query('CREATE TABLE conservar (id INT PRIMARY KEY, dato VARCHAR(30))');
            $connection->query("INSERT INTO conservar VALUES (1, 'datos valiosos')");
            $configBefore = file_get_contents($testRoot . '/app/config/config.local.php');
            $invalid = $ins->install(['admin_email' => 'correo-invalido', 'admin_password' => '']);
            check(!$invalid['ok'] && count($invalid['errors']) === 2, 'valida correo y contraseña antes de tocar la base');
            $short = $ins->install(['admin_email' => 'test@example.com', 'admin_password' => 'abcde']);
            check(!$short['ok'] && str_contains(implode(' ', $short['errors']), '6 y 72'), 'rechaza claves nuevas de menos de 6 bytes');
            $blank = $ins->install(['admin_email' => 'test@example.com', 'admin_password' => '      ']);
            check(!$blank['ok'] && str_contains(implode(' ', $blank['errors']), 'solo espacios'), 'rechaza una contraseña formada solo por espacios');
            $result = $ins->install($input);
            $q = $connection->query('SELECT dato FROM conservar WHERE id = 1');
            $row = $q ? $q->fetch_assoc() : null;
            check(!$result['ok'] && str_contains(implode(' ', $result['errors']), 'ya contiene'), 'rechaza una base con tablas');
            check($row && $row['dato'] === 'datos valiosos', 'conserva los datos existentes intactos');
            check(!$ins->isLocked() && file_get_contents($testRoot . '/app/config/config.local.php') === $configBefore, 'no escribe marcador ni cambia configuración al rechazar');

            $name = $newDatabase();
            $testRoot = $newRoot($name);
            $ins = new Installer($testRoot);
            $connection->select_db($name);
            if (!$connection->query('CREATE VIEW vista_conservar AS SELECT 42 AS dato')) {
                throw new RuntimeException('CREATE VIEW: ' . $connection->error);
            }
            $result = $ins->install($input);
            $view = $connection->query('SELECT dato FROM vista_conservar');
            $row = $view ? $view->fetch_assoc() : null;
            check(!$result['ok'] && str_contains(implode(' ', $result['errors']), 'tablas o vistas'), 'rechaza una base que sólo contiene una vista');
            check($row && (int) $row['dato'] === 42 && !$ins->isLocked(), 'conserva la vista y no crea marcador');

            $name = $newDatabase();
            $testRoot = $newRoot($name);
            $ins = new Installer($testRoot);
            $connection->select_db($name);
            file_put_contents($testRoot . '/install/schema.sql', "\nESTA SENTENCIA NO ES SQL;\n", FILE_APPEND);
            $result = $ins->install($input);
            $q = $connection->query('SHOW TABLES');
            check(!$result['ok'] && str_contains(implode(' ', $result['errors']), 'importación se detuvo'), 'detecta un error en una sentencia posterior de multi_query');
            check(!$ins->isLocked(), 'no marca éxito tras un fallo parcial de SQL');
            check($q && $q->num_rows > 0, 'no borra automáticamente las tablas parciales');

            $name = $newDatabase();
            $testRoot = $newRoot($name);
            $ins = new Installer($testRoot);
            $connection->select_db($name);
            $configBefore = file_get_contents($testRoot . '/app/config/config.local.php');
            $held = fopen($testRoot . '/storage/install.lock', 'c');
            flock($held, LOCK_EX | LOCK_NB);
            $busy = $ins->install($input);
            flock($held, LOCK_UN);
            fclose($held);
            check(!$busy['ok'] && str_contains(implode(' ', $busy['errors']), 'curso'), 'no ejecuta instalaciones simultáneas');

            $result = $ins->install($input);
            check($result['ok'], 'importación limpia real', implode(' ', $result['errors']));
            $tables = $connection->query('SHOW TABLES');
            check($tables && $tables->num_rows === 17, 'se crean las 17 tablas originales');
            $q = $connection->query("SELECT user_email, user_passw, user_group, user_priv FROM users WHERE user_nick = 'admin'");
            $admin = $q ? $q->fetch_assoc() : null;
            check($admin && $admin['user_email'] === $input['admin_email'] && password_verify($input['admin_password'], $admin['user_passw']), 'admin conserva el correo especial y la contraseña hasheada');
            check($admin && (int) $admin['user_group'] === 16 && (int) $admin['user_priv'] === 255, 'admin mantiene rango 16 y privilegios 255');
            check($ins->isLocked(), 'el marcador se crea tras verificar la instalación');
            check(file_get_contents($testRoot . '/app/config/config.local.php') === $configBefore, 'la configuración existente queda intacta');
            $repeat = $ins->install($input);
            check(!$repeat['ok'], 'reinstalar queda bloqueado');
            $q = $connection->query("SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema = DATABASE() AND table_collation LIKE 'utf8mb4%'");
            $count = $q ? $q->fetch_assoc() : null;
            check($count && (int) $count['n'] === 17, 'las 17 tablas son utf8mb4 aunque la base fuera latin1');

            $name = $newDatabase();
            $testRoot = makeRoot('form');
            $roots[] = $testRoot;
            $ins = new Installer($testRoot);
            $form = $input + ['sql_host' => $host, 'sql_user' => $user, 'sql_pass' => $pass, 'sql_name' => $name];
            $result = $ins->install($form);
            check($result['ok'], 'instala también cuando las credenciales vienen del formulario', implode(' ', $result['errors']));
            $saved = $ins->configuredCredentials();
            check($saved === ['host' => $host, 'user' => $user, 'pass' => $pass, 'name' => $name], 'guarda una configuración nueva utilizable');
        } catch (Throwable $e) {
            check(false, 'ejecución con MySQL real', $e->getMessage());
        } finally {
            foreach ($roots as $r) {
                removeTestRoot($r);
            }
            foreach ($databases as $dbName) {
                // El nombre se generó aquí y CREATE DATABASE tuvo éxito.
                $connection->query('DROP DATABASE `' . $dbName . '`');
            }
            $connection->close();
        }
    }
}

echo "\n" . str_repeat('=', 65) . "\nRESULTADO: $ok OK / $fail FAIL\n";
exit($fail ? 1 : 0);
