<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Hashing de contraseñas compatible con PHP 8.4
// +------------------------------------------------------------------------+
//
// Estrategia de migración transparente:
//
//   - Las contraseñas nuevas se guardan con password_hash() (bcrypt o argon2id).
//   - Las contraseñas antiguas están en MD5 (32 caracteres hexadecimales).
//   - Al iniciar sesión, se verifica contra el formato detectado y, si es MD5,
//     se re-hashea automáticamente sin que el usuario note nada.
//
// Así no se pierde ninguna cuenta y se va vaciando el MD5 de la base de datos
// conforme la gente entra.
//

if (!function_exists('xc_hash')) {
    /**
     * Devuelve el hash seguro de una contraseña en claro.
     */
    function xc_hash(string $plain): string
    {
        return password_hash($plain, XC_PASSWORD_ALGO, XC_PASSWORD_OPTIONS);
    }
}

if (!function_exists('xc_is_legacy_hash')) {
    /**
     * ¿El hash almacenado es un MD5 antiguo?
     */
    function xc_is_legacy_hash(string $stored): bool
    {
        return (bool) preg_match('/^[a-f0-9]{32}$/i', $stored);
    }
}

if (!function_exists('xc_verify')) {
    /**
     * Verifica una contraseña en claro contra el hash almacenado,
     * sea moderno o legacy (MD5).
     *
     * @return bool true si coincide
     */
    function xc_verify(string $plain, string $stored): bool
    {
        if ($stored === '') {
            return false;
        }

        // Formato moderno: $2y$..., $argon2id$...
        if (password_get_info($stored)['algo'] !== null && password_get_info($stored)['algo'] !== 0) {
            return password_verify($plain, $stored);
        }

        // Formato legacy: MD5. Comparación en tiempo constante.
        if (xc_is_legacy_hash($stored)) {
            return hash_equals(strtolower($stored), md5($plain));
        }

        return false;
    }
}

if (!function_exists('xc_needs_rehash')) {
    /**
     * ¿Hay que re-hashear? (MD5 antiguo, o parámetros de coste desactualizados)
     */
    function xc_needs_rehash(string $stored): bool
    {
        if (xc_is_legacy_hash($stored)) {
            return true;
        }

        $info = password_get_info($stored);

        return $info['algo'] === null
            || $info['algo'] === 0
            || password_needs_rehash($stored, XC_PASSWORD_ALGO, XC_PASSWORD_OPTIONS);
    }
}
