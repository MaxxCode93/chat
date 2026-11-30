<?php
// Compatibilidad con la URL antigua /install/ (también /Install/ en Windows).
// El asistente real sólo se ejecuta a través de /instalar y su guardia. La
// base se calcula desde el SCRIPT_NAME de este archivo, no desde la raíz de
// Apache, para funcionar también en /chat_new/ u otra subcarpeta.
$script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/install/index.php'));
$base = rtrim(dirname(dirname($script)), '/');
if ($base === '.' || $base === '/') {
    $base = '';
}
header('Cache-Control: no-store');
header('Location: ' . $base . '/instalar', true, ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 307 : 302);
exit;
