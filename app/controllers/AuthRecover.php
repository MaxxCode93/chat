<?php
require_once __DIR__ . '/../bootstrap.php';

/** El enlace de correo abre un formulario; sólo un POST con CSRF cambia la clave. */
function id(string $token): void
{
    require_once XC_ROOT . '/app/config/config.php';
    require_once XC_ROOT . '/app/lib/AccountLinks.php';

    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header('X-Robots-Tag: noindex, nofollow');
    $state = 'invalid';
    $error = '';
    $record = xc_recovery_record($token);
    $user = null;
    if ($record !== null) {
        $stmt = $db->prepare('SELECT id, estatus FROM users WHERE BINARY code=? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $record);
            $result = $stmt->execute() ? $stmt->get_result() : false;
            $user = $result ? $result->fetch_array(MYSQLI_ASSOC) : null;
            $stmt->close();
        }
        $cfgResult = $db->query('SELECT reg_mail FROM config');
        $cfg = ($cfgResult ? $cfgResult->fetch_array(MYSQLI_ASSOC) : null) ?: [];
        if ($user && !((int) ($cfg['reg_mail'] ?? 0) === 1 && (int) $user['estatus'] === 0)) {
            $state = 'form';
        }
    }

    if ($state === 'form' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $csrf = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : null;
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $repeat = is_string($_POST['password_repeat'] ?? null) ? $_POST['password_repeat'] : '';
        if (!xc_csrf_check($csrf)) {
            http_response_code(403);
            $error = 'La sesión del formulario ha caducado. Recarga la página e inténtalo de nuevo.';
        } elseif (strlen($password) < 6 || strlen($password) > 72 || strpos($password, "\0") !== false) {
            http_response_code(400);
            $error = 'La contraseña debe tener entre 6 y 72 bytes.';
        } elseif ($password !== $repeat) {
            http_response_code(400);
            $error = 'Las contraseñas no coinciden.';
        } else {
            $hash = xc_hash($password);
            $userId = (int) $user['id'];
            // El token se consume en la misma operación: dos POST concurrentes
            // no pueden utilizarlo dos veces ni sobrescribir una clave nueva.
            $stmt = $db->prepare("UPDATE users SET user_passw=?, code='', estatus=1 WHERE id=? AND BINARY code=? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('sis', $hash, $userId, $record);
                $saved = $stmt->execute() && $stmt->affected_rows === 1;
                $stmt->close();
            } else {
                $saved = false;
            }
            if ($saved) {
                if ((int) ($_SESSION['user_data']['id'] ?? 0) === $userId) {
                    $_SESSION['user_data']['user_passw'] = $hash;
                }
                $state = 'success';
            } else {
                $state = 'invalid';
            }
        }
    }

    require XC_ROOT . '/app/views/auth_recover.php';
}
