<?php
// Instalación limpia. No modifica una base que ya contiene tablas ni vistas.
// Las operaciones DDL de MySQL no son transaccionales: si una importación
// falla a mitad, se informa y no se borra nada automáticamente.

final class Installer
{
    private string $root;

    public function __construct(string $root)
    {
        $this->root = rtrim($root, '/\\');
    }

    public function isLocked(): bool
    {
        return is_file($this->root . '/storage/INSTALL_YES');
    }

    public function hasConfiguration(): bool
    {
        if (is_file($this->root . '/app/config/config.local.php')) {
            return true;
        }

        foreach (['XC_DB_HOST', 'XC_DB_USER', 'XC_DB_PASS', 'XC_DB_NAME'] as $name) {
            if (getenv($name) !== false) {
                return true;
            }
        }
        return false;
    }

    /** Resuelve las credenciales con la misma prioridad que config.php. */
    public function configuredCredentials(): array
    {
        $file = $this->root . '/app/config/config.local.php';
        $local = is_file($file) ? (static function (string $path): array {
            $server = $username = $password = $database = null;
            require $path;
            return compact('server', 'username', 'password', 'database');
        })($file) : [];

        $envOr = static function (string $name, string $default): string {
            $value = getenv($name);
            return $value === false ? $default : $value;
        };

        return [
            'host' => (string) ($local['server'] ?? $envOr('XC_DB_HOST', 'localhost')),
            'user' => (string) ($local['username'] ?? $envOr('XC_DB_USER', 'root')),
            'pass' => (string) ($local['password'] ?? $envOr('XC_DB_PASS', '')),
            'name' => (string) ($local['database'] ?? $envOr('XC_DB_NAME', 'chat')),
        ];
    }

    /** Requisitos para instalar, no una lista de extensiones opcionales del chat. */
    public function requirements(): array
    {
        return [
            'PHP 8.0 o superior' => version_compare(PHP_VERSION, '8.0.0', '>='),
            'Extensión mysqli' => extension_loaded('mysqli'),
            'Sesiones de PHP' => function_exists('session_start'),
            'install/schema.sql legible' => is_readable($this->root . '/install/schema.sql'),
            'Carpeta storage escribible' => is_dir($this->root . '/storage') && is_writable($this->root . '/storage'),
            'Configuración disponible o carpeta app/config escribible' => $this->hasConfiguration()
                || (is_dir($this->root . '/app/config') && is_writable($this->root . '/app/config')),
        ];
    }

    /**
     * Instala sólo en la base indicada y únicamente si está vacía.
     * El controlador es responsable de validar el token CSRF del formulario.
     *
     * @return array{ok: bool, errors: list<string>}
     */
    public function install(array $input): array
    {
        if ($this->isLocked()) {
            return $this->error('El instalador está bloqueado porque el sitio figura como instalado.');
        }

        if (in_array(false, $this->requirements(), true)) {
            return $this->error('Falta algún requisito de la lista. Corrígelo antes de continuar.');
        }

        // Un único instalador a la vez; también se comprueba de nuevo el
        // marcador bajo el bloqueo para impedir dos envíos simultáneos.
        $lock = @fopen($this->root . '/storage/install.lock', 'c');
        if ($lock === false) {
            return $this->error('No se pudo crear el bloqueo de instalación en storage. Revisa sus permisos.');
        }
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            return $this->error('Ya hay una instalación en curso. Espera y vuelve a intentarlo.');
        }

        $db = null;
        $importStarted = false;
        try {
            if ($this->isLocked()) {
                return $this->error('El sitio acaba de instalarse; el instalador está bloqueado.');
            }

            $configured = $this->hasConfiguration();
            $value = static fn (string $key): string => isset($input[$key]) && is_string($input[$key])
                ? $input[$key] : '';
            $credentials = $configured ? $this->configuredCredentials() : [
                'host' => trim($value('sql_host')),
                'user' => trim($value('sql_user')),
                'pass' => $value('sql_pass'),
                'name' => trim($value('sql_name')),
            ];
            $email = trim($value('admin_email'));
            $password = $value('admin_password');
            $errors = [];
            foreach (['host', 'user', 'name'] as $field) {
                if ($credentials[$field] === '' || strpos($credentials[$field], "\0") !== false) {
                    $errors[] = 'Indica un host, un usuario y una base de datos válidos.';
                    break;
                }
            }
            if (strpos($credentials['pass'], "\0") !== false) {
                $errors[] = 'La contraseña de MySQL no es válida.';
            }
            if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Indica un correo válido para el administrador (máximo 190 caracteres).';
            }
            // PASSWORD_DEFAULT usa bcrypt; no se deben aceptar contraseñas que
            // bcrypt truncaría silenciosamente después de 72 bytes.
            if (strlen($password) < 6 || strlen($password) > 72 || trim($password) === '' || strpos($password, "\0") !== false) {
                $errors[] = 'La contraseña del administrador debe tener entre 6 y 72 bytes, no ser solo espacios y no contener caracteres nulos.';
            }
            if ($errors !== []) {
                return ['ok' => false, 'errors' => $errors];
            }

            mysqli_report(MYSQLI_REPORT_OFF);
            $db = @mysqli_connect($credentials['host'], $credentials['user'], $credentials['pass'], $credentials['name']);
            if (!$db instanceof mysqli) {
                $code = mysqli_connect_errno();
                $message = mysqli_connect_error();
                $hint = $code === 1049 ? ' Crea primero esa base de datos vacía en phpMyAdmin.' : '';
                return $this->error('No se pudo conectar con MySQL (código ' . $code . '): ' . $message . '.' . $hint);
            }
            if (!$db->set_charset('utf8mb4')) {
                return $this->error('No se pudo activar utf8mb4 en la conexión: ' . $db->error);
            }
            // El esquema fija este mismo modo. Se aplica antes de escapar los
            // marcadores para que el escape y la importación coincidan incluso
            // si el servidor usa NO_BACKSLASH_ESCAPES por defecto.
            if (!$db->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'")) {
                return $this->error('No se pudo configurar el modo SQL de la conexión: ' . $db->error);
            }

            // Nunca se vacía la base del usuario. El SQL tampoco contiene DROP
            // TABLE, por si otra conexión crea una tabla después de esta prueba.
            $tables = $db->query('SHOW FULL TABLES');
            if (!$tables instanceof mysqli_result) {
                return $this->error('No se pudo comprobar si la base está vacía: ' . $db->error);
            }
            $occupied = $tables->num_rows > 0;
            $tables->free();
            if ($occupied) {
                return $this->error('La base de datos ya contiene tablas o vistas. No se ha borrado ni modificado nada. Usa una base nueva y vacía.');
            }

            $sql = @file_get_contents($this->root . '/install/schema.sql');
            if ($sql === false || $sql === '') {
                return $this->error('No se pudo leer install/schema.sql.');
            }
            foreach (['{email_admin}', '{admin_password}', '{admin_create_date}'] as $placeholder) {
                if (substr_count($sql, $placeholder) !== 1) {
                    return $this->error('El esquema no contiene los marcadores de instalación esperados.');
                }
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            if (!is_string($hash)) {
                return $this->error('No se pudo proteger la contraseña del administrador.');
            }
            // strtr hace una sola pasada: un marcador dentro del correo no se
            // vuelve a sustituir. El escape utiliza el charset real de mysqli.
            $sql = strtr($sql, [
                '{email_admin}' => $db->real_escape_string($email),
                '{admin_password}' => $db->real_escape_string($hash),
                '{admin_create_date}' => $db->real_escape_string(date('Y-m-d H:i:s')),
            ]);

            // Un config.local.php preexistente (o variables de entorno) nunca
            // se modifica. Para uno nuevo se usa creación exclusiva y
            // var_export: contraseñas con $, comillas y barras siguen intactas.
            if (!$configured && !$this->writeConfiguration($credentials)) {
                return $this->error('No se pudo crear app/config/config.local.php. Revisa los permisos y que no exista ya.');
            }

            $importStarted = true;
            $importError = $this->importSchema($db, $sql);
            if ($importError !== '') {
                return $this->error('La importación se detuvo: ' . $importError . ' Pueden haberse creado algunas tablas. No se ha marcado el sitio como instalado; revisa la base antes de reintentar.');
            }

            $verification = $this->verifyInstallation($db, $email, $password);
            if ($verification !== '') {
                return $this->error($verification . ' El sitio no se ha marcado como instalado; revisa la base antes de reintentar.');
            }

            $marker = @fopen($this->root . '/storage/INSTALL_YES', 'x');
            if ($marker === false) {
                return $this->error('Las tablas y el administrador se han creado, pero no se pudo guardar storage/INSTALL_YES. Corrige los permisos y crea ese archivo manualmente; no repitas la instalación sobre esta base.');
            }
            fclose($marker);

            return ['ok' => true, 'errors' => []];
        } catch (Throwable $e) {
            // No registrar formularios ni consultas, que pueden contener claves.
            error_log('[CyberOne] Instalador: ' . get_class($e) . ': ' . $e->getMessage());
            $suffix = $importStarted
                ? ' La importación pudo crear algunas tablas; revisa la base antes de reintentar.' : '';
            return $this->error('No se pudo completar la instalación. Revisa el registro de PHP.' . $suffix);
        } finally {
            if ($db instanceof mysqli) {
                $db->close();
            }
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @return array{ok: false, errors: list<string>} */
    private function error(string $message): array
    {
        return ['ok' => false, 'errors' => [$message]];
    }

    private function writeConfiguration(array $credentials): bool
    {
        $file = $this->root . '/app/config/config.local.php';
        $content = "<?php\n// Credenciales locales generadas por el instalador. No subir a Git.\n"
            . '$server = ' . var_export($credentials['host'], true) . ";\n"
            . '$username = ' . var_export($credentials['user'], true) . ";\n"
            . '$password = ' . var_export($credentials['pass'], true) . ";\n"
            . '$database = ' . var_export($credentials['name'], true) . ";\n";
        $handle = @fopen($file, 'x');
        if ($handle === false) {
            return false;
        }
        $written = fwrite($handle, $content);
        $closed = fclose($handle);
        if ($written !== strlen($content) || !$closed) {
            @unlink($file);
            return false;
        }
        @chmod($file, 0600);
        return true;
    }

    /** Comprueba TODOS los resultados: multi_query sólo inicia la primera sentencia. */
    private function importSchema(mysqli $db, string $sql): string
    {
        if (!$db->multi_query($sql)) {
            return 'MySQL ' . $db->errno . ': ' . $db->error;
        }
        do {
            $result = $db->store_result();
            if ($result instanceof mysqli_result) {
                $result->free();
            } elseif ($db->field_count > 0) {
                return 'MySQL ' . $db->errno . ': ' . $db->error;
            }
            if (!$db->more_results()) {
                break;
            }
            if (!$db->next_result()) {
                return 'MySQL ' . $db->errno . ': ' . $db->error;
            }
        } while (true);
        return '';
    }

    private function verifyInstallation(mysqli $db, string $email, string $password): string
    {
        $expected = ['admins', 'banners', 'blokings', 'bwords', 'chistes', 'cmds', 'config',
            'files', 'friends', 'ip_ban', 'mail_templates', 'mess', 'messages', 'staff', 'system', 'users', 'visitas'];
        $result = $db->query('SHOW FULL TABLES');
        if (!$result instanceof mysqli_result) {
            return 'No se pudieron verificar las tablas: ' . $db->error;
        }
        $found = [];
        while ($row = $result->fetch_row()) {
            $found[] = $row[0];
        }
        $result->free();
        $missing = array_diff($expected, $found);
        if ($missing !== []) {
            return 'Faltan tablas tras la importación: ' . implode(', ', $missing) . '.';
        }

        $result = $db->query("SELECT user_email, user_passw, user_group, user_priv FROM users WHERE id = 1 AND user_nick = 'admin'");
        if (!$result instanceof mysqli_result) {
            return 'No se pudo verificar la cuenta del administrador: ' . $db->error;
        }
        $admin = $result->fetch_assoc();
        $result->free();
        if (!$admin || $admin['user_email'] !== $email || !password_verify($password, $admin['user_passw'])
            || (int) $admin['user_group'] !== 16 || (int) $admin['user_priv'] !== 255) {
            return 'La cuenta inicial del administrador no superó la verificación.';
        }
        return '';
    }
}
