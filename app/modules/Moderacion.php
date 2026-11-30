<?php
namespace Server\Modules;

use function Server\thelog;

// +------------------------------------------------------------------+
// | Módulo: Moderacion
// | Extraído de app/controllers/ChatGateway.php sin cambios de lógica.
// | Los métodos siguen leyendo $db, $ret, $POST y $now del ámbito
// | global porque así estaba y el comportamiento no debe cambiar.
// +------------------------------------------------------------------+

trait Moderacion
{
function mi_staff()
 { global $db,$ret,$POST; 
 if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['user_nick'];
 $sql= $db->query("SELECT * FROM staff WHERE staff_nick = '$myself' OR op_nick='$myself'"); 
 $row=$sql->fetch_array(MYSQLI_ASSOC);
 $myoper = $row['op_nick'];
 $myoper_t = $row['op_thumb'];
 $myoper_id = $row['op_id'];
 $s= $sql->num_rows;
 
 $staff = array(); 
 $sql0= $db->query("SELECT * FROM staff WHERE op_nick = '$myoper' ORDER BY staff_rango DESC"); 
while ($row0=$sql0->fetch_array(MYSQLI_ASSOC)) { 
 $staff[] = $row0;
 } 
 $t= $sql0->num_rows;
 if($s==0) $w=0;
   else $w=1;
 $ret['act']['myoper']['opn'] = $myoper; 
 $ret['act']['myoper']['thumb'] = $myoper_t; 
 $ret['act']['myoper']['id'] = $myoper_id; 
 $ret['act']['staff']['data'] = $staff; 
 return $ret['exe'][] = "lista_staff|$t|$w"; 
}

 function kill()
 { global $db,$POST,$ret; 
 if (is_array($POST)) extract($POST); 
 $yo=$_SESSION['user_data']['user_nick']; 
 $myself=$_SESSION['user_data']['id']; 
 $priv=$this->get('user_priv'); 
 switch ($type) { 
 case 0: 
 if (($priv&2)!=2) { 
 $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
 return; } 
 $uspriv = $this->get('user_priv',$user); 
 if ($priv<$uspriv) { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
 return; } 
 if (($uspriv&128)==128) { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
 return; 
 } insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>"kit|$user|$type|$motivo|$yo")); 
 $db->query("UPDATE users SET user_status='2', user_online='0' WHERE id=".$user); 
 break; 
 case 1: 
 if (($priv&4)!=4) { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
 return; } 
 $uspriv = $this->get('user_priv',$user); 
 if ($priv<$uspriv) { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
 return; } 
 if (($uspriv&128)==128) { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
 return; } 
 insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>"kit|$user|$type|$motivo|$yo")); 
 $db->query("UPDATE users SET user_status='2', user_online='0' WHERE id=".$user); 
 $nick=$this->get('user_nick',$user); 
 $ip=$this->get('user_ip',$user); 
 $fecha=date("Y-m-d H:i:s"); 
 insert('ip_ban',array('ip'=>$ip,'user'=>$nick,'oper'=>$yo,'motivo'=>$motivo,'fecha'=>$fecha)); 
 $q_pv=$db->query("UPDATE users SET user_priv=0 WHERE user_nick='$nick'");
 break; 
 default: 
 return; 
 break; 
 } 
}

function mute()
{ global $db,$POST,$ret; 
if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['id']; 
$mypriv=$this->get('user_priv'); 
$uspriv = $this->get('user_priv',$user);
if (!is_numeric($mute) || !is_numeric($user)) { return; } 
 
if ($mypriv<$uspriv) { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
return; } 
if (($mypriv&16)!=16) { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
return; } 
if (($uspriv&128)==128) { $ret['exe'][] = "write_msg|0|0|sys|*** Acceso denegado...|system"; 
return; } 
$qry=$db->query("UPDATE users SET mudo='".$mute."' WHERE id=".$user); 
insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>"response_mute|$user|$mute|$myself")); }

function bloquear()
{ global $db,$POST,$ret; 
if (is_array($POST)) extract($POST); $myself = $_SESSION['user_data']['id']; 
if (!is_numeric($us)) return; 
$sql="SELECT * FROM blokings WHERE user=$myself AND bloking=$us"; 
$exist=$db->query($sql); 
if ($exist->num_rows>0) { return; } 
insert('blokings',array('user'=>$myself,'bloking'=>$us)); 
$ret['exe'][] = "bloquear|$us"; }

function desbloquear()
{ global $db,$POST,$ret; 
if (is_array($POST)) extract($POST); 
$myself = $_SESSION['user_data']['id']; 
if (!is_numeric($us)) return; 
$sql="SELECT * FROM blokings WHERE user=$myself AND bloking=$us"; $exist=$db->query($sql);
if ($exist->num_rows==0) { return; } 
$sql="DELETE FROM blokings WHERE user=$myself AND bloking=$us"; 
$db->query($sql); $ret['exe'][] = "desbloquear|$us"; }

function viewban()
{ global $db,$ret; $mypriv=$this->get('user_priv'); 
if (($mypriv&8)!=8) { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
return; } 
$baneados = array(); 
$sql="SELECT * FROM ip_ban"; $query=$db->query($sql); 
while ($row=$query->fetch_array(MYSQLI_ASSOC)) { $baneados[] = $row; } 
$ret['act']['baneados']['user'] = $baneados; return $ret['exe'][] = "viewban|1"; }

function uban()
{ global $db,$POST,$ret; 
if (is_array($POST)) extract($POST); 
$mypriv=$this->get('user_priv'); 
if (($mypriv&8)!=8) { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
return; } 
$sql="DELETE FROM ip_ban WHERE id IN ($ids)"; 
$query=$db->query($sql); 
if ($query) { return $ret['exe'][]="uban_success|$ids"; } }

function rating()
{ global $db,$ret; 
$qry = $db->query("SELECT * FROM users ORDER BY user_mess DESC LIMIT 0,5"); 
$ret['exe'][] = "showranking"; 
while($row=$qry->fetch_array(MYSQLI_ASSOC)){ $ret['exe'][] = "insert_rating|".getdata($row,array('id','user_nick','user_sexo','user_age','user_thumb','user_group','user_start','user_status','user_ip','user_mess','user_priv','mudo','user_cou','user_friends')); } }

function topic()
{ global $db,$POST,$ret; 
if (is_array($POST)) extract($POST); $mypriv=$this->get('user_priv'); 
if (($mypriv&255)!=255) { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
return; } 
putvar('topic',$text); 
thelog(xc_path('logs') . '/topic.log',$_SESSION['user_data']['user_nick']." -> Cambia topic a: ".urldecode($text).""); 
return $ret['exe'][] = "savetopic|1"; 
}

}
