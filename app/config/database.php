<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | database.php — compatibilidad.
// |
// | Antes abría una SEGUNDA conexión PDO a la misma base de datos, en
// | paralelo a la mysqli de config.php. Eso significaba dos pooles, dos
// | juegos de errores y el doble de conexiones por visita.
// |
// | Ahora sólo incluye config.php: tanto $db (mysqli) como $conn (el
// | adaptador con interfaz de PDO) salen de la misma conexión única.
// |
// | Este archivo se mantiene porque varios controladores lo incluyen
// | (AuthActivate, AuthRecover, Admin) y en la Fase 3 se sustituirá por
// | consultas preparadas de mysqli.
// +------------------------------------------------------------------------+

require_once __DIR__ . '/config.php';

// Ajustes de presentación del panel; el panel nuevo de la Fase 6 los
// reemplaza por su propio sistema de plantillas.
$config = $config ?? [];
$config['tpl_name']  = $config['tpl_name']  ?? 'style-light';
$config['tpl_color'] = $config['tpl_color'] ?? 'defecto';
