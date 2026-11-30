<?php
// +------------------------------------------------------------------------+
// | Diagnóstico de conexión — CyberOne
// |
// | Sube este archivo a la raíz del proyecto (junto a index.php), ábrelo en el
// | navegador y BÓRRALO cuando termines.
// |
// | Comprueba conexión, tablas y enrutado. No puede identificar por sí sola
// | todas las causas posibles de un HTTP 503: consulta también los logs.
// +------------------------------------------------------------------------+

header('Content-Type: text/html; charset=utf-8');

$raiz = __DIR__;
$lineas = [];

function linea(string $etiqueta, string $valor, ?bool $ok = null, bool $html = false): void
{
    $GLOBALS['lineas'][] = [$etiqueta, $valor, $ok, $html];
}

// --- Entorno --------------------------------------------------------------
linea('PHP', PHP_VERSION);
linea('SAPI', PHP_SAPI);
linea('Raíz', __DIR__);

// --- Credenciales ---------------------------------------------------------
$config = $raiz . '/app/config/config.local.php';

if (is_file($config)) {
    require $config;
    linea('config.local.php', 'encontrado');
} else {
    linea('config.local.php', 'NO EXISTE (se usarán variables de entorno o los valores por defecto)');
}

$host = $server   ?? (getenv('XC_DB_HOST') ?: 'localhost');
$user = $username ?? (getenv('XC_DB_USER') ?: 'root');
$pass = $password ?? (string) (getenv('XC_DB_PASS') ?: '');
$name = $database ?? (getenv('XC_DB_NAME') ?: 'chat');

linea('Host', (string) $host);
linea('Usuario', (string) $user);
linea('Contraseña', $pass === '' ? '(vacía)' : '(' . strlen((string) $pass) . ' caracteres)');
linea('Base de datos', (string) $name);

// --- Conexión -------------------------------------------------------------
$errno = 0;
$error = '';
$conexionOk = false;
$tablasFaltan = [];
$tablasSinComprobar = [];

if (!extension_loaded('mysqli')) {
    linea('Extensión mysqli', 'NO CARGADA — hay que habilitarla en php.ini', false);
} else {
    linea('Extensión mysqli', 'cargada', true);

    mysqli_report(MYSQLI_REPORT_OFF);
    $link = @mysqli_connect($host, $user, $pass, $name);

    if (!$link instanceof mysqli) {
        $errno = mysqli_connect_errno();
        $error = mysqli_connect_error();
        linea('Conexión MySQL', "FALLA ($errno): $error", false);
    } else {
        $conexionOk = true;
        linea('Conexión MySQL', 'OK', true);

        // Usar el mismo charset de conexión que la aplicación. El charset por
        // defecto de la base puede ser distinto del de cada tabla.
        $charsetOk = $link->set_charset('utf8mb4');
        $charset = $link->get_charset();
        linea('Charset de conexión', is_object($charset) ? (string) $charset->charset : '(no disponible)', $charsetOk);

        // ¿Están las tablas? Una consulta fallida no significa que no existan.
        $tablas = ['users', 'cmds', 'config', 'system', 'messages'];
        foreach ($tablas as $t) {
            $q = @$link->query("SHOW TABLES LIKE '" . $link->real_escape_string($t) . "'");
            if (!$q) {
                $tablasSinComprobar[] = $t;
                linea("Tabla $t", 'NO SE PUDO COMPROBAR: ' . $link->error, false);
                continue;
            }
            $hay = $q->num_rows > 0;
            if (!$hay) {
                $tablasFaltan[] = $t;
            }
            linea("Tabla $t", $hay ? 'existe' : 'NO EXISTE', $hay);
            $q->free();
        }

        // Consulta de lectura: no modifica ni prueba la escritura de la base.
        $q = @$link->query('SELECT COUNT(*) FROM users');
        if ($q) {
            $fila = $q->fetch_row();
            linea('Usuarios', (string) (int) ($fila[0] ?? 0), true);
        } else {
            linea('Consulta de prueba', 'FALLA: ' . $link->error, false);
        }

        $link->close();
    }
}

// --- Enrutado -------------------------------------------------------------
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
linea('URL base detectada', $base === '' ? '/' : $base);

foreach (['.htaccess' => $raiz . '/.htaccess', 'index.php' => $raiz . '/index.php'] as $n => $r) {
    linea($n, is_file($r) ? 'presente' : 'NO EXISTE', is_file($r));
}

if (is_file($raiz . '/.htaccess')) {
    $ht = (string) @file_get_contents($raiz . '/.htaccess');
    linea('mod_rewrite en .htaccess', str_contains($ht, 'RewriteEngine') ? 'sí' : 'NO — falta RewriteEngine', str_contains($ht, 'RewriteEngine'));
}

if (function_exists('apache_get_modules')) {
    $mods = apache_get_modules();
    linea('mod_rewrite cargado', in_array('mod_rewrite', $mods, true) ? 'sí' : 'NO',
        in_array('mod_rewrite', $mods, true));
} else {
    linea('mod_rewrite cargado', 'no se puede saber (no es Apache o no expone la lista)');
}

// Controlador del gateway
$gw = $raiz . '/app/controllers/ChatGateway.php';
linea('ChatGateway.php', is_file($gw) ? 'presente' : 'NO EXISTE', is_file($gw));

// --- Escritura en storage -------------------------------------------------
$marcador = is_file($raiz . '/storage/INSTALL_YES');
linea('Marcador INSTALL_YES', $marcador ? 'presente (instalador bloqueado)' : 'ausente');
$logs = $raiz . '/storage/logs';
linea('storage/logs escribible', is_writable($logs) ? 'sí' : 'NO', is_writable($logs));

$logFile = $logs . '/php-error.log';
if (is_file($logFile)) {
    $tam = filesize($logFile);
    linea('php-error.log', $tam . ' bytes, modificado ' . date('d/m/Y H:i:s', (int) filemtime($logFile)));
    $cola = @file($logFile);
    if ($cola) {
        $ultimas = array_slice($cola, -8);
        linea('Últimas líneas del log', '<pre style="white-space:pre-wrap;font-size:12px;text-align:left">'
            . htmlspecialchars(implode('', $ultimas), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>', null, true);
    }
} else {
    linea('php-error.log', 'no existe todavía');
}

// --- Salida ---------------------------------------------------------------
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Diagnóstico — CyberOne</title>
<style>
  body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; margin: 0;
         padding: 32px 16px; background: #f4f6fb; color: #1c2436; }
  .caja { max-width: 860px; margin: 0 auto; background: #fff; border: 1px solid #dfe4ee;
          border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(16,24,40,.1); }
  h1 { font-size: 20px; margin: 0 0 4px; }
  p.sub { color: #5c6679; margin: 0 0 20px; font-size: 14px; }
  table { width: 100%; border-collapse: collapse; font-size: 14px; }
  td { padding: 8px 10px; border-bottom: 1px solid #eef1f7; vertical-align: top; }
  td:first-child { color: #5c6679; white-space: nowrap; width: 220px; }
  .ok { color: #00a97f; font-weight: 600; }
  .mal { color: #dc2626; font-weight: 600; }
  .aviso { margin-top: 24px; padding: 14px 16px; border-radius: 8px; font-size: 14px;
           background: rgba(37,99,235,.08); color: #1d4ed8; }
  .aviso.mal { background: rgba(220,38,38,.1); color: #dc2626; }
  code { background: #eef1f7; padding: 1px 5px; border-radius: 4px; font-size: 13px; }
  .borrar { margin-top: 20px; padding: 12px 16px; border-radius: 8px; font-size: 13px;
            background: rgba(220,38,38,.09); color: #dc2626; }
</style>
</head>
<body>
<div class="caja">

  <h1>Diagnóstico de conexión</h1>
  <p class="sub">CyberOne — por qué <code>/gateway</code> devuelve 503</p>

  <table>
    <?php foreach ($lineas as [$etiqueta, $valor, $ok, $html]): ?>
      <tr>
        <td><?= htmlspecialchars($etiqueta, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
        <td class="<?= $ok === true ? 'ok' : ($ok === false ? 'mal' : '') ?>">
          <?= $html ? $valor : htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>

  <?php if ($errno !== 0): ?>
    <div class="aviso mal">
      <strong>MySQL no acepta la conexión (error <?= (int) $errno ?>).</strong><br>
      <?php if ($errno === 1045): ?>
        Usuario o contraseña incorrectos. En XAMPP por defecto es
        usuario <code>root</code> con contraseña <strong>vacía</strong>; si tu
        <code>config.local.php</code> tiene otra cosa, corrígela.
      <?php elseif ($errno === 1049): ?>
        La base de datos <code><?= htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') ?></code>
        no existe. Créala vacía y ejecuta el asistente <code>/instalar</code>.
      <?php elseif ($errno === 2002): ?>
        MySQL no está escuchando en <code><?= htmlspecialchars((string) $host, ENT_QUOTES, 'UTF-8') ?></code>.
        Arranca el servicio MySQL desde el panel de tu servidor local.
      <?php else: ?>
        Revisa usuario, contraseña, host y que el servicio MySQL esté arrancado.
      <?php endif; ?>
    </div>
  <?php elseif ($conexionOk && $tablasFaltan !== []): ?>
    <div class="aviso mal">
      <strong>La conexión funciona, pero faltan tablas del chat:</strong>
      <?= htmlspecialchars(implode(', ', $tablasFaltan), ENT_QUOTES, 'UTF-8') ?>.
      Para una instalación nueva usa <code>/instalar</code> con una base vacía.
      <?php if ($marcador): ?>
        El instalador está bloqueado por <code>storage/INSTALL_YES</code>;
        elimínalo solo si es una instalación nueva y no hay datos que conservar.
      <?php endif; ?>
      La ausencia de tablas impide el funcionamiento normal, pero esta sonda
      no puede determinar por sí sola el origen de un HTTP 503.
    </div>
  <?php elseif ($conexionOk && $tablasSinComprobar !== []): ?>
    <div class="aviso mal">La conexión funciona, pero no se pudieron comprobar todas las tablas. Revisa los errores y permisos de MySQL.</div>
  <?php elseif ($conexionOk): ?>
    <div class="aviso">
      La base responde y existen las tablas principales. Esta sonda no puede
      determinar por sí sola el origen de un HTTP 503: revisa los registros de
      PHP y Apache y, si procede, el enrutado y <code>mod_rewrite</code>.
    </div>
  <?php endif; ?>

  <div class="borrar">
    <strong>Borra este archivo cuando termines:</strong> expone datos de
    configuración de tu servidor. No lo dejes en producción.
  </div>

</div>
</body>
</html>
