<?php
namespace Server\Modules;

// +------------------------------------------------------------------+
// | Módulo: Recuperacion
// | Extraído de app/controllers/ChatGateway.php sin cambios de lógica.
// | Los métodos siguen leyendo $db, $ret, $POST y $now del ámbito
// | global porque así estaba y el comportamiento no debe cambiar.
// +------------------------------------------------------------------+

trait Recuperacion
{
function rpass(){ 
global $db,$POST,$ret; 
if (is_array($POST)) extract($POST);
require_once XC_ROOT . '/app/lib/Mailer/Send_Mail.php';
$site_name= getvar('site_name');
$config = $db->query("SELECT * FROM config");
// La tabla config puede estar vacía (base creada sin pasar por el
// instalador). fetch_array() devuelve false y leer una clave sobre false es
// un warning en PHP 8 que, con display_errors, rompe la respuesta JSON.
$fetchconfig = ($config ? $config->fetch_array(MYSQLI_ASSOC) : null) ?: array();
$host = $fetchconfig['smtp_host'] ?? '';
$username = $fetchconfig['smtp_user'] ?? '';
$password = $fetchconfig['smtp_pass'] ?? '';
$port = $fetchconfig['smtp_port'] ?? 25;
$secure = $fetchconfig['smtp_secure'] ?? '';
$config_id = $db->query("SELECT * FROM users WHERE user_email='".$email_us."'");

// Igual que en rcode: se comprueba la existencia ANTES de leer la fila.
if (!$config_id || $config_id->num_rows == 0) { $ret['exe'][]="rpass_error|0";
return; }

$fetchconfig_id = $config_id->fetch_array(MYSQLI_ASSOC);
$id_us = $fetchconfig_id['id'];
$estatus = $fetchconfig_id['estatus']; 
if ($estatus==0){ $ret['exe'][]="rpass_error|1"; 
return; } 
$query2_code = $db->query("UPDATE users SET code='1' WHERE user_email='".$email_us."'");
// Selecciona plantilla
$query1 = $db->query("SELECT * FROM mail_templates WHERE name='recover_pass_link'");
$fetchcode= $query1->fetch_array(MYSQLI_ASSOC);
$code = $fetchcode['code'];
$to = $email_us;
$subject = "Verificacion de cambio de clave";
$site_url = $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME'];
$site_url = xc_url('recuperar/');
$site_url = preg_replace('/server.php/', '', $site_url);
if (!empty($_SERVER['HTTPS'])) {
    $site_url = 'https://' . $site_url;
} else {
    $site_url = 'http://' . $site_url;
}
$link =$site_url.$id_us;
// $body era un string y $body->html no existe: lo que se enviaba era null.
$body = $code;
$body = str_replace('{var_site_name}', $site_name, $body);
$body = str_replace('{var_confirm_link}', $link, $body);
Send_Mail($to,$subject,$body,$host,$username,$password,$port,$secure,$site_name);
 if ($db) $ret['exe'][] = "signup|2";
  }

function rcode(){ 
global $db,$POST,$ret; 
if (is_array($POST)) extract($POST);
require_once XC_ROOT . '/app/lib/Mailer/Send_Mail.php';
$site_name= getvar('site_name');
$config = $db->query("SELECT * FROM config");
// La tabla config puede estar vacía (base creada sin pasar por el
// instalador). fetch_array() devuelve false y leer una clave sobre false es
// un warning en PHP 8 que, con display_errors, rompe la respuesta JSON.
$fetchconfig = ($config ? $config->fetch_array(MYSQLI_ASSOC) : null) ?: array();
$host = $fetchconfig['smtp_host'] ?? '';
$username = $fetchconfig['smtp_user'] ?? '';
$password = $fetchconfig['smtp_pass'] ?? '';
$port = $fetchconfig['smtp_port'] ?? 25;
$secure = $fetchconfig['smtp_secure'] ?? '';
$config_id = $db->query("SELECT * FROM users WHERE user_email='".$email_us."'");

// Se leía la fila ANTES de comprobar si existía: con un correo no
// registrado, fetch_array() devolvía false, $id_us/$estatus/$oldcode eran
// null y PHP 8 llenaba la respuesta de warnings. Ahora se comprueba primero.
if (!$config_id || $config_id->num_rows == 0) { $ret['exe'][]="rcode_error|0";
return; }

$fetchconfig_id = $config_id->fetch_array(MYSQLI_ASSOC);
$id_us = $fetchconfig_id['id'];
$estatus = $fetchconfig_id['estatus'];
$oldcode = $fetchconfig_id['code']; 
if ($estatus==1){ $ret['exe'][]="rcode_error|1"; 
return; } 
// Selecciona plantilla
 $query1 = $db->query("SELECT code FROM mail_templates WHERE name='register'");
 while ($row = $query1->fetch_array(MYSQLI_ASSOC)) {
    $code = $row['code'];
 }
 $to=$email_us;
 $subject="Verificacion de Email";
 $site_url = $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME'];
 $site_url = xc_url('activar/');
 $site_url = preg_replace('/server.php/', '', $site_url);
if (!empty($_SERVER['HTTPS'])) {
    $site_url = 'https://' . $site_url;
} else {
    $site_url = 'http://' . $site_url;
}
 $link =$site_url.$oldcode;
 $body = $body->html;
 $body= $code;
 $body = str_replace('{var_site_name}', $site_name, $body);
 $body = str_replace('{var_varification_link}', $link, $body);
 Send_Mail($to,$subject,$body,$host,$username,$password,$port,$secure,$site_name);
 if ($db) $ret['exe'][] = "signup|3";
  }

}
