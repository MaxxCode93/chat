<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | @author Maxwell
// | @mail carlosmaxwell93@gmail.com
// +------------------------------------------------------------------------+

session_start();
$server = "localhost";
$username = "root";
$password = "usbw";
$database = "chat";
$now = time(); 
$db = mysqli_connect($server, $username, $password, $database); 
$db->set_charset("utf8"); 
if (!$db) { exit("No se pudo conectar al servidor..."); 
}
?>