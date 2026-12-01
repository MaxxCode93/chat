<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Front controller — único archivo PHP expuesto en la raíz.
// |
// | Todas las peticiones entran por aquí. Funciona igual si el proyecto está
// | en /, en /chat o en /cualquiernombre: la base se detecta sola.
// +------------------------------------------------------------------------+

require_once __DIR__ . '/app/bootstrap.php';

// ---------------------------------------------------------------------------
// Rutas amigables
//
//   método  ruta                    controlador            (clave de entorno)
// ---------------------------------------------------------------------------
$routes = [
    // Chat y sesión
    'GET  /'                    => ['Home',          'index'],
    'GET  /iniciar-sesion'      => ['Home',          'index'],
    'POST /gateway'             => ['ChatGateway',   'Server\\handle'],
    'POST /gateway/{any}'       => ['ChatGateway',   'Server\\handle'],

    // Cuenta
    'GET  /activar/{code}'      => ['AuthActivate',  'code'],
    'GET  /recuperar/{id}'      => ['AuthRecover',   'id'],
    'POST /recuperar/{id}'      => ['AuthRecover',   'id'],
    'GET  /verificar-correo/{id}' => ['AuthEmailChange', 'id'],

    // Archivos
    'GET  /descargar/archivo/{u}/{f}' => ['FileDownload', 'download'],
    'GET  /descargar/audio/{f}'       => ['VoiceDownload', 'download'],
    'GET  /avatar/{src}/{thumb}'      => ['AvatarServe',   'serve'],
    'POST /subir/avatar'              => ['AvatarUpload',  'store'],
    'POST /subir/archivo'             => ['FileUpload',    'store'],
    'POST /subir/audio'               => ['VoiceUpload',   'store'],

    // Administración (se construirá en la fase 6)
    'GET  /panel'               => ['Admin', 'index'],
    'GET  /panel/{any}'         => ['Admin', 'index'],
    'POST /panel'               => ['Admin', 'index'],
    'POST /panel/{any}'         => ['Admin', 'index'],

    // Instalación
    'GET  /instalar'            => ['Install', 'index'],
    'POST /instalar'            => ['Install', 'index'],
];

// ---------------------------------------------------------------------------
// Resolución de la ruta pedida
// ---------------------------------------------------------------------------
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ---------------------------------------------------------------------------
// Respaldo para instalaciones sin mod_rewrite / sin AllowOverride.
//
// Con el .htaccess activo, /chat/gateway llega aquí como /chat/gateway.
// Sin él, el cliente pide /chat/index.php/gateway y Apache entrega index.php
// dejando la ruta lógica en PATH_INFO. Ambas formas acaban en el mismo sitio.
// ---------------------------------------------------------------------------
$pathInfo = $_SERVER['PATH_INFO'] ?? '';

if ($pathInfo !== '' && trim($pathInfo, '/') !== '') {
    // PATH_INFO ya es relativo al script: no hay que recortar la subcarpeta
    $uri = $pathInfo;
} else {
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

    // Quitar la subcarpeta (/chat, /cualquiernombre…) para la ruta lógica
    if (XC_BASE !== '' && strpos($uri, XC_BASE) === 0) {
        $uri = substr($uri, strlen(XC_BASE));
    }

    // index.php al final de la URL equivale a la portada
    if ($uri === '/index.php') {
        $uri = '/';
    }
}

$uri = rawurldecode(str_replace('\\', '/', $uri));
$uri = '/' . trim($uri, '/');

require_once XC_ROOT . '/app/lib/Router.php';

$router = new Router($routes);
$route  = $router->match($method, $uri);

if ($route === null) {
    http_response_code(404);
    $uri404 = $uri;
    $view = XC_ROOT . '/app/views/errors/404.php';
    if (is_file($view)) {
        require $view;
    } else {
        echo '<h1>404 — Página no encontrada</h1>';
    }
    exit;
}

[$controller, $action, $params] = $route;

// ---------------------------------------------------------------------------
// Carga del controlador
// ---------------------------------------------------------------------------
$controllerFile = XC_ROOT . '/app/controllers/' . $controller . '.php';

if (!is_file($controllerFile)) {
    http_response_code(503);
    error_log('[CyberOne] Controlador no encontrado: ' . $controller);
    echo '<h1>Servicio no disponible</h1>';
    exit;
}

require $controllerFile;

// La ruta indica el nombre completo cuando el controlador usa un namespace
// (p. ej. Server\\handle); las demás acciones siguen en el ámbito global.
$callable = '\\' . ltrim($action, '\\');

if (is_callable($callable)) {
    $callable(...$params);
} else {
    http_response_code(500);
    error_log('[CyberOne] Acción no encontrada: ' . $controller . '::' . $action);
    echo '<h1>Error interno</h1>';
}
