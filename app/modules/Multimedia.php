<?php
namespace Server\Modules;

// +------------------------------------------------------------------+
// | Módulo: Multimedia
// | Extraído de app/controllers/ChatGateway.php sin cambios de lógica.
// | Los métodos siguen leyendo $db, $ret, $POST y $now del ámbito
// | global porque así estaba y el comportamiento no debe cambiar.
// +------------------------------------------------------------------+

trait Multimedia
{
function share() 
{ global $db,$POST,$ret; 
if (is_array($POST)) extract($POST); 
$me = $_SESSION['user_data']['id']; 
$path=xc_path('public/files') . '/'.$me."/".$file.".tmp"; 
if (file_exists($path)) { insert('cmds',array('type'=>'exe','mfrom'=>$me,'mdest'=>$to,'cmd'=>"write_msg|$me|$to|share|$file|system")); 
$ret['exe'][]="write_msg|$me|$to|share|$file|system"; } }

 function share_voice() 
 { global $db,$POST,$ret; 
 if (is_array($POST)) extract($POST); 
 $me = $_SESSION['user_data']['id']; 
 $path=xc_path('public/voice') . '/'.$file; 
 if (file_exists($path)) { insert('cmds',array('type'=>'exe','mfrom'=>$me,'mdest'=>$to,'cmd'=>"write_msg|$me|$to|share_voice|$file|system")); 
$ret['exe'][]="write_msg|$me|$to|share_voice|$file|system"; } }

function send_youtube() 
 { global $db,$POST,$ret; 
 if (is_array($POST)) extract($POST); 
 $me = $_SESSION['user_data']['id']; 
 
insert('cmds',array('type'=>'exe','mfrom'=>$me,'mdest'=>$to,'cmd'=>"send_youtube|$me|$to|youtube|$url|$imagen")); 
 $ret['exe'][]="send_youtube|$me|$to|youtube|$url|$imagen"; 
 }

function trasnf_msg(){
	 global $POST,$ret,$db; 
	 if (is_array($POST)) extract($POST); 
	 $me = $_SESSION['user_data']['id']; 
	 $mynick = $_SESSION['user_data']['user_nick']; 
	 $mymess = $this->get('user_mess'); 
	 if (($mymess-1000)<$mess) {$ret['exe'][]="hide_modal|transf"; $ret['exe'][]="myalert|Mensajes insuficientes para realizar transferencia..."; return; } $mess=intval($mess); $db->query("UPDATE users SET user_mess=user_mess+$mess WHERE id=".$user); $db->query("UPDATE users SET user_mess=user_mess-($mess+1000) WHERE id=".$me);
 insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>"write_msg|0|0|sys|*** <b>$mynick</b> transfiere <a>$mess</a> mensajes a <b>$nick</b>..."));  
 $ret['exe'][]="hide_modal|transf"; }

function deletefil() { 
global $db,$POST,$ret; 
if (is_array($POST)) extract($POST); 
$me = $_SESSION['user_data']['id']; 
$path=xc_path('public/files') . '/'.$me."/".$file.".tmp"; 
$qry=$db->query("DELETE FROM files WHERE file='$file'");
if (file_exists($path)) { @unlink($path); 
$ret['exe'][] = "file_delete|".$num; } 
}

function send_email()
 { global $db,$POST; 
 if (is_array($POST)) extract($POST); 
 $myself=$_SESSION['user_data']['id']; 
 $query2 = $db->query("SELECT * FROM users WHERE id='$myself'");
 while ($row=$query2->fetch_array(MYSQLI_ASSOC))
    {
    $mail = $row['user_email'];
    }
    insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>"user_email|$mail")); 
    $ret['exe'][]="user_email|$mail";
}

}
