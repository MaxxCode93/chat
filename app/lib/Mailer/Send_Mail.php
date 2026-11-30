<?php
function Send_Mail($to,$subject,$body,$host,$username,$password,$port,$secure)
{
require_once __DIR__ . '/class.phpmailer.php';
require_once XC_ROOT . '/app/config/config.php';

// config.php se carga desde una función, así que $db queda local de esta
// función; hay que declararlo o las consultas de aquí abajo petan con
// "Call to a member function query() on null".
global $db;

$query1 = $db->query("SELECT * FROM system WHERE item='site_name'");
$row = $query1 ? $query1->fetch_array(MYSQLI_ASSOC) : null;
$site_name = ($row['content'] ?? '') !== '' ? $row['content'] : 'CyberOne';
$from       = $username;
$mail       = new PHPMailer();
$mail->IsSMTP(true);            
$mail->IsHTML(true);
$mail->SMTPAuth   = true;                  
$mail->Host       = $host; 
$mail->Port       =  $port; 
$mail->SMTPSecure = $secure;                    
$mail->Username   = $username;  
$mail->Password   = $password;  
$mail->SetFrom($from, $site_name." Team");
$mail->AddReplyTo($from, $site_name." Team");
$mail->Subject    = $subject;
$mail->MsgHTML($body);
$address = $to;
$mail->AddAddress($address, $to);
$mail->Send();   
}
?>
