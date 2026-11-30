<?php
require_once __DIR__ . '/../bootstrap.php';

function store(): void
{
    ini_set("log_errors", 1); 
    ini_set("error_log", xc_path('logs') . '/upload-error.log'); 
    require_once XC_ROOT . '/app/config/config.php'; 
    if (!isset($_SESSION['user_data']['id'])) { $return = array( 'status' => 0, 'message' => 'Disculpe ha ocurrido un error...', ); 
    exit(json_encode($return)); 
    } 
    if (!isset($_POST)) { $return = array( 'status' => 0, 'message' => 'No hay post iniciados...', ); 
    exit(json_encode($return)); 
    } 
    if (!isset($_FILES['file'])) { $return = array( 'status' => 0, 'message' => 'Disculpe a ocurrido un error #1...', ); 
    exit(json_encode($return));
    } 
    $me = $_SESSION['user_data']['id']; 

    $file = $_FILES['file']; 
    $name=$file['name']; 
    $pt=explode(".",$name); 
    $ext=array_pop($pt); 
    $allowed_ext=array('jpeg','jpg','png','gif'); 

    if(in_array($ext,$allowed_ext)){ $newname="$name.tmp"; 
    $newpath=xc_path('public/files') . '/'.$me; 
    @mkdir($newpath); 
    $newpath.="/$newname"; 
    if (move_uploaded_file($file['tmp_name'],$newpath)){ $return = array( 'status' => 1, 'message' => $name ); 
    $usprop=$_SESSION['user_data']['user_nick'];
    $qryfile="INSERT INTO files (user,file,dir) VALUES ('$usprop','$name','$newpath')"; 
    $db->query($qryfile);
    exit(json_encode($return)); 
    } 
    }else{ $return = array( 'status' => 0, 'message' => 'Solo se permiten imagenes con formato jpeg, jpg, png o gif...', ); 
    exit(json_encode($return)); 
    }
}
