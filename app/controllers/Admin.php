<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Panel de administración (Fase 6).
// |
// | Antes esta ruta apuntaba a un directorio `xc_<token>_admin/` que no
// | existe en el repositorio: /panel respondía 503. Aquí se construye dentro
// | de la app, sin depender de un directorio opaco, y con permisos reales
// | comprobados en el servidor (no sólo ocultando botones).
// |
// | Reglas:
// |   - Sólo entra quien tenga user_priv con el bit de administración (255).
// |   - Toda acción que escribe es POST, con token CSRF.
// |   - Los rangos 1-16, el bitmask de privilegios y las estrellas se respetan
// |     tal y como los entiende el chat: esto no inventa un sistema paralelo.
// +------------------------------------------------------------------------+

require_once __DIR__ . '/../bootstrap.php';

// Privilegios del chat (bitmask de user_priv), los mismos de siempre.
const XC_PRIV_VER_IP   = 1;
const XC_PRIV_KICK     = 2;
const XC_PRIV_BAN      = 4;
const XC_PRIV_VER_MSGS = 8;
const XC_PRIV_SILENCIAR = 16;
const XC_PRIV_INMUNE   = 128;
const XC_PRIV_ADMIN    = 255;

// Rangos: 1 (novato) … 16 (webmaster). 11+ es staff.
const XC_GRUPO_STAFF = 11;
const XC_GRUPO_MAX   = 16;

/**
 * ¿El usuario de la sesión puede entrar al panel?
 */
function admin_puede_entrar(): bool
{
    $priv = (int) ($_SESSION['user_data']['user_priv'] ?? 0);

    return ($priv & XC_PRIV_ADMIN) === XC_PRIV_ADMIN;
}

/**
 * Cabecera común. El panel usa el mismo theme.css que el chat.
 */
function admin_layout(string $titulo, string $contenido): void
{
    $nick = htmlspecialchars((string) ($_SESSION['user_data']['user_nick'] ?? ''), ENT_QUOTES, 'UTF-8');
    $base = htmlspecialchars(XC_BASE, ENT_QUOTES, 'UTF-8');
    $csrf = htmlspecialchars(xc_csrf_token(), ENT_QUOTES, 'UTF-8');
    $temaCss = htmlspecialchars(xc_asset('css/v5/theme.css'), ENT_QUOTES, 'UTF-8');
    $temaJs = htmlspecialchars(xc_asset('js/theme.js'), ENT_QUOTES, 'UTF-8');
    $seccion = (string) ($_GET['ruta'] ?? '');
    $seccion = in_array($seccion, ['usuarios', 'sistema'], true) ? $seccion : '';
    $navResumen = $seccion === '' ? ' class="on" aria-current="page"' : '';
    $navUsuarios = $seccion === 'usuarios' ? ' class="on" aria-current="page"' : '';
    $navSistema = $seccion === 'sistema' ? ' class="on" aria-current="page"' : '';

    echo <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$titulo} — CyberOne</title>
<script>
(function () {
  try {
    var t = localStorage.getItem('xc-theme');
    if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-theme', t);
  } catch (e) { /* Si no hay almacenamiento, se usa el tema del sistema. */ }
})();
</script>
<link rel="shortcut icon" type="image/png" href="{$base}/assets/img/favicon.png">
<link rel="stylesheet" href="{$base}/assets/plugins/icofont/icofont.min.css">
<link rel="stylesheet" href="{$base}/assets/css/bootstrap.min.css">
<link rel="stylesheet" href="{$base}/assets/fonts/open_sans/open-sans.css">
<link rel="stylesheet" href="{$temaCss}">
<script defer src="{$temaJs}"></script>
<style>
  body { padding-bottom: 40px; }
  .adm-wrap { max-width: 1120px; margin: 0 auto; padding: 24px 16px; }
  .adm-top { display:flex; align-items:center; gap:16px; flex-wrap:wrap;
             border-bottom:1px solid var(--x-border); padding-bottom:16px; margin-bottom:24px; }
  .adm-top h1 { font-size:20px; margin:0; flex:1; }
  .adm-nav { display:flex; gap:4px; flex-wrap:wrap; margin-bottom:24px; }
  .adm-nav a { padding:8px 14px; border-radius:var(--x-radius-sm); color:var(--x-text-soft);
               font-weight:500; font-size:14px; }
  .adm-nav a:hover { background:var(--x-surface-2); color:var(--x-brand); }
  .adm-nav a.on { background:var(--x-action); color:#fff; }
  .adm-wrap .x-card { overflow-x:auto; }
  .adm-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr));
               gap:16px; margin-bottom:24px; }
  .adm-stat .n { font-size:28px; font-weight:700; line-height:1.1; }
  .adm-stat .l { color:var(--x-text-muted); font-size:13px; text-transform:uppercase;
                 letter-spacing:.06em; }
  .adm-tabla { width:100%; border-collapse:collapse; font-size:14px; }
  .adm-tabla th { text-align:left; color:var(--x-text-muted); font-size:12px;
                  text-transform:uppercase; letter-spacing:.06em; padding:10px 12px;
                  border-bottom:2px solid var(--x-border); white-space:nowrap; }
  .adm-tabla td { padding:10px 12px; border-bottom:1px solid var(--x-border);
                  vertical-align:middle; }
  .adm-tabla tr:hover td { background:var(--x-surface-2); }
  .adm-acciones { display:flex; gap:6px; flex-wrap:wrap; }
  .adm-acciones .btn { padding:4px 10px; font-size:13px; }
  .adm-aviso { padding:12px 16px; border-radius:var(--x-radius-sm); margin-bottom:20px;
               font-size:14px; }
  .adm-aviso.ok { background:rgba(0,169,127,.12); color:var(--x-success); }
  .adm-aviso.err { background:rgba(220,38,38,.12); color:var(--x-danger); }
</style>
</head>
<body>

<div class="adm-wrap">

  <div class="adm-top">
    <h1><i class="icofont-dashboard-web"></i> Panel de administración</h1>
    <span class="x-muted">{$nick}</span>
    <button type="button" id="xc-theme-toggle" class="btn btn-default btn-sm xc-theme-toggle" title="Cambiar tema" aria-label="Cambiar tema"><i class="icofont-ui-theme" aria-hidden="true"></i> Tema</button>
    <a class="btn btn-default btn-sm" href="{$base}/">Volver al chat</a>
  </div>

  <nav class="adm-nav" aria-label="Secciones del panel">
    <a href="{$base}/panel"{$navResumen}>Resumen</a>
    <a href="{$base}/panel/usuarios"{$navUsuarios}>Usuarios</a>
    <a href="{$base}/panel/sistema"{$navSistema}>Sistema</a>
  </nav>

  <form id="adm-csrf-holder" style="display:none">
    <input type="hidden" name="csrf" value="{$csrf}">
  </form>

{$contenido}

</div>
</body>
</html>
HTML;
}

/**
 * Ejecuta una acción POST y redirige (patrón POST/Redirect/GET para que
 * recargar no repita la acción).
 */
function admin_accion(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }

    // CSRF también aquí: el panel mueve rangos y privilegios.
    if (!xc_csrf_check($_POST['csrf'] ?? null)) {
        error_log('[CyberOne] panel: CSRF rechazado en ' . ($_POST['accion'] ?? '?'));
        header('Location: ' . xc_url('panel'));
        exit;
    }

    $db = $GLOBALS['db'];
    $accion = (string) ($_POST['accion'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $mensaje = '';

    switch ($accion) {
        case 'rango':
            // Rangos 1-16. Se recorta en lugar de rechazar: un valor fuera de
            // rango dejaría al usuario sin rango asignable.
            $grupo = max(1, min(XC_GRUPO_MAX, (int) ($_POST['grupo'] ?? 1)));
            $stmt = $db->prepare('UPDATE users SET user_group=? WHERE id=?');
            if ($stmt) {
                $stmt->bind_param('ii', $grupo, $id);
                $stmt->execute();
                $stmt->close();
                $mensaje = 'rango';
            }
            break;

        case 'privilegios':
            // Bitmask, igual que lo lee el chat (1 ver IP, 2 kick, 4 ban,
            // 8 ver mensajes, 16 silenciar, 128 inmune, 255 admin).
            $priv = (int) ($_POST['priv'] ?? 0);
            $vistos = 0;
            foreach ([1, 2, 4, 8, 16, 128] as $bit) {
                if ($priv & $bit) {
                    $vistos |= $bit;
                }
            }
            // 255 no se compone por bits: es el valor completo de admin.
            $priv = ((int) ($_POST['admin_total'] ?? 0) === 1) ? XC_PRIV_ADMIN : $vistos;

            $stmt = $db->prepare('UPDATE users SET user_priv=? WHERE id=?');
            if ($stmt) {
                $stmt->bind_param('ii', $priv, $id);
                $stmt->execute();
                $stmt->close();
                $mensaje = 'privilegios';
            }
            break;

        case 'estrellas':
            // user_start: 1..N, cuántas estrellas tiene el usuario.
            $estrellas = max(1, min(10, (int) ($_POST['start'] ?? 1)));
            $stmt = $db->prepare('UPDATE users SET user_start=? WHERE id=?');
            if ($stmt) {
                $stmt->bind_param('ii', $estrellas, $id);
                $stmt->execute();
                $stmt->close();
                $mensaje = 'estrellas';
            }
            break;

        case 'mudo':
            $mudo = ((int) ($_POST['mudo'] ?? 0)) === 1 ? 1 : 0;
            $stmt = $db->prepare('UPDATE users SET mudo=? WHERE id=?');
            if ($stmt) {
                $stmt->bind_param('ii', $mudo, $id);
                $stmt->execute();
                $stmt->close();
                $mensaje = 'mudo';
            }
            break;

        case 'sistema':
            // Variables de `system` (item/content): nombre del sitio, bot, etc.
            $item = (string) ($_POST['item'] ?? '');
            $valor = (string) ($_POST['valor'] ?? '');

            // Lista blanca: `system` guarda ajustes que el chat lee en cada
            // arranque. Sin esto, el panel sería una puerta para escribir
            // cualquier clave interna.
            $permitidas = ['site_name', 'bot', 'info', 'mudo', 'registro', 'online'];
            if (in_array($item, $permitidas, true)) {
                $stmt = $db->prepare(
                    'INSERT INTO system (item, content) VALUES (?, ?) '
                    . 'ON DUPLICATE KEY UPDATE content = VALUES(content)'
                );
                if ($stmt) {
                    $stmt->bind_param('ss', $item, $valor);
                    $stmt->execute();
                    $stmt->close();
                    $mensaje = 'sistema';
                }
            }
            break;
    }

    header('Location: ' . xc_url('panel') . ($mensaje !== '' ? '?ok=' . $mensaje : '?err=1'));
    exit;
}

function admin_index(): void
{
    require_once XC_ROOT . '/app/lib/Security.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Sin sesión de chat: al login.
    if (empty($_SESSION['user_data']['id'])) {
        header('Location: ' . xc_url());
        exit;
    }

    // Con sesión pero sin privilegios: 403 real, no una redirección silenciosa
    // (así queda claro en el log que alguien lo intentó).
    if (!admin_puede_entrar()) {
        http_response_code(403);
        admin_layout('Sin permiso', '<div class="adm-aviso err">'
            . 'Esta cuenta no tiene permisos de administración.</div>');

        return;
    }

    // La petición del panel es independiente del gateway: hay que abrir su
    // propia conexión después de validar la sesión y los privilegios.
    global $db, $conn;
    require_once XC_ROOT . '/app/config/config.php';

    admin_accion();

    $db = $GLOBALS['db'];
    $ruta = trim((string) ($_GET['ruta'] ?? ''), '/');

    // Aviso de la acción anterior (POST/Redirect/GET).
    $aviso = '';
    if (isset($_GET['ok'])) {
        $aviso = '<div class="adm-aviso ok">Cambio guardado.</div>';
    } elseif (isset($_GET['err'])) {
        $aviso = '<div class="adm-aviso err">No se pudo guardar el cambio.</div>';
    }

    if ($ruta === 'usuarios') {
        admin_usuarios($db, $aviso);

        return;
    }

    if ($ruta === 'sistema') {
        admin_sistema($db, $aviso);

        return;
    }

    admin_resumen($db, $aviso);
}

/**
 * Cuenta filas sin traerlas: SELECT COUNT(*) en lugar de num_rows sobre toda
 * la tabla, que en `messages` puede ser enorme.
 */
function admin_contar($db, string $sql): int
{
    $q = $db->query($sql);
    if (!$q) {
        return 0;
    }
    $row = $q->fetch_row();

    return (int) ($row[0] ?? 0);
}

function admin_resumen($db, string $aviso): void
{
    $usuarios  = admin_contar($db, 'SELECT COUNT(*) FROM users');
    $online    = admin_contar($db, "SELECT COUNT(*) FROM users WHERE user_online='1'");
    $mensajes  = admin_contar($db, 'SELECT COUNT(*) FROM messages');
    $baneados  = admin_contar($db, 'SELECT COUNT(*) FROM ip_ban');
    $staff     = admin_contar($db, 'SELECT COUNT(*) FROM users WHERE user_group>=' . XC_GRUPO_STAFF);

    $html = $aviso . <<<HTML
<div class="adm-stats">
  <div class="x-card adm-stat"><div class="n">{$usuarios}</div><div class="l">Usuarios</div></div>
  <div class="x-card adm-stat"><div class="n">{$online}</div><div class="l">En línea</div></div>
  <div class="x-card adm-stat"><div class="n">{$mensajes}</div><div class="l">Mensajes</div></div>
  <div class="x-card adm-stat"><div class="n">{$staff}</div><div class="l">Staff</div></div>
  <div class="x-card adm-stat"><div class="n">{$baneados}</div><div class="l">Baneados</div></div>
</div>

<div class="x-card">
  <h2 style="font-size:16px;margin-top:0">Últimos registros</h2>
HTML;

    $q = $db->query(
        'SELECT id, user_nick, user_email, user_group, user_priv, user_register '
        . 'FROM users ORDER BY id DESC LIMIT 8'
    );

    $html .= '<table class="adm-tabla"><thead><tr>'
        . '<th>ID</th><th>Usuario</th><th>Correo</th><th>Rango</th><th>Privilegios</th><th>Registro</th>'
        . '</tr></thead><tbody>';

    if ($q) {
        while ($u = $q->fetch_array(MYSQLI_ASSOC)) {
            $nick = htmlspecialchars((string) $u['user_nick'], ENT_QUOTES, 'UTF-8');
            $mail = htmlspecialchars((string) $u['user_email'], ENT_QUOTES, 'UTF-8');
            $reg  = htmlspecialchars((string) $u['user_register'], ENT_QUOTES, 'UTF-8');
            $html .= '<tr><td>' . (int) $u['id'] . '</td><td>' . $nick . '</td><td>' . $mail
                . '</td><td>' . (int) $u['user_group'] . '</td><td>' . (int) $u['user_priv']
                . '</td><td>' . $reg . '</td></tr>';
        }
    }

    $html .= '</tbody></table></div>';

    admin_layout('Resumen', $html);
}

function admin_usuarios($db, string $aviso): void
{
    $buscar = trim((string) ($_GET['q'] ?? ''));

    // Búsqueda con sentencia preparada: el término lo escribe un admin, pero
    // es entrada de usuario igual.
    if ($buscar !== '') {
        $stmt = $db->prepare(
            'SELECT id, user_nick, user_email, user_group, user_priv, user_start, mudo, user_online '
            . 'FROM users WHERE user_nick LIKE ? OR user_email LIKE ? ORDER BY id DESC LIMIT 50'
        );
        $q = false;
        if ($stmt) {
            $like = '%' . $buscar . '%';
            $stmt->bind_param('ss', $like, $like);
            $stmt->execute();
            $q = $stmt->get_result();
        }
    } else {
        $q = $db->query(
            'SELECT id, user_nick, user_email, user_group, user_priv, user_start, mudo, user_online '
            . 'FROM users ORDER BY id DESC LIMIT 50'
        );
    }

    $csrf = htmlspecialchars(xc_csrf_token(), ENT_QUOTES, 'UTF-8');
    $qEsc = htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8');

    $html = $aviso . '<div class="x-card" style="margin-bottom:20px">'
        . '<form method="get" action="' . htmlspecialchars(XC_BASE, ENT_QUOTES, 'UTF-8') . '/panel/usuarios"'
        . ' style="display:flex;gap:8px;margin:0">'
        . '<input class="form-control" name="q" value="' . $qEsc . '" placeholder="Buscar por usuario o correo">'
        . '<button class="btn btn-primary">Buscar</button></form></div>';

    $html .= '<div class="x-card"><table class="adm-tabla"><thead><tr>'
        . '<th>ID</th><th>Usuario</th><th>Rango</th><th>Privilegios</th><th>Estrellas</th>'
        . '<th>Estado</th><th>Acciones</th></tr></thead><tbody>';

    if ($q) {
        while ($u = $q->fetch_array(MYSQLI_ASSOC)) {
            $id   = (int) $u['id'];
            $nick = htmlspecialchars((string) $u['user_nick'], ENT_QUOTES, 'UTF-8');
            $grupo = (int) $u['user_group'];
            $priv  = (int) $u['user_priv'];
            $star  = (int) $u['user_start'];
            $mudo  = (int) $u['mudo'];
            $on    = (int) $u['user_online'];

            // Rango: un select por usuario, con el actual marcado.
            $opciones = '';
            for ($g = 1; $g <= XC_GRUPO_MAX; $g++) {
                $sel = $g === $grupo ? ' selected' : '';
                $etiqueta = $g >= XC_GRUPO_STAFF ? "$g (staff)" : (string) $g;
                $opciones .= "<option value=\"$g\"$sel>$etiqueta</option>";
            }

            $etiquetaMudo = $mudo === 1 ? 'Quitar silencio' : 'Silenciar';

            $estado = $on === 1
                ? '<span class="user-online"></span>'
                : '<span class="x-muted">desconectado</span>';

            $html .= <<<HTML
<tr>
  <td>{$id}</td>
  <td><strong>{$nick}</strong></td>
  <td>
    <form method="post" style="margin:0">
      <input type="hidden" name="csrf" value="{$csrf}">
      <input type="hidden" name="accion" value="rango">
      <input type="hidden" name="id" value="{$id}">
      <select name="grupo" class="form-control" style="height:32px;padding:2px 8px;width:auto"
              onchange="this.form.submit()">{$opciones}</select>
    </form>
  </td>
  <td>
    <form method="post" style="margin:0;display:flex;gap:4px;align-items:center">
      <input type="hidden" name="csrf" value="{$csrf}">
      <input type="hidden" name="accion" value="privilegios">
      <input type="hidden" name="id" value="{$id}">
      <input type="hidden" name="admin_total" value="0">
      <input class="form-control" name="priv" value="{$priv}" type="number" min="0" max="255"
             style="height:32px;padding:2px 8px;width:76px">
      <button class="btn btn-default">OK</button>
    </form>
  </td>
  <td>
    <form method="post" style="margin:0;display:flex;gap:4px;align-items:center">
      <input type="hidden" name="csrf" value="{$csrf}">
      <input type="hidden" name="accion" value="estrellas">
      <input type="hidden" name="id" value="{$id}">
      <input class="form-control" name="start" value="{$star}" type="number" min="1" max="10"
             style="height:32px;padding:2px 8px;width:70px">
      <button class="btn btn-default">OK</button>
    </form>
  </td>
  <td>{$estado}</td>
  <td>
    <form method="post" style="margin:0">
      <input type="hidden" name="csrf" value="{$csrf}">
      <input type="hidden" name="accion" value="mudo">
      <input type="hidden" name="id" value="{$id}">
      <input type="hidden" name="mudo" value="{$mudo}">
      <button class="btn btn-default">{$etiquetaMudo}</button>
    </form>
  </td>
</tr>
HTML;
        }
    }

    $html .= '</tbody></table>';

    if (!$q) {
        $html .= '<div class="x-empty">No se encontraron usuarios.</div>';
    }

    $html .= '</div>';

    admin_layout('Usuarios', $html);
}

/**
 * Charset real de la conexión.
 *
 * get_charset() devuelve null si la conexión no está viva, y encadenar
 * ->charset sobre null es un Error fatal en PHP 8 (no un aviso). Aquí se
 * comprueba todo antes de tocar nada, y si no se puede saber se dice.
 */
function admin_charset(): string
{
    try {
        $link = Database::connection();

        if (is_object($link) && method_exists($link, 'get_charset')) {
            $cs = $link->get_charset();

            if (is_object($cs) && isset($cs->charset)) {
                return (string) $cs->charset;
            }
        }
    } catch (Throwable $e) {
        error_log('[CyberOne] panel: no se pudo leer el charset: ' . $e->getMessage());
    }

    return 'no disponible';
}

function admin_sistema($db, string $aviso): void
{
    $csrf = htmlspecialchars(xc_csrf_token(), ENT_QUOTES, 'UTF-8');

    $q = $db->query('SELECT item, content FROM system ORDER BY item ASC');

    $html = $aviso . '<div class="x-card"><table class="adm-tabla"><thead><tr>'
        . '<th>Clave</th><th>Valor</th><th>Acciones</th></tr></thead><tbody>';

    // Las mismas claves que acepta el servidor: si el formulario listara una y
    // el servidor rechazara otra, el panel mentiría.
    $permitidas = ['site_name', 'bot', 'info', 'mudo', 'registro', 'online'];
    $valores = [];

    if ($q) {
        while ($r = $q->fetch_array(MYSQLI_ASSOC)) {
            $item = (string) $r['item'];
            if (in_array($item, $permitidas, true)) {
                $valores[$item] = (string) $r['content'];
            }
        }
    }

    foreach ($permitidas as $item) {
        $valor = htmlspecialchars($valores[$item] ?? '', ENT_QUOTES, 'UTF-8');
        $itemEsc = htmlspecialchars($item, ENT_QUOTES, 'UTF-8');

        $html .= <<<HTML
<tr>
  <td><code>{$itemEsc}</code></td>
  <td>
    <form method="post" style="margin:0;display:flex;gap:6px">
      <input type="hidden" name="csrf" value="{$csrf}">
      <input type="hidden" name="accion" value="sistema">
      <input type="hidden" name="item" value="{$itemEsc}">
      <input class="form-control" name="valor" value="{$valor}" style="height:32px">
      <button class="btn btn-primary">Guardar</button>
    </form>
  </td>
  <td class="x-muted">—</td>
</tr>
HTML;
    }

    $html .= '</tbody></table></div>'
        . '<div class="x-card" style="margin-top:20px"><h2 style="font-size:16px;margin-top:0">'
        . 'Entorno</h2><table class="adm-tabla"><tbody>'
        . '<tr><th>PHP</th><td>' . htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') . '</td></tr>'
        . '<tr><th>Charset</th><td>' . htmlspecialchars(admin_charset(), ENT_QUOTES, 'UTF-8') . '</td></tr>'
        . '</tbody></table></div>';

    admin_layout('Sistema', $html);
}

/**
 * Punto de entrada.
 *
 * El router resuelve 'GET /panel/{any}' y pasa el resto de la ruta como
 * parámetro, así que no hace falta adivinarlo con REQUEST_URI (que además
 * incluye la subcarpeta y se rompe en instalaciones en /chat).
 */
function index(string $ruta = ''): void
{
    $_GET['ruta'] = trim($ruta, '/');

    admin_index();
}
