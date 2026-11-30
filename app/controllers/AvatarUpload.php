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
    if (!isset($_FILES['avatar'])) { $return = array( 'status' => 0, 'message' => 'Disculpe a ocurrido un error...', );
    exit(json_encode($return));
    } 
    $imagen = $_FILES['avatar']; 
    $pt=explode(".",$imagen['name']);
    $ext=array_pop($pt);
    $ext=strtolower($ext);
    $yo = $_SESSION['user_data']['user_nick'];
    $myself = $_SESSION['user_data']['id'];
    $newname = $myself."-".dechex(rand(65536,1048575)).".$ext";
    $disallowed_ext=array('php','php0','php1','php2','php3','php4','php5','htm','html','shtml','pl','jsp','cgi','exe','bat','cmd','js','asp','css','swf');
    if ($ext=="gif" || $ext=="jpeg" || $ext=="jpg" || $ext=="png"){
    if(!in_array($ext,$disallowed_ext)){ 
    if (move_uploaded_file($imagen['tmp_name'],xc_path('temp') . "/$newname")){ 
    require_once XC_ROOT . '/app/lib/ImageResizer.php'; 
    $img=new resize;
    $img->foto(xc_path('temp') . "/$newname");
    // Las rutas de destino iban DENTRO de la cadena ("XC_ROOT . '/...'"):
    // ImageResizer recibía un literal inexistente, así que no se generaba
    // ninguna miniatura y el avatar nunca llegaba a storage/public.
    // Cada tamaño va a su carpeta, que es la que lee xc_public('avatars/N/').
    $img->create_thumb(XC_ROOT . '/storage/public/avatars/44/' . $newname, 44, 42);
    $img->create_thumb(XC_ROOT . '/storage/public/avatars/200/' . $newname, 200, 200);
    $img->create(XC_ROOT . '/storage/public/avatars/450/' . $newname, 450);
    @unlink(xc_path('temp') . "/$newname");
    $upd = $db->query("UPDATE users SET user_thumb='".$newname."' WHERE id=".$myself);
    $qry2=$db->query("UPDATE messages SET thumb='$newname' WHERE de='$yo'"); 
    $qry3=$db->query("UPDATE friends SET thumb_de='$newname' WHERE de= '$yo'");
    $qry4=$db->query("UPDATE friends SET thumb_para='$newname' WHERE para= '$yo'");
    $qry5=$db->query("UPDATE staff SET op_thumb='$newname' WHERE op_id= '$myself'");
    $qry6=$db->query("UPDATE staff SET staff_thumb='$newname' WHERE staff_id= '$myself'");
    if (!$upd){ $return = array( 'status' => 0, 'message' => 'Disculpe ha ocurrido un error intentelo m&aacute;s tarde...', );
    exit(json_encode($return));
    }elseif ($upd){ if ($_SESSION['user_data']['user_thumb']){ 
    if ($_SESSION['user_data']['user_thumb']!='default.png'){
    // Tres unlink idénticos que además no borraban nada (la ruta estaba
    // dentro de la cadena). Hay que borrar el avatar anterior de cada
    // tamaño, que es donde vive realmente.
    foreach (['44', '200', '450'] as $tamano) {
        @unlink(XC_ROOT . '/storage/public/avatars/' . $tamano . '/' . $_SESSION['user_data']['user_thumb']);
    }
    } 
    } 
    $_SESSION['user_data']['user_thumb'] = $newname;
    } 
    insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>"changethumb|$myself|$newname")); 
    $return = array( 'status' => 1, 'message' => $newname );
    exit(json_encode($return));
    }
    }
    else{ 
    $return = array( 'status' => 0, 'message' => 'Solo se permiten los formatos (jpg, gif, png)', ); 
    exit(json_encode($return)); } }else{ $return = array( 'status' => 0, 'message' => 'Solo se permiten los formatos (jpg, gif, png)', ); exit(json_encode($return)); } function insert($t,$a){ global $db,$now; if($t=='cmds') $a['mtime']=$now; $qry="INSERT INTO $t ".querystr('i',$a); $db->query($qry); return $db->insert_id; } function querystr($t,$a){ $r=''; switch($t){ case 'i': $s1=''; $s2=''; foreach($a as $k=>$v){ $s1.=($s1=='')?'':', '; $s1.=$k; $po=$v; $sl=(is_string($v))?"'":''; if ($sl!="'"){ $po=($po=='')?0:intval($po); } $s2.=(($s2=='')?'':',').($sl.$po.$sl); } $r="($s1) VALUES ($s2)"; break; case 'u': break; } return $r; }
}
