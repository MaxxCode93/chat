<?php
// +------------------------------------------------------------------------+
// | Diagnóstico de conexión — CyberOne
// |
// | Sube este archivo a la raíz del proyecto (junto a index.php), ábrelo en el
// | navegador y BÓRRALO cuando termines.
// |
// | Dice exactamente por qué el gateway devuelve 503, que casi siempre es una
// | de dos cosas: MySQL no responde con esas credenciales, o `gateway` no está
// | llegando al controlador.
// +------------------------------------------------------------------------+

header('Content-Type: text/html; charset=utf-8');

$raiz = __DIR__;
$lineas = [];

function linea(string $etiqueta, string $valor, bool $ok = null): void
{
    $GLOBALS['lineas'][] = [$etiqueta, $valor, $ok];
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
        linea('Conexión MySQL', 'OK', true);

        $charset = $link->get_charset();
        linea('Charset', is_object($charset) ? (string) $charset->charset : '(no disponible)');

        // ¿Están las tablas? Sin esquema, el gateway no puede arrancar.
        $tablas = ['users', 'cmds', 'config', 'system', 'messages'];
        foreach ($tablas as $t) {
            $q = @$link->query("SHOW TABLES LIKE '" . $link->real_escape_string($t) . "'");
            $hay = $q && $q->num_rows > 0;
            linea("Tabla $t", $hay ? 'existe' : 'NO EXISTE', $hay);
        }

        // ¿Se puede escribir en la base? El gateway insertará en cmds.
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
            . htmlspecialchars(implode('', $ultimas), ENT_QUOTES, 'UTF-8') . '</pre>');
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
    <?php foreach ($lineas as [$etiqueta, $valor, $ok]): ?>
      <tr>
        <td><?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?></td>
        <td class="<?= $ok === true ? 'ok' : ($ok === false ? 'mal' : '') ?>">
          <?= $valor /* ya escapado o HTML propio */ ?>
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
        no existe. Créala e importa <code>install/schema.sql</code>.
      <?php elseif ($errno === 2002): ?>
        MySQL no está escuchando en <code><?= htmlspecialchars((string) $host, ENT_QUOTES, 'UTF-8') ?></code>.
        Arranca MySQL desde el panel de XAMPP.
      <?php else: ?>
        Revisa usuario, contraseña, host y que el servicio MySQL esté arrancado.
      <?php endif; ?>
    </div>
  <?php elseif ($errno === 0 && extension_loaded('mysqli') && $error === ''): ?>
    <div class="aviso">
      La base de datos responde. Si aun así <code>/gateway</code> da 503, el
      problema está en el enrutado: mira que <code>.htaccess</code> exista,
      que <code>AllowOverride All</code> esté puesto en Apache y que
      <code>mod_rewrite</code> esté activo.
    </div>
  <?php endif; ?>

  <div class="borrar">
    <strong>Borra este archivo cuando termines:</strong> expone datos de
    configuración de tu servidor. No lo dejes en producción.
  </div>

</div>
</body>
</html>
