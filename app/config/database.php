<?php
include __DIR__ . "/config.php";

// Segunda conexión (PDO). Se mantiene por compatibilidad con el código de
// los controladores de autenticación y el instalador; en la Fase 1 se unifica en una sola capa.
try {
    $conn = new PDO(
        "mysql:host=$server;dbname=$database;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    error_log('[CyberOne] Conexion PDO fallida: ' . $e->getMessage());
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        http_response_code(503);
    }
    exit('Servicio temporalmente no disponible.');
}

// Ajustes del panel admin
$config['tpl_name']  = 'style-light';
$config['tpl_color'] = 'defecto';
