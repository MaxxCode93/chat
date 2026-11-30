<?php
namespace Server\Modules;

use function Server\iscmd;

// +------------------------------------------------------------------+
// | Módulo: Mensajes
// | Extraído de app/controllers/ChatGateway.php sin cambios de lógica.
// | Los métodos siguen leyendo $db, $ret, $POST y $now del ámbito
// | global porque así estaba y el comportamiento no debe cambiar.
// +------------------------------------------------------------------+

trait Mensajes
{
function message()
 { global $db,$POST,$POST_RAW,$ret;
 if (is_array($POST)) extract($POST, EXTR_SKIP);
 $myself = $_SESSION['user_data']['id'];
 $de = $db->real_escape_string((string) $_SESSION['user_data']['user_nick']);
 $from = (int) ($from ?? 0);
 // El intérprete descodifica escape(msg); debe recibir el valor original y
 // escapar DESPUÉS los argumentos que vayan a SQL, no antes de descodificar.
 $rawMsg = isset($POST_RAW['msg']) && is_string($POST_RAW['msg']) ? $POST_RAW['msg'] : (string) ($msg ?? '');
 $priv = $this->get('user_priv'); 
 $stt = $_SESSION['user_data']['user_group']; 
 
  if ($this->get('mudo')=='1' && $from==0) { $ret['exe'][] = "write_msg|0|0|mudo|*** No tienes permitido escribir en la Sala Pública...|system"; 
 return; } 
 if ($from==0) { $db->query("UPDATE users SET user_mess=user_mess+1 WHERE id=".$myself); } 
 if (iscmd($rawMsg)) { return; } $mudo=intval(getvar('mudo'));
 if (($priv&128)!=128 && $mudo>time()) { $ret['exe'][] = "write_msg|0|0|mudo|*** La <b>Sala Pública</b> ha sido <b>muteada</b>...|system"; 
 return; } 
 $dtime=date("Y-m-d H:i:s"); 
 $db->query("INSERT INTO mess (de,para,message,fecha) VALUES ('$de','$from','$msg','$dtime')"); 
 insert('cmds',array('type'=>'exe','mfrom'=>$myself,'mdest'=>$from,'cmd'=>"write_msg|$myself|$from|msg|$msg|$format")); 
 if (isset($_SESSION['msg'])) { if ($_SESSION['msg']!=$msg){ $_SESSION['spam']=0; $_SESSION['msg']=$msg; }
 else{ if (isset($_SESSION['spam'])) { $_SESSION['spam']++; }
 else{ $_SESSION['spam'] = 0; $_SESSION['spam']++; } } 
 if ($_SESSION['spam']>2) { $_SESSION['spam']=0; 
 if ($stt<8) { insert('cmds',array('type'=>'exe','mfrom'=>$myself,'mdest'=>$from,'cmd'=>"kit|$myself|0|Por repetir textos en el chat...|*")); 
 $db->query("UPDATE users SET user_status='2', user_online='0' WHERE id=".$myself); 
 $ret['exe'][] = "kit|$myself|0|Por repetir textos en el chat...|*"; 

 $getusto = $db->query("SELECT * FROM users WHERE id='$from'");
 $tou = $getusto->fetch_array(MYSQLI_ASSOC);
 if($from==0) $from=0;
 else $from = $tou['user_nick'];
 } 
 } 
 }
 else{ 
 $_SESSION['msg'] = $msg; 
 } 
 $ret['exe'][] = "apr|".$ap; 
 }

function bwords(){
global $db,$ret; 
  $bw = array(); 
  $words = $db->query("SELECT word FROM bwords");
    while($filter = $words->fetch_array(MYSQLI_ASSOC)){
		$bw[] = $filter['word'];
     } 
        $ret['act']['bwords']= $bw;
}

function send_sms(){ 
global $db,$ret,$POST; 
if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['user_nick'];
 $usuarios = array(); 
 $sql= $db->query("SELECT * FROM friends WHERE de = '$myself' AND estado='1'"); 
// $sql= $db->query("SELECT * FROM users WHERE user_online='0' ORDER BY user_nick DESC"); 
while ($row=$sql->fetch_array(MYSQLI_ASSOC)) { 
 $usuarios[] = $row;
 } 
$ret['act']['usuarios']['datos'] = $usuarios; 
 return $ret['exe'][] = "get_us_mess"; 
}

function enviar_mensaje()
 { global $db,$ret,$POST; 
 if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['user_nick'];
$thumb=$_SESSION['user_data']['user_thumb'];
$query2 = $db->query("SELECT * FROM users WHERE user_nick='$myself'");
 while ($row=$query2->fetch_array(MYSQLI_ASSOC))
    {
    $stt = $row['user_group'];
    }
$fecha=date("d-m-Y");
$date= $fecha." ".$time;
 $sql= $db->query("INSERT INTO messages (de,para,thumb,us_group,message,date) VALUES ('$myself','$user_sel','$thumb','$stt','$sms_to_us','$date')"); 
 $sql= $db->query("INSERT INTO mess (de,para,message,fecha) VALUES ('$myself','$user_sel','$sms_to_us','$date')"); 
 return $ret['exe'][] = "alertas|sendsmsok"; 
}

  function viewsms()
 { global $db,$ret;  
$myself=$_SESSION['user_data']['user_nick'];
 $mensaje = array(); 
 $sql="SELECT * FROM messages WHERE para='$myself' OR para='all' ORDER BY date DESC"; 
 $query=$db->query($sql); 
 while ($row=$query->fetch_array(MYSQLI_ASSOC)) { 
 $mensaje[] = $row;
 } 
  $sql2="SELECT * FROM messages WHERE (para='$myself' OR para='all') AND visto='0' ORDER BY date DESC"; 
 $query2=$db->query($sql2); 
 $v= $query2->num_rows;
 $ret['act']['mensaje']['user'] = $mensaje; 
 $t= $query->num_rows;
 return $ret['exe'][] = "viewsms|$t|$v"; 
}

 function del_sms()
 { global $db,$ret,$POST; 
 if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['user_nick'];
 $sql_s="SELECT para FROM messages WHERE id='$id' AND para='all'"; 
 $query_s=$db->query($sql_s); 
 if($query_s->num_rows==0){
 $sql_del="DELETE FROM messages WHERE id='$id'"; 
 $query_del=$db->query($sql_del); 
 $ret['exe'][] = "alertas|smsdelok";
 }else{
 $ret['exe'][] = "alertas|smsdelerror";
 }
 $mensaje = array(); 
 $sql="SELECT * FROM messages WHERE para='$myself' OR para='all' ORDER BY date DESC"; 
 $query=$db->query($sql); 
 while ($row=$query->fetch_array(MYSQLI_ASSOC)) { 
 $mensaje[] = $row;
 } 
 $ret['act']['mensaje']['user'] = $mensaje; 
 $t= $query->num_rows;
 return $ret['exe'][] = "viewsms|$t|0";
}

function seeall()
 { global $db,$ret;  
$myself=$_SESSION['user_data']['user_nick'];
 $sql="UPDATE messages SET visto='1' WHERE para='$myself' OR para='all'"; 
 $query=$db->query($sql); 
}

}
