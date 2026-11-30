<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | helpers.php — funciones compartidas.
// +------------------------------------------------------------------------+

if (!function_exists('xc_view')) {
    /**
     * Carga una vista. Las vistas son PHP normal y tienen acceso a
     * xc_url(), xc_asset(), xc_public() y a las variables pasadas.
     *
     * @param array<string,mixed> $data
     */
    function xc_view(string $view, array $data = []): void
    {
        $file = XC_ROOT . '/app/views/' . ltrim($view, '/') . '.php';

        if (!is_file($file)) {
            error_log('[CyberOne] Vista no encontrada: ' . $view);
            http_response_code(500);
            echo '<h1>Error interno</h1>';

            return;
        }

        extract($data, EXTR_SKIP);
        require $file;
    }
}

if (!function_exists('crear_newpass')) {
    /**
     * Genera una contraseña aleatoria (6 caracteres por defecto).
     * Usa random_int en lugar de str_shuffle: criptográficamente seguro.
     */
    function crear_newpass(int $length = 6): string
    {
        $alphabet = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $max = strlen($alphabet) - 1;
        $out = '';

        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }

        return $out;
    }
}

if (!function_exists('xc_flag')) {
    /**
     * Comprueba un archivo de estado del sitio (instalado, online…).
     */
    function xc_flag(string $name): bool
    {
        return is_file(XC_ROOT . '/storage/' . $name);
    }
}
