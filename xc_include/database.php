<?php
include "config.php";

//New conn PDO
try 
    {
    $conn = new PDO("mysql:host=$server;dbname=$database;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); 
	$conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false); 
	}
catch(PDOException $e)
    {
    echo "Conexion fallida: " . $e->getMessage();
}

//Ajustes del panel admin
$config['tpl_name'] = 'style-light';
$config['tpl_color'] = 'defecto';

?>