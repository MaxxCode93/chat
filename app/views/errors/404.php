<?php
/** @var string|null $uri */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Página no encontrada</title>
    <style>
        :root { color-scheme: light dark; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            background: #f7f8fa; color: #1f2430;
        }
        .box { text-align: center; padding: 2rem; max-width: 30rem; }
        h1 { font-size: 4rem; margin: 0; letter-spacing: -.04em; color: #4a708e; }
        p { color: #646b7a; line-height: 1.6; }
        a {
            display: inline-block; margin-top: 1rem; padding: .7rem 1.4rem;
            border-radius: .5rem; background: #4a708e; color: #fff;
            text-decoration: none; font-weight: 600;
        }
        a:hover { background: #3d5d77; }
        code { background: #eceef2; padding: .15rem .4rem; border-radius: .25rem; }
        @media (prefers-color-scheme: dark) {
            body { background: #14171c; color: #e6e8ec; }
            code { background: #232830; }
        }
    </style>
</head>
<body>
    <div class="box">
        <h1>404</h1>
        <p>La página que buscas no existe<?= isset($uri) && $uri !== '/' ? ' (<code>' . htmlspecialchars($uri, ENT_QUOTES) . '</code>)' : '' ?>.</p>
        <a href="<?= xc_url() ?>">Volver al inicio</a>
    </div>
</body>
</html>
