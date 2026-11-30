<?php
// Puerta única del asistente. Incluso /install/ pasa por esta comprobación.
require_once __DIR__ . '/../bootstrap.php';
require_once XC_ROOT . '/app/lib/Installer.php';

function index(): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    $installer = new Installer(XC_ROOT);

    if ($installer->isLocked()) {
        http_response_code(403);
        echo '<!doctype html><html lang="es"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Instalador bloqueado</title></head>'
            . '<body style="font-family:system-ui,sans-serif;max-width:42rem;margin:4rem auto;padding:0 1rem;line-height:1.6">'
            . '<h1>El instalador está bloqueado</h1>'
            . '<p>Existe <code>storage/INSTALL_YES</code>, que protege las instalaciones existentes.</p>'
            . '<p><strong>Solo para una instalación nueva con una base vacía:</strong> elimina ese archivo localmente y vuelve a abrir el instalador. '
            . 'No lo elimines si tienes datos que conservar.</p>'
            . '<p><a href="' . htmlspecialchars(xc_url(), ENT_QUOTES, 'UTF-8') . '">Ir al sitio</a></p>'
            . '</body></html>';
        return;
    }

    $requirements = $installer->requirements();
    $errors = [];
    $success = false;
    $configured = $installer->hasConfiguration();
    $details = ['host' => '', 'user' => '', 'name' => ''];

    if (session_status() === PHP_SESSION_NONE && !@session_start()) {
        $errors[] = 'No se pudo iniciar la sesión de instalación. Revisa la configuración de sesiones de PHP.';
    }
    $csrf = session_status() === PHP_SESSION_ACTIVE ? xc_csrf_token() : '';

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $errors === []) {
        $received = $_POST['csrf'] ?? null;
        if (!is_string($received) || !xc_csrf_check($received)) {
            http_response_code(403);
            $errors[] = 'La sesión del formulario ha caducado. Recarga la página e inténtalo de nuevo.';
        } else {
            $result = $installer->install($_POST);
            $success = $result['ok'];
            $errors = $result['errors'];
        }
    }

    if (!$success) {
        if ($configured) {
            try {
                $credentials = $installer->configuredCredentials();
                // La contraseña no se envía nunca al navegador.
                $details = ['host' => $credentials['host'], 'user' => $credentials['user'], 'name' => $credentials['name']];
                unset($credentials);
            } catch (Throwable $e) {
                error_log('[CyberOne] Configuración del instalador: ' . $e->getMessage());
                $errors[] = 'No se pudo leer la configuración local. Revisa app/config/config.local.php.';
            }
        } else {
            foreach (['host', 'user', 'name'] as $key) {
                $posted = $_POST['sql_' . $key] ?? null;
                $details[$key] = is_string($posted) ? $posted : ($key === 'host' ? 'localhost' : ($key === 'user' ? 'root' : ''));
            }
        }
    }

    require XC_ROOT . '/app/views/install.php';
}
