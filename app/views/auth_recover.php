<?php
$home = htmlspecialchars(xc_url(), ENT_QUOTES, 'UTF-8');
$csrf = $state === 'form' ? htmlspecialchars(xc_csrf_token(), ENT_QUOTES, 'UTF-8') : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title>Recuperar contraseña · CyberOne</title>
    <style>
        :root { color-scheme: light dark; font-family: system-ui, sans-serif; }
        body { margin: 0; background: #f2f6fc; color: #172339; }
        main { max-width: 440px; margin: 8vh auto; padding: 28px; background: #fff; border: 1px solid #d4dfec; border-radius: 18px; box-shadow: 0 18px 50px #29456718; }
        h1 { font-size: 1.55rem; margin: 0 0 12px; }
        p { line-height: 1.55; }
        label { display: block; font-weight: 600; margin: 18px 0 6px; }
        input { box-sizing: border-box; width: 100%; padding: 12px; border: 1px solid #aebfd2; border-radius: 8px; font: inherit; background: #f8fbff; color: #172339; }
        button { width: 100%; padding: 13px; margin-top: 22px; border: 0; border-radius: 8px; background: #80cffa; color: #0a2842; font: inherit; font-weight: 700; cursor: pointer; }
        a { color: #135ab3; }
        .error { padding: 12px; background: #fff0f0; color: #9d1d1d; border-radius: 8px; }
        @media (max-width: 520px) { main { margin: 18px 14px; padding: 22px; } }
        @media (prefers-color-scheme: dark) { body { background: #080f1d; color: #f2f6ff; } main { background: #101b2c; border-color: #2a3b51; } input { background: #0e1929; border-color: #52647c; color: #f2f6ff; } a { color: #96d9ff; } .error { background: #49232d; color: #ffd7da; } }
    </style>
</head>
<body>
<main>
    <h1>Recuperar contraseña</h1>
    <?php if ($state === 'success'): ?>
        <p>Tu contraseña se ha actualizado. Ya puedes iniciar sesión con la nueva clave.</p>
    <?php elseif ($state === 'form'): ?>
        <p>Elige una contraseña nueva para tu cuenta.</p>
        <?php if ($error !== ''): ?><p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <label for="password">Nueva contraseña</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="6" maxlength="72" required>
            <label for="password_repeat">Repetir contraseña</label>
            <input id="password_repeat" name="password_repeat" type="password" autocomplete="new-password" minlength="6" maxlength="72" required>
            <button type="submit">Guardar contraseña</button>
        </form>
    <?php else: ?>
        <p>El enlace no es válido, ya fue utilizado o ha caducado. Solicita uno nuevo desde la portada.</p>
    <?php endif; ?>
    <p><a href="<?= $home ?>">Volver al sitio</a></p>
</main>
</body>
</html>
