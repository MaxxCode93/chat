<?php
function Send_Mail($to,$subject,$body,$host,$username,$password,$port,$secure)
{
require 'class.phpmailer.php';
require '../xc_include/config.php';
$query1 = $db->query("SELECT * FROM system WHERE item='site_name'");
$row = $query1->fetch_array(MYSQLI_ASSOC);
$site_name = $row['content'];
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
