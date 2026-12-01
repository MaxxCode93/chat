<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Plantilla de credenciales.
// |
// | Copia este archivo como  app/config/config.local.php  y rellena los
// | valores reales. config.local.php está excluido de git.
// |
// | También puedes usar variables de entorno en lugar de este archivo:
// |   XC_DB_HOST, XC_DB_USER, XC_DB_PASS, XC_DB_NAME
// +------------------------------------------------------------------------+

$server   = 'localhost';
$username = 'usuario_mysql';
$password = 'cambia_esta_clave';
$database = 'chat';

// Para correos de activación y recuperación en una instalación pública:
// URL completa del sitio, incluida la subcarpeta (sin barra final).
// También se puede definir la variable de entorno XC_PUBLIC_URL.
// define('XC_PUBLIC_URL', 'https://ejemplo.com/chat');
