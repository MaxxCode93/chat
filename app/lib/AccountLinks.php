<?php
// Enlaces de cuenta y tokens de recuperación. No dependen de cambios de esquema.

/**
 * URL pública COMPLETA de la instalación, sin barra final.
 *
 * En producción se configura XC_PUBLIC_URL (constante en config.local.php o
 * variable de entorno). No se construyen enlaces de correo con un Host
 * arbitrario: un atacante podría hacer que el destinatario enviara el token a
 * su dominio. Para desarrollo local se admite únicamente el host de loopback.
 */
function xc_account_base_url(): ?string
{
    $configured = defined('XC_PUBLIC_URL') ? (string) XC_PUBLIC_URL : (string) (getenv('XC_PUBLIC_URL') ?: '');
    if ($configured !== '') {
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $configured)) return null;
        $parts = parse_url($configured);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || filter_var($configured, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        return rtrim($configured, '/');
    }

    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if (!preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::([0-9]{1,5}))?\z/i', $host, $match)
        || (isset($match[1]) && ((int) $match[1] < 1 || (int) $match[1] > 65535))) {
        return null;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https://' : 'http://') . $host . XC_BASE;
}

/** Una ruta que funciona también en instalaciones sin mod_rewrite. */
function xc_account_email_link(string $path): ?string
{
    $base = xc_account_base_url();
    return $base === null ? null : $base . '/index.php/' . ltrim($path, '/');
}

/**
 * Un token aleatorio de un solo uso, válido durante una hora.
 * El campo users.code mide 64 caracteres y también se usa para activar
 * cuentas: «r» distingue la recuperación y sólo se guarda un hash del token.
 *
 * @return array{token:string, record:string}
 */
function xc_recovery_issue(?int $now = null): array
{
    $expires = ($now ?? time()) + 3600;
    $token = sprintf('%010x', $expires) . bin2hex(random_bytes(24));
    return ['token' => $token, 'record' => xc_recovery_record_unchecked($token)];
}

function xc_recovery_record_unchecked(string $token): string
{
    return 'r' . substr($token, 0, 10) . substr(hash('sha256', $token), 0, 53);
}

/** Devuelve el valor guardado correspondiente sólo si el token no ha caducado. */
function xc_recovery_record(string $token, ?int $now = null): ?string
{
    if (!preg_match('/\A[0-9a-f]{58}\z/', $token)) return null;
    if (hexdec(substr($token, 0, 10)) <= ($now ?? time())) return null;
    return xc_recovery_record_unchecked($token);
}
