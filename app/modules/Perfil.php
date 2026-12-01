<?php
namespace Server\Modules;

use function Server\thelog;

// +------------------------------------------------------------------+
// | Módulo: Perfil
// | Extraído de app/controllers/ChatGateway.php sin cambios de lógica.
// | Los métodos siguen leyendo $db, $ret, $POST y $now del ámbito
// | global porque así estaba y el comportamiento no debe cambiar.
// +------------------------------------------------------------------+

trait Perfil
{
function changedata(){ 
global $db,$POST,$ret; 
if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['id'];
$usname=$_SESSION['user_data']['user_nick'];
$getus = $db->query("SELECT * FROM users WHERE id='$myself'");
// Si la fila no existe (sesión huérfana: usuario borrado por un admin
// mientras tenía la pestaña abierta), fetch_array() devuelve false.
$fetchus = ($getus ? $getus->fetch_array(MYSQLI_ASSOC) : null) ?: array();
$oldmail = $fetchus['user_email'] ?? '';
if ($email==$oldmail || $email=='') {
$qry=$db->query("UPDATE users SET user_status='".$status."',user_sexo='".$sexo."',user_age='".$edad."',firma='".$firma."' WHERE id=".$myself); 
}else{ 
 ///////////////////////////////////////////////////////////////////// Cambiar correo
$chk_email = $db->query("SELECT * FROM users WHERE user_email='$email'");
if ($chk_email->num_rows >= 1) return $ret['exe'][]="alertas|err_email_inuse";
$qry=$db->query("UPDATE users SET user_status='".$status."',new_email='".$email."',user_sexo='".$sexo."',user_age='".$edad."',firma='".$firma."' WHERE id=".$myself); 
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
// Selecciona plantilla
$query1 = $db->query("SELECT * FROM mail_templates WHERE name='chk_email'");
// Sin la plantilla, $fetchcode era false y $code null: el correo salía
// vacío y PHP 8 emitía warnings.
$fetchcode = ($query1 ? $query1->fetch_array(MYSQLI_ASSOC) : null) ?: array();
$code = $fetchcode['code'] ?? '';
$to= $email;
$subject="Verificacion de cambio de Email";
$site_url = $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME'];
$site_url = xc_url('verificar-correo/');
$site_url = preg_replace('/server.php/', '', $site_url);
if (!empty($_SERVER['HTTPS'])) {
    $site_url = 'https://' . $site_url;
} else {
    $site_url = 'http://' . $site_url;
}
$link = $site_url.$myself;
// $body era un string y $body->html no existe: lo que se enviaba era null.
$body = $code;
$body = str_replace('{var_site_name}', $site_name, $body);
$body = str_replace('{var_user}', $usname, $body);
$body = str_replace('{var_chk_link}', $link, $body);
Send_Mail($to,$subject,$body,$host,$username,$password,$port,$secure,$site_name);
$ret['exe'][]="alertas|chk_email"; 
///////////////////////////////////////////////////////////////////// Cambiar correo
 }
 if ($db->affected_rows){ $cmd="changeprof|".$myself."|".$status."|".$sexo."|".$edad."|".$firma; 
 insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>$cmd)); }
 else{ $ret['exe'][] = "changeprof|".$myself."|".$status."|".$sexo."|".$edad."|".$firma; } }

function chgpassw()
{ global $db,$POST,$POST_RAW,$ret;
if (is_array($POST)) extract($POST);
$myself = (int) $_SESSION['user_data']['id'];
// La clave pudo cambiarse desde un enlace de recuperación en otra pestaña.
// Verificar siempre la versión actual de la base, no una copia de la sesión.
$stmtActual = $db->prepare('SELECT user_passw FROM users WHERE id=? LIMIT 1');
$actualRow = null;
if ($stmtActual) {
    $stmtActual->bind_param('i', $myself);
    $actualResult = $stmtActual->execute() ? $stmtActual->get_result() : false;
    $actualRow = $actualResult ? $actualResult->fetch_array(MYSQLI_ASSOC) : null;
    $stmtActual->close();
}
if (!$actualRow) { $ret['exe'][] = 'myalert|Disculpe ha ocurrido un error'; return; }
$actual = (string) $actualRow['user_passw'];
// Las contraseñas no se comparan ni se hashean en su forma escapada para SQL.
$primera = isset($POST_RAW['changePass1']) && is_string($POST_RAW['changePass1']) ? $POST_RAW['changePass1'] : (string) ($changePass1 ?? '');
$segunda = isset($POST_RAW['changePass2']) && is_string($POST_RAW['changePass2']) ? $POST_RAW['changePass2'] : (string) ($changePass2 ?? '');
if (trim($primera)=='' || trim($segunda)=='') { $ret['exe'][] = "myalert|Complete todos los campos";
return; }
// Una cuenta antigua puede tener una clave anterior más corta. Exigir la
// longitud mínima sólo a la nueva para no impedir que la actualice.
if (strlen($segunda)<6) { $ret['exe'][] = "myalert|La contrase&ntilde;a nueva debe contener minimo 6 caracteres";
return; }
if (strlen($segunda)>72 || strpos($segunda, "\0") !== false) { $ret['exe'][] = "myalert|La contrase&ntilde;a no es valida";
return; }
if (!xc_verify($primera, (string)$actual) && !xc_verify((string) ($changePass1 ?? ''), (string)$actual)) { $ret['exe'][] = "myalert|La contrase&ntilde;a actual no coincide";
return; }
// El formulario sólo tiene contraseña actual y nueva, sin confirmación.
$nuevoHash = xc_hash($segunda);
$stmtPass = $db->prepare("UPDATE users SET user_passw=? WHERE id=?");
$okPass = false;
if ($stmtPass) { $stmtPass->bind_param('si', $nuevoHash, $myself); $okPass = $stmtPass->execute(); $stmtPass->close(); }
if ($okPass) { $_SESSION['user_data']['user_passw'] = $nuevoHash; $ret['exe'][] = "chgpassw"; }
else{ $ret['exe'][] = "myalert|Disculpe ha ocurrido un error"; 
return; } }

 function del_foto()
 { global $db,$POST,$ret; 
 if (is_array($POST)) extract($POST); 
 $user1=$_SESSION['user_data']['user_nick'];
 $me=$_SESSION['user_data']['id']; 
 $foto_default='default.png';
 $qry=$db->query("UPDATE users SET user_thumb='default.png' WHERE user_nick='$user1'");
 $qry2=$db->query("UPDATE messages SET thumb='default.png' WHERE de='$user1'"); 
 $qry3=$db->query("UPDATE friends SET thumb_de='$foto_default' WHERE de= '$user1'");
$qry4=$db->query("UPDATE friends SET thumb_para='$foto_default' WHERE para= '$user1'");
$qry5=$db->query("UPDATE staff SET op_thumb='$foto_default' WHERE op_id= '$me'");
$qry6=$db->query("UPDATE staff SET staff_thumb='$foto_default' WHERE staff_id= '$me'");
 if ($_SESSION['user_data']['user_thumb']!='default.png'){
 // Las rutas estaban dentro de la cadena: unlink() recibía un literal
 // inexistente y el avatar seguía en disco. Ahora se borra en cada tamaño.
 foreach (array('44','200','450') as $tamano) {
  @unlink(XC_ROOT . '/storage/public/avatars/' . $tamano . '/' . $_SESSION['user_data']['user_thumb']);
 }
} 
 $_SESSION['user_data']['user_thumb'] = $foto_default;
 // $to no existe en este payload: el mensaje va a la sala general.
 $ret['exe'][]="write_msg|$me|0|del_thumb_us|$foto_default|system";
 }

 function adm_del_foto()
{ global $db,$POST,$ret; 
if (is_array($POST)) extract($POST);
$myself=$_SESSION['user_data']['user_nick'];
$uprv= $this->get('user_priv',$id);
$me=$_SESSION['user_data']['id'];
$prv = intval($_SESSION['user_data']['user_priv']); 
$mystt = $_SESSION['user_data']['user_group'];
if ($prv<=2)  return $ret['exe'][] = "alertas|error_nopv";
if ($prv<=$uprv)  return $ret['exe'][] = "alertas|error_nopv";
$foto_default='default.png';
 if ($user=='_Maxwell_' || $user=='admin') { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
  return;
 }
$qry=$db->query("UPDATE users SET user_thumb='default.png' WHERE user_nick='$user'"); 
 $qry2=$db->query("UPDATE messages SET thumb='default.png' WHERE de='$user'"); 
 $qry3=$db->query("UPDATE friends SET thumb_de='default.png' WHERE de= '$user'");
 $qry4=$db->query("UPDATE friends SET thumb_para='default.png' WHERE para= '$user'");
 $qry5=$db->query("UPDATE staff SET op_thumb='$foto_default' WHERE op_id= '$me'");
 $qry6=$db->query("UPDATE staff SET staff_thumb='$foto_default' WHERE staff_id= '$me'");
$_SESSION['user_data']['user_thumb'] = $foto_default;
thelog(xc_path('logs') . '/del_foto.log',$_SESSION['user_data']['user_nick']." -> Elimina foto de perfil de $user");
$ms="write_msg|0|0|sys|*** <b>".$_SESSION['user_data']['user_nick']."</b> elimina <b>Foto de Perfil</b> de <b>$user</b>|system"; 
$ret['exe'][] = "alertas|adm_del_f_ok|0|$id";
insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>$ms)); 
}

function write()
{ global $db,$POST; 
if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['id']; 
if ($myself==0) return;
insert('cmds',array('type'=>'exe','mfrom'=>$myself,'mdest'=>$dest,'cmd'=>"write|$myself|$wri"));}

 function find()
 { global $db,$POST,$ret; if (is_array($POST)) extract($POST); 
 if ($nick=='' || strlen($nick)<3) return; $ret['exe'][]='search_open'; 
 $qry=$db->query("SELECT * FROM users WHERE user_nick LIKE '%".$nick."%'"); 
 while ($us=$qry->fetch_array(MYSQLI_ASSOC)){ $ret['exe'][]="add_result|".getdata($us,array('id','user_nick','user_sexo','user_age','user_thumb','user_group','user_start','user_status','user_ip','user_mess','user_priv','mudo','user_cou','user_friends')); 
} 
 $ret['exe'][]='search_close'; 
 $ret['exe'][]='search_close_mobile'; 
 }

 function save()
 { global $db,$POST,$ret; 
 if (is_array($POST)) extract($POST); 
$op=$_SESSION['user_data']['user_nick']; 
$op_thumb=$_SESSION['user_data']['user_thumb']; 
$op_group=$_SESSION['user_data']['user_group']; 
$myself=$_SESSION['user_data']['id']; 
$mypriv=$this->get('user_priv'); 
$my_priv = $_SESSION['user_data']['user_priv'];

 $qry=$db->query("SELECT * FROM users WHERE id=".$us); 
 $row=$qry->fetch_array(MYSQLI_ASSOC); 
 $uspriv = $row['user_priv'];
 $usnick= $row['user_nick'];
 $usthumb= $row['user_thumb'];
 
 $q_staff_stt=$db->query("SELECT * FROM staff WHERE op_nick='$op' AND staff_rango='$stt'"); 
 $row2=$q_staff_stt->fetch_array(MYSQLI_ASSOC); 
 $idstaff = $row2['staff_id'];
 $t_stt= $q_staff_stt->num_rows;
 
$rango="Registrado";
 if($stt==14) $rango="Sub-Admin";
 else if($stt==13) $rango="Supervisor";
 else if($stt==12) $rango="Operador";
 else $rango="Asistente";
 
 if($idstaff!=$us){
 if ($t_stt>=1 && $op_group!=16 && $usnick!=$op) { 
  return $ret['exe'][] = "alert_priv|staff_full|$rango";
 }
 }
 
  if ($usnick!=$op && $uspriv==255 && $op_group!=16 || $uspriv>$my_priv) { $ret['exe'][] = "write_msg|0|0|sys|*** Error, usuario de mayor rango...|system"; 
 return;
 }
 if ($usnick!=$op && $op_group!=16){
if($my_priv==$uspriv) { $ret['exe'][] = "write_msg|0|0|sys|*** Error, usuario de igual rango...|system"; 
 return; 
}
}

 if ($mypriv<=62) { $ret['exe'][] = "write_msg|0|0|sys|*** Acceso denegado...|system"; 
 return;
 }
 
 if ($mypriv>62){ 
 $q_staff_s=$db->query("SELECT * FROM staff WHERE staff_nick='$usnick'"); 
 $staff_oper=$q_staff_s->fetch_array(MYSQLI_ASSOC); 
 $oper = $staff_oper['op_nick'];
 $s_staff= $q_staff_s->num_rows;

 if ($s_staff>=1 && $my_priv!=255 && $oper!=$op) 
 return $ret['exe'][] = "alert_priv|staff_taken|$usnick|$oper";
 
if($priv!=255 && $my_priv!=255){
 $fecha=date('d-m-Y h:i:s a'); 
if($stt<=10 || $priv<=2){
 $qr_de=$db->query("DELETE FROM staff WHERE staff_id='$us'"); 
}
if($s_staff>=1 && $stt>=11) { 
$qr_up=$db->query("UPDATE staff SET op_id='$myself',op_nick='$op',op_thumb='$op_thumb',staff_id='$us',staff_nick='$usnick',staff_thumb='$usthumb',staff_rango='$stt',date='$fecha' WHERE staff_nick='$usnick'");
}
if($s_staff==0 && $stt>=11){
 $qr_in= $db->query("INSERT INTO staff (op_id,op_nick,op_thumb,op_priv,staff_id,staff_nick,staff_thumb,staff_rango,date) VALUES ('$myself','$op','$op_thumb','$my_priv','$us','$usnick','$usthumb','$stt','$fecha')");
}
}
if($my_priv==255){
 $qr_de=$db->query("DELETE FROM staff WHERE staff_id='$us'"); 
}
 
$qry=$db->query("UPDATE users SET user_group='".$stt."',user_priv='".$priv."',user_start='".$stars."' WHERE id=".$us); 

$qry_f=$db->query("UPDATE friends SET us_group='$stt' WHERE de='$usnick'");

$qry_m=$db->query("UPDATE messages SET us_group='$stt' WHERE de='$usnick'");

insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>"change|$us|$stt|$priv|$stars|$myself")); 

  } 
}

}
