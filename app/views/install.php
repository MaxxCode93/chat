<?php
// Vista interna, sólo incluida desde el controlador del instalador.
if (!defined('XC_ROOT')) {
    http_response_code(403);
    exit;
}
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$ready = !in_array(false, $requirements, true) && $csrf !== '';
$email = isset($_POST['admin_email']) && is_string($_POST['admin_email']) ? $_POST['admin_email'] : '';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalación — CyberOne</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f4f6fb;color:#1c2436;font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}
        main{max-width:720px;margin:3rem auto;padding:0 1rem}.card{background:#fff;border:1px solid #dfe4ee;border-radius:14px;padding:clamp(1.25rem,4vw,2.25rem);box-shadow:0 4px 20px #182a4812}
        .brand{color:#2563eb;font-weight:750;letter-spacing:.04em;font-size:.85rem}h1{font-size:1.8rem;margin:.35rem 0}h2{font-size:1.15rem;margin:1.75rem 0 .75rem}p{margin:.6rem 0}
        .muted{color:#536078}.notice{background:#eef4ff;border-left:4px solid #2563eb;padding:.85rem 1rem;border-radius:6px;margin:1.25rem 0}
        .error{background:#fff0f0;border-left:4px solid #c52b35;color:#8b1720}.success{background:#e9f8f0;border-left:4px solid #168552;color:#155a36}
        ul{padding-left:1.3rem}.checks{list-style:none;padding:0;display:grid;gap:.35rem}.checks li::before{content:'✓';color:#168552;font-weight:bold;margin-right:.6rem}.checks li.fail::before{content:'✕';color:#c52b35}
        label{display:block;font-weight:600;margin-top:1rem}input{display:block;width:100%;margin-top:.35rem;border:1px solid #aeb9cb;border-radius:8px;padding:.7rem;font:inherit;color:inherit}input:focus{outline:3px solid #a9c7ff;border-color:#2563eb}
        .grid{display:grid;grid-template-columns:1fr 1fr;gap:0 1rem}.full{grid-column:1/-1}button,.button{display:inline-block;margin-top:1.5rem;background:#2563eb;color:white;border:0;border-radius:8px;padding:.8rem 1.3rem;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}button:disabled{opacity:.55;cursor:not-allowed}
        code{background:#edf0f6;padding:.1rem .3rem;border-radius:4px}a{color:#1d4ed8}dl{display:grid;grid-template-columns:7rem 1fr;gap:.25rem;margin:.5rem 0}dd{margin:0;overflow-wrap:anywhere}dt{color:#536078}@media(max-width:520px){.grid{grid-template-columns:1fr}.full{grid-column:auto}main{margin:1.5rem auto}}
    </style>
</head>
<body>
<main><div class="card">
    <div class="brand">CYBERONE</div>
    <?php if ($success): ?>
        <h1>Instalación completada</h1>
        <div class="notice success" role="status">Se crearon y verificaron las tablas y la cuenta de administrador. El instalador ha quedado bloqueado.</div>
        <p>Entra al chat con el usuario <strong>admin</strong> y la contraseña que acabas de elegir.</p>
        <a class="button" href="<?= $h(xc_url()) ?>">Ir al chat</a>
    <?php else: ?>
        <h1>Instalar CyberOne</h1>
        <p class="muted">Configura el primer administrador y la base de datos del chat.</p>
        <div class="notice"><strong>Instalación nueva:</strong> utiliza una base de datos ya creada y vacía. El instalador no elimina tablas ni datos existentes.</div>
        <?php if ($errors !== []): ?>
            <div class="notice error" role="alert"><strong>No se pudo instalar:</strong><ul>
                <?php foreach ($errors as $error): ?><li><?= $h($error) ?></li><?php endforeach; ?>
            </ul></div>
        <?php endif; ?>
        <h2>Requisitos</h2>
        <ul class="checks">
            <?php foreach ($requirements as $label => $ok): ?>
                <li class="<?= $ok ? '' : 'fail' ?>"><?= $h($label) ?> — <?= $ok ? 'correcto' : 'pendiente' ?></li>
            <?php endforeach; ?>
        </ul>
        <form method="post" action="">
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
            <h2>Base de datos</h2>
            <?php if ($configured): ?>
                <p>Se utilizará la configuración existente en <code>app/config/config.local.php</code> o en las variables de entorno. No se modificará.</p>
                <dl><dt>Host</dt><dd><?= $h($details['host']) ?></dd><dt>Usuario</dt><dd><?= $h($details['user']) ?></dd><dt>Base</dt><dd><?= $h($details['name']) ?></dd></dl>
                <p class="muted">Para cambiar estos datos, edita la configuración del servidor y recarga esta página.</p>
            <?php else: ?>
                <p class="muted">La base debe existir antes de continuar. Estos datos se guardarán en <code>app/config/config.local.php</code>.</p>
                <div class="grid">
                    <label>Host<input name="sql_host" value="<?= $h($details['host']) ?>" required autocomplete="off"></label>
                    <label>Usuario MySQL<input name="sql_user" value="<?= $h($details['user']) ?>" required autocomplete="off"></label>
                    <label>Contraseña MySQL<input type="password" name="sql_pass" autocomplete="new-password"><small class="muted">Puede estar vacía si tu servidor está configurado así.</small></label>
                    <label>Base de datos<input name="sql_name" value="<?= $h($details['name']) ?>" required autocomplete="off"></label>
                </div>
            <?php endif; ?>
            <h2>Administrador</h2>
            <p>El usuario inicial será <strong>admin</strong>.</p>
            <div class="grid">
                <label>Correo<input type="email" name="admin_email" value="<?= $h($email) ?>" maxlength="190" required autocomplete="email"></label>
                <label>Contraseña<input type="password" name="admin_password" minlength="6" maxlength="72" required autocomplete="new-password"><small class="muted">Entre 6 y 72 bytes.</small></label>
            </div>
            <button type="submit"<?= $ready ? '' : ' disabled' ?>>Crear el sitio</button>
        </form>
    <?php endif; ?>
</div></main>
</body>
</html>
