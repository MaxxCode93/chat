<?php
namespace Server\Modules;

// +------------------------------------------------------------------+
// | Módulo: Amigos
// | Extraído de app/controllers/ChatGateway.php sin cambios de lógica.
// | Los métodos siguen leyendo $db, $ret, $POST y $now del ámbito
// | global porque así estaba y el comportamiento no debe cambiar.
// +------------------------------------------------------------------+

trait Amigos
{
function ver_sol_amigos()
 { global $db,$ret,$POST; 
 if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['user_nick'];
 $s_amigos = array(); 
 $sql= $db->query("SELECT * FROM friends WHERE para = '$myself' AND estado = '0' order by id desc"); 
while ($row=$sql->fetch_array(MYSQLI_ASSOC)) { 
 $s_amigos[] = $row;
 } 
 $t= $sql->num_rows;
$ret['act']['sol_amigos']['friends'] = $s_amigos; 
 return $ret['exe'][] = "lista_sol_amigos|$t"; 
}

function mis_amigos()
 { global $db,$ret,$POST; 
 if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['user_nick'];
 $amigo = array(); 
 $sql= $db->query("SELECT * FROM friends WHERE de = '$myself' AND estado='1' ORDER BY para DESC"); 
while ($row=$sql->fetch_array(MYSQLI_ASSOC)) { 
 $amigo[]= $row;
 }
 $t= $sql->num_rows;
$ret['act']['amigo']['data'] = $amigo; 
 return $ret['exe'][] = "lista_amigos|$t|0|0"; 
}

function frds()
 { global $db,$ret;
$myself=$_SESSION['user_data']['user_nick'];
 $frd = array(); 
 $sql= $db->query("SELECT * FROM friends WHERE de = '$myself' AND estado='1'"); 
while ($row=$sql->fetch_array(MYSQLI_ASSOC)) { 
 $frd[]= $row['para'];
 }
 return $ret['act']['m_ami'] = $frd; 
}

function amigos()
 { global $db,$ret,$POST; 
 if (is_array($POST)) extract($POST); 
 $amigo = array(); 
 $sql= $db->query("SELECT * FROM friends WHERE de = '$user' AND estado='1' ORDER BY para DESC"); 
while ($row=$sql->fetch_array(MYSQLI_ASSOC)) { 
 $amigo[]= $row;
 }
 $t= $sql->num_rows;
$ret['act']['amigo']['data'] = $amigo; 
 return $ret['exe'][] = "lista_amigos|$t|1|$user"; 
}

function add_amigo()
 { global $db,$ret,$POST; 
 if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['user_nick'];
$thumb=$_SESSION['user_data']['user_thumb'];
$fecha=date("d-m-Y"); 
if($myself==null || $myself==''){
return $ret['exe'][] = "alertas|error_unk";
}
if($nick==null || $nick==''){
	return $ret['exe'][] = "alertas|error_unk";
}
 $q1= $db->query("SELECT * FROM friends WHERE de= '$myself' AND para = '$nick' AND estado='0'"); 
 if($q1->num_rows!=0){
 	return $ret['exe'][] = "alertas|error_a_add1";
 }
 
 $q2= $db->query("SELECT * FROM friends WHERE de= '$nick' AND para = '$myself' AND estado='0'"); 
 if($q2->num_rows!=0){
 $ret['exe'][] = "alertas|error_a_add2|0|$nick"; 
 $s_amigos = array(); 
 $sqll= $db->query("SELECT * FROM friends WHERE para = '$myself' AND estado = '0' ORDER BY date DESC"); 
while ($row0=$sqll->fetch_array(MYSQLI_ASSOC)) { 
 $s_amigos[] = $row0;
 } 
 $t0= $sqll->num_rows;
$ret['act']['sol_amigos']['friends'] = $s_amigos; 
 return $ret['exe'][] = "lista_sol_amigos|$t0"; 
 }
 
 $q3= $db->query("SELECT * FROM friends WHERE (de= '$nick' and para = '$myself') OR (de= '$myself' and para = '$nick') AND estado='1'"); 
 if($q3->num_rows!=0){
 	return $ret['exe'][] = "alertas|error_a_add3"; 
 }
$qr= $db->query("SELECT * FROM users WHERE user_nick= '$myself'"); 
$data=$qr->fetch_array(MYSQLI_ASSOC); 
$us_g= $data['user_group'];
 $date=$fecha." ".$hora;
 $sql= $db->query("INSERT INTO friends (de,thumb_de,para,thumb_para,us_group,date,estado) VALUES ('$myself','$thumb','$nick','$us_thumb','$us_g','$date','0')");
 $lastId = $db->insert_id; 
 $i = $db->query("UPDATE friends SET id_f='$lastId' WHERE de='$myself' AND para='$nick'");
$ret['exe'][] = "alertas|add_amigo_ok"; 
}

function del_amigo()
 { global $db,$ret,$POST; 
 if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['user_nick'];
 $sql_del=$db->query("DELETE FROM friends WHERE id_f='$id_f'"); 
 
 $qry1 = $db->query("UPDATE users SET user_friends=user_friends-1 WHERE user_nick='$myself'");
 $qry2 = $db->query("UPDATE users SET user_friends=user_friends-1 WHERE user_nick='$usnick'");
	
 $q= $db->query("SELECT * FROM friends WHERE de = '$myself' AND estado='1'"); 
 $t= $q->num_rows;
 if($t==0){
      $ret['exe'][] = "sin_amigos"; 
 }
 $ret['exe'][] = "alertas|del_a_ok|$id_f|$usnick";
}

function acept_a()
 { global $db,$ret,$POST; 
 if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['user_nick'];
$thumb=$_SESSION['user_data']['user_thumb'];
$fecha=date("d-m-Y"); 
$query2 = $db->query("UPDATE friends SET estado='1', date='$fecha' WHERE id_f='$id'");

$qry1 = $db->query("UPDATE users SET user_friends=user_friends+1 WHERE user_nick='$myself'");
$qry2 = $db->query("UPDATE users SET user_friends=user_friends+1 WHERE user_nick='$d'");

 $qr= $db->query("SELECT * FROM users WHERE user_nick= '$d'"); 
$data=$qr->fetch_array(MYSQLI_ASSOC); 
$us_g= $data['user_group'];
$us_i=$data['id'];
 $sql= $db->query("INSERT INTO friends (id_f,de,thumb_de,para,thumb_para,us_group,date,estado) VALUES ('$id','$myself','$thumb','$d','$f_de','$us_g','$fecha','1')");
 
 $s_amigos = array(); 
 $sql2= $db->query("SELECT * FROM friends WHERE para = '$myself' AND estado = '0' order by id desc"); 
while ($row2=$sql2->fetch_array(MYSQLI_ASSOC)) { 
 $s_amigos[] = $row2;
 } 
 $t1= $sql2->num_rows;
 $ret['act']['sol_amigos']['friends'] = $s_amigos; 
$ret['exe'][] = "lista_sol_amigos|$t1"; 

$amigo = array(); 
 $sql3= $db->query("SELECT * FROM friends WHERE de = '$myself' AND estado='1'"); 
while ($row3=$sql3->fetch_array(MYSQLI_ASSOC)) { 
 $amigo[] = $row3;
 } 
 $t2= $sql3->num_rows;
 //notifica
 $fecha=date("d-m-Y"); 
 $date= $fecha." ".$time;
 $sql= $db->query("INSERT INTO messages (de,para,thumb,us_group,message,date) VALUES ('Sistema','$d','default.png','16','$myself acepto tu solicitud de amistad','$date')"); 
 
$ret['act']['amigo']['data'] = $amigo; 
$ret['exe'][] = "lista_amigos|$t2"; 
insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>$us_i,'cmd'=>"chk_m_ami|$d")); 
$ret['exe'][] = "alertas|acept_a_ok|0|$d"; 
}

function decline_a()
 { global $db,$ret,$POST; 
 if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['user_nick'];
$thumb=$_SESSION['user_data']['user_thumb'];
if($c_r==1){
$query = $db->query("DELETE FROM friends WHERE para = '$user' AND de='$myself' AND estado = '0'");
$chk_s = array(); 
$sql_f= $db->query("SELECT para FROM friends WHERE de = '$myself' AND estado = '0'"); 
while ($row_f=$sql_f->fetch_array(MYSQLI_ASSOC)) { 
 $chk_s[] = $row_f['para'];
 } 
 $ret['act']['chk_s']= $chk_s; 
 return $ret['exe'][] = "alertas|cancel_a_r"; 
}
$query = $db->query("DELETE FROM friends WHERE id_f='$id'");

 $qu= $db->query("SELECT * FROM users WHERE user_nick='$nick'");
 while ($row=$qu->fetch_array(MYSQLI_ASSOC))
    {
    $i = $row['id'];
    $n=$row['user_nick'];
    }
 insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>$i,'cmd'=>"chk_sol_a|$n")); 

 $s_amigos = array(); 
 $sql= $db->query("SELECT * FROM friends WHERE para = '$myself' AND estado = '0' order by id desc"); 
while ($row=$sql->fetch_array(MYSQLI_ASSOC)) { 
 $s_amigos[] = $row;
 } 
 $t= $sql->num_rows;
 if($t==0){
	return $ret['exe'][] = "lista_sol_amigos|0"; 
}
 $ret['act']['sol_amigos']['friends'] = $s_amigos; 
$ret['exe'][] = "lista_sol_amigos|$t"; 
}

function chk_sol_a()
 { global $db,$ret,$POST; 
 if (is_array($POST)) extract($POST); 
$myself=$_SESSION['user_data']['user_nick'];
 $chk_s = array(); 
 $sql= $db->query("SELECT para FROM friends WHERE de = '$myself' AND estado = '0'"); 
while ($row=$sql->fetch_array(MYSQLI_ASSOC)) { 
 $chk_s[] = $row['para'];
 } 
 return $ret['act']['chk_s']= $chk_s; 
}

}
