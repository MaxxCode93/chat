<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Endurecimiento común: sesión, errores, cabeceras y rutas seguras.
// +------------------------------------------------------------------------+
// Este archivo debe incluirse ANTES de config.php cuando se quiera aplicar
// la configuración de sesión (ésta se inicia dentro de config.php).
// +------------------------------------------------------------------------+

if (!defined('XC_SECURITY_LOADED')) {
    define('XC_SECURITY_LOADED', true);

    // --- Zona horaria y charset -------------------------------------------
    date_default_timezone_set('America/Havana');
    if (function_exists('mb_internal_encoding')) {
        mb_internal_encoding('UTF-8');
    }

    // --- Errores: nunca al navegador, siempre al log -----------------------
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/../../storage/logs/php-error.log');
    error_reporting(E_ALL);

    // MySQLi devuelve false en lugar de lanzar excepción fatal.
    // (En PHP 8.1+ el modo por defecto es lanzar; sin esto, un simple
    //  "tabla no encontrada" tumba la petición con un 500 en blanco.)
    if (function_exists('mysqli_report')) {
        mysqli_report(MYSQLI_REPORT_OFF);
    }

    // --- Sesión endurecida -------------------------------------------------
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        if ($isHttps) {
            ini_set('session.cookie_secure', '1');
        }
        // Nota: NO se cambia session_name() a propósito. Hacerlo invalidaría
        // las sesiones activas y echaría a todos los usuarios conectados.
        // El beneficio real está en los flags de arriba.
    }

    // --- Cabeceras de seguridad -------------------------------------------
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-XSS-Protection: 0'); // obsoleto; el filtro por defecto crea agujeros
        // 'unload' deshabilitado a propósito: está obsoleto y los navegadores
        // ya no lo permiten (usamos 'pagehide' en su lugar).
        header('Permissions-Policy: geolocation=(), camera=(), unload=(), microphone=(self)');

        if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}

// -------------------------------------------------------------------------
// Helpers
// -------------------------------------------------------------------------

if (!function_exists('xc_safe_file_path')) {
    /**
     * Resuelve una ruta dentro de un directorio base y garantiza que no se
     * pueda escapar de él (mitiga path traversal del tipo ../../etc/passwd).
     *
     * @param string $base    Directorio base (absoluto o relativo).
     * @param string $userPath Ruta recibida del usuario.
     * @return string|null    Ruta absoluta real, o null si es insegura.
     */
    function xc_safe_file_path(string $base, string $userPath): ?string
    {
        // Sin bytes nulos: cortan la ruta en C.
        if (strpos($userPath, "\0") !== false || $userPath === '') {
            return null;
        }

        $realBase = realpath($base);
        if ($realBase === false) {
            return null;
        }

        $candidate = realpath($realBase . DIRECTORY_SEPARATOR . $userPath);
        if ($candidate === false) {
            return null; // no existe: no hay nada que servir
        }

        $prefix = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (strpos($candidate, $prefix) !== 0) {
            return null; // se ha salido del directorio permitido
        }

        return $candidate;
    }
}

if (!function_exists('xc_safe_filename')) {
    /**
     * Limpia un nombre de archivo recibido por parámetro.
     */
    function xc_safe_filename(string $name): ?string
    {
        $name = basename(str_replace("\0", '', $name));
        if ($name === '' || $name === '.' || $name === '..') {
            return null;
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $name)) {
            return null;
        }
        if (strlen($name) > 255) {
            return null;
        }

        return $name;
    }
}

if (!function_exists('xc_stream_file')) {
    /**
     * Envía un archivo como descarga con las cabeceras correctas.
     * Centraliza la lógica que antes estaba duplicada en downfile/downvoice.
     */
    function xc_stream_file(string $absolutePath, string $downloadName): bool
    {
        if (!is_file($absolutePath) || !is_readable($absolutePath)) {
            http_response_code(404);
            return false;
        }

        $size = filesize($absolutePath);
        $downloadName = xc_safe_filename($downloadName) ?? 'descarga';

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . addcslashes($downloadName, '"\\') . '"');
        header('Content-Transfer-Encoding: binary');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . $size);

        if ($size > 0) {
            readfile($absolutePath);
        }

        return true;
    }
}

if (!function_exists('xc_csrf_token')) {
    /**
     * Token CSRF de la sesión.
     *
     * Sin esto, cualquier página externa podía hacer que el navegador de un
     * usuario con sesión abierta enviara peticiones al gateway (un formulario
     * oculto con data=act=kill&user=... basta). Se genera uno por sesión y se
     * reutiliza: no hay que rotarlo en cada petición porque el chat manda
     * varias por segundo y el long-polling las reordenaría.
     */
    function xc_csrf_token(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['xc_csrf']) || !is_string($_SESSION['xc_csrf'])) {
            $_SESSION['xc_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['xc_csrf'];
    }
}

if (!function_exists('xc_csrf_check')) {
    /**
     * Comprueba el token recibido contra el de la sesión.
     *
     * hash_equals y no ===: la comparación de cadenas normal se detiene en el
     * primer byte distinto y eso filtra, byte a byte, cuánto se parece el
     * token enviado al correcto.
     */
    function xc_csrf_check(?string $recibido): bool
    {
        if ($recibido === null || $recibido === '') {
            return false;
        }

        $esperado = $_SESSION['xc_csrf'] ?? '';

        return is_string($esperado) && $esperado !== '' && hash_equals($esperado, $recibido);
    }
}
