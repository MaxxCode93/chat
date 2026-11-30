<?php
namespace Server;

use function Server\Modules\getvar;
use function Server\Modules\insert;
use function Server\Modules\putvar;

// +------------------------------------------------------------------------+
// | Utilidades compartidas por todos los módulos.
// |
// | No son acciones del chat: son helpers que los módulos se llaman entre sí
// | (registro de actividad, envío de un mensaje al pasar por una sala, y el
// | intérprete de los comandos de barra tipo /kick, /ban, /mudo...).
// |
// | Antes vivían al final de app/controllers/ChatGateway.php, fuera de la
// | clase y en el namespace Server. Al repartir los métodos por módulos,
// | éstos quedaron en Server\Modules y las llamadas dejaban de resolverse
// | ("Call to undefined function Server\Modules\iscmd()"). Aquí siguen en el
// | mismo namespace de siempre, así que el código que las llama no cambia.
// +------------------------------------------------------------------------+

function thelog($f,$w){ 
$nw=date("d/m/y  h:i->");
$w="$nw $w \r\n";
$fh=fopen($f,"a+");
fwrite($fh,$w);
fclose($fh);
}

function sms_cmd($to, $sms, $cmd)
{
    global $db, $ret;
    $my = (string) $_SESSION['user_data']['user_nick'];
    $thumb = (string) $_SESSION['user_data']['user_thumb'];
    $group = (int) $_SESSION['user_data']['user_group'];
    $date = date('d-m-Y h:i a');
    // El texto ya fue descodificado; usar parámetros para que comillas,
    // barras y caracteres multibyte no cambien la consulta.
    $stmt = $db->prepare('INSERT INTO messages (de,para,thumb,us_group,message,date) VALUES (?,?,?,?,?,?)');
    if (!$stmt) {
        if ($cmd != 1) $ret['exe'][] = 'write_msg|0|0|sys|*** No se pudo enviar el mensaje.|system';
        return false;
    }
    $stmt->bind_param('sssiss', $my, $to, $thumb, $group, $sms, $date);
    $ok = $stmt->execute();
    $stmt->close();
    if (!$ok) {
        if ($cmd != 1) $ret['exe'][] = 'write_msg|0|0|sys|*** No se pudo enviar el mensaje.|system';
        return false;
    }
    if ($cmd != 1) {
        return $ret['exe'][] = 'write_msg|0|0|sys|*** Mensaje enviado correctamente...|system';
    }
    return true;
}

/** Descifra escape() del cliente: %XX son caracteres Latin-1, %uXXXX UTF-16. */
function chat_decode_escape(string $value): string
{
    return preg_replace_callback(
        '/%u(D[89AB][0-9A-F]{2})%u(D[CDEF][0-9A-F]{2})|%u([0-9A-F]{4})|%([0-9A-F]{2})/i',
        static function (array $m): string {
            if (($m[1] ?? '') !== '') {
                $point = 0x10000 + ((hexdec($m[1]) - 0xD800) << 10) + hexdec($m[2]) - 0xDC00;
            } elseif (($m[3] ?? '') !== '') {
                $point = hexdec($m[3]);
            } else {
                $point = hexdec($m[4]);
            }
            if ($point >= 0xD800 && $point <= 0xDFFF) {
                $point = 0xFFFD; // sustituto para un par UTF-16 incompleto
            }
            if ($point <= 0x7F) return chr($point);
            if ($point <= 0x7FF) return chr(0xC0 | ($point >> 6)) . chr(0x80 | ($point & 0x3F));
            if ($point <= 0xFFFF) return chr(0xE0 | ($point >> 12)) . chr(0x80 | (($point >> 6) & 0x3F)) . chr(0x80 | ($point & 0x3F));
            return chr(0xF0 | ($point >> 18)) . chr(0x80 | (($point >> 12) & 0x3F))
                . chr(0x80 | (($point >> 6) & 0x3F)) . chr(0x80 | ($point & 0x3F));
        },
        $value
    );
}

/** insert() heredado espera que el texto esté escapado para SQL. */
function chat_insert_command(int $from, int $to, string $command): mixed
{
    global $db;
    return insert('cmds', ['type' => 'exe', 'mfrom' => $from, 'mdest' => $to,
        'cmd' => $db->real_escape_string($command)]);
}

function iscmd($str)
 { global $ret,$db;
 $prv = intval($_SESSION['user_data']['user_priv']);
 // El mensaje viene de escape() en main.js. No convertir '+' en espacio ni
 // volver a descodificar después de escapar los argumentos para SQL.
 $str = chat_decode_escape((string) $str);
 if (!str_starts_with($str, '/')) return false;
 $bot= getvar('bot');
 $me = $_SESSION['user_data']['id']; 
 $my=$_SESSION['user_data']['user_nick'];
 $mySql=$db->real_escape_string((string) $my);
 $myg=$_SESSION['user_data']['user_group'];
 $myf=$_SESSION['user_data']['user_thumb'];
 if (substr($str,0,1) == '/') { 
 $pt = explode(" ",substr($str,1)); 
 $pt0= explode("/sms all",$str); 
 $cmd = array_shift($pt); 
 $command = explode(' ',trim($str));
 switch($cmd) { 
 case 'mudo': 
 if (($prv&255) != 255)  return false; 
 $time=(int) ($pt[0] ?? 0);
 $mudo=($time*60)+time(); 
 putvar('mudo',$mudo);
 if ($time>0) { 
 $ms="write_msg|0|0|sys|*** <b>".$_SESSION['user_data']['user_nick']."</b> deja muda la Sala Publica <b>".$time." minutos</b>...|system";
 thelog(xc_path('logs') . '/mudo.log',$_SESSION['user_data']['user_nick']." --> Mutea la sala Sala Publica por: --> $time minutos."); }
 else{ 
 $ms="write_msg|0|0|sys|*** <b>".$_SESSION['user_data']['user_nick']."</b> desmutea la <b>Sala Publica</b>...|system"; 
 thelog(xc_path('logs') . '/mudo.log',$_SESSION['user_data']['user_nick']." --> Desmutea la Sala Publica.");} 
 chat_insert_command(0, 0, $ms);
 return true; 
 break;
 case 'anuncio': 
 $sms=implode(" ",$pt); 
 if ($prv<=127)  return false; 
 $ms="write_msg|$me|0|anuncio|".$sms."|system|0|0|0|$bot";
 thelog(xc_path('logs') . '/anuncios.log',$_SESSION['user_data']['user_nick']." --> Anuncia via Anuncio: --> $sms");
 chat_insert_command(0, 0, $ms);
 return true; 
 break;
 case 'official': 
 $sms=implode(" ",$pt); 
 if (($prv&255)!= 255)  return false;  
 thelog(xc_path('logs') . '/anuncios.log',$_SESSION['user_data']['user_nick']." --> Anuncia via Oficial: --> $sms");
 $ms="write_msg|$me|0|oficial|".$sms."|system|0|0|0|$bot"; 
 chat_insert_command(0, 0, $ms);
 return true; 
 break;
 case 'bot': 
 $notice= "Estos son mis comandos y los del chat";
 if ($prv>= 127){
 $cmds= "<code>/bot</code> ----------> Te muestra la lista de comandos del bot <br><br><code>/chiste</code> ----------> Te envia un chiste  <br><br><code>/sms [usuario] [mensaje]</code> ----------> Le deja un mensaje a un usuario  <br><br><code>/sms all [mensaje]</code> ----------> Le deja un mensaje a todos los usuarios(Solo Webmaster) <br><br><code>/banner [nombre]</code> ----------> Muestra una imagen con una descripcion(Solo Webmaster y Administradores) <br><br><code>/oper [usuario] o [all] [mensaje]</code> ----------> Envia una notificacion global(No llega a usuarios sin privilegios) o a un usuario especifico(Cualquiera) <br><br><code>/anuncio [mensaje]</code> ----------> Envia un mensaje a la sala publica para todos los usuarios(Solo Administradores y Webmaster) <br><br><code>/official [mensaje]</code> ----------> Envia un mensaje a la sala publica para todos los usuarios(Solo Webmaster) <br><br><code>/kick [usuario] [motivo]</code> ----------> Expulsa a un usuario del chat <br><br><code>/ban [usuario] [motivo]</code> ----------> Banea a un usuario del chat <br><br><code>/unban [usuario]</code> ----------> Desbanea un usuario <br><br><code>/mudo [tiempo]</code> ----------> Pone muda la sala publica <br>";
}else {
$cmds= "<code>/bot</code> ----------> Te muestra la lista de comandos del bot <br><br><code>/chiste</code> ----------> Te envia un chiste  <br><br><code>/sms [usuario] [mensaje]</code> ----------> Le deja un mensaje a un usuario  <br><br><code>/kick [usuario] [motivo]</code> ----------> Expulsa a un usuario del chat(Solo Operadores)  <br><br><code>/ban [usuario] [motivo]</code> ----------> Banea a un usuario del chat(Solo Operadores)  <br><br><code>/unban [usuario]</code> ----------> Desbanea un usuario(Solo Operadores) <br>";
}
 $ret['exe'][] = "write_msg|0|0|bot|".$cmds."|system|0|0|$notice|$bot";
 return true; 
 break;
 case 'chiste':
 $get_chiste= $db->query("SELECT * FROM chistes ORDER BY RAND() LIMIT 1"); 
 $fila_chiste = $get_chiste->fetch_array(MYSQLI_ASSOC);
 $chiste =  $fila_chiste['chiste'];
 $ms="write_msg|0|0|chiste|".$chiste."|system|0|0|0|$bot"; 
 chat_insert_command(0, 0, $ms);
 return true; 
 break;
 case 'sms':
 $to_user = $command[1] ?? '';
 $toUserSql = $db->real_escape_string($to_user);
 $msg = str_replace("/sms {$to_user}", '', $str);
 $the_mess=implode(" ",$pt0); 
 $chk_us= $db->query("SELECT * FROM users WHERE user_nick='$toUserSql'");
 if($prv<=254 && $to_user=="all") return true;
 if($to_user==$my) {
$ret['exe'][] ="write_msg|0|0|sys|*** No te puedes enviar un mensaje tu mismo...|system";
 return true; 
 }
 if($chk_us->num_rows<=0 && $to_user!="all") {
$ret['exe'][] ="write_msg|0|0|sys|*** No existe el usuario...|system";
 return true; 
 }
 if($to_user=="all" && $prv==255){
 $todos=array();
 $get_all= $db->query("SELECT user_nick FROM users WHERE user_nick!='$mySql'");
 while ($t=$get_all->fetch_array(MYSQLI_ASSOC)) { 
 $todos[] = $t['user_nick'];
   } 
   foreach($todos as $user){
   sms_cmd($user,$the_mess,1);
	}
  $ret['exe'][] ="write_msg|0|0|sys|*** Mensaje enviado correctamente...|system";
 }else{
 sms_cmd($to_user,$msg,0);
 }
 return true; 
 break;
 case 'oper':
 $unick = $command[1] ?? '';
 $unickSql = $db->real_escape_string($unick);
 $mess= str_replace("/oper {$unick}", '', $str);
 if($prv==0) return true; 
$chk_us= $db->query("SELECT * FROM users WHERE user_nick='$unickSql'");
 if($myg<=10) return true;
 if($myg<=10 && $unick=="all") return true;
 if($unick==$my) return true; 
 if($chk_us->num_rows<=0 && $unick!="all") {
 $ret['exe'][] ="write_msg|0|0|sys|*** No existe el usuario...|system";
 return true; 
 }
 
 if($unick=="all" && $myg>=11){
 $ops=array();
 $get_ops= $db->query("SELECT id FROM users WHERE user_group>=11 AND user_nick!='$mySql'");
 while ($top=$get_ops->fetch_array(MYSQLI_ASSOC)) { 
 $ops[] = $top['id'];
   } 
   foreach($ops as $op){
   $ms = "oper_noti|$my|$myf|$mess";
   chat_insert_command(0, (int) $op, $ms);
	}
   $ret['exe'][] ="write_msg|0|0|sys|*** Mensaje enviado correctamente...|system";
 }else{
 $qryi = $chk_us->fetch_array(MYSQLI_ASSOC);
 $id = (int) ($qryi['id'] ?? 0);
 $ms = "oper_noti|$my|$myf|$mess";
 chat_insert_command(0, $id, $ms);
 $ret['exe'][] ="write_msg|0|0|sys|*** Mensaje enviado correctamente...|system";
 }
 return true; 
 break;
 case 'kick':
 $unick = $command[1] ?? '';
 $unickSql = $db->real_escape_string($unick);
 $mess= str_replace("/kick {$unick}", '', $str);
 if($mess=='') $mess="No molestes a los demas...";
 if($prv<=2) return true; 
$chk_us= $db->query("SELECT * FROM users WHERE user_nick='$unickSql' AND user_online=1");
 if($unick==$my) return true;
 if(!$chk_us || $chk_us->num_rows<=0) {
 $ret['exe'][] ="write_msg|0|0|sys|*** Nombre de usuario incorrecto o esta offline...|system";
 return true;
 }
 $kus=$chk_us->fetch_array(MYSQLI_ASSOC);
 $id= $kus['id'];
 $ret['exe'][]  = "kick|$id|0|$mess";
 return true; 
 break;
 case 'ban':
 $unick = $command[1] ?? '';
 $unickSql = $db->real_escape_string($unick);
 $mess= str_replace("/ban {$unick}", '', $str);
 if($mess=='') $mess="No molestes a los demas...";
 if($prv<=2) return true; 
$chk_ban= $db->query("SELECT * FROM ip_ban WHERE user='$unickSql'");
if($chk_ban->num_rows>0) {
 $ret['exe'][] ="write_msg|0|0|sys|*** Ya esta baneado...|system";
 return true;
 }
$chk_us= $db->query("SELECT * FROM users WHERE user_nick='$unickSql' AND user_online=1");
 if($unick==$my) return true;
 if(!$chk_us || $chk_us->num_rows<=0) {
 $ret['exe'][] ="write_msg|0|0|sys|*** Nombre de usuario incorrecto o esta offline...|system";
 return true;
 }
 $kus=$chk_us->fetch_array(MYSQLI_ASSOC);
 $id= $kus['id'];
 $ret['exe'][]  = "kick|$id|1|$mess";
 return true; 
 break;
 case 'unban':
 $usrnick = $command[1] ?? '';
 $usrnickSql = $db->real_escape_string($usrnick);
 if($prv<=2) return true; 
 $chk_uban= $db->query("SELECT * FROM users WHERE user_nick='$usrnickSql'");
 if($usrnick==$my) return true;
 if(!$chk_uban || $chk_uban->num_rows<=0) {
 $ret['exe'][] ="write_msg|0|0|sys|*** Nombre de usuario incorrecto...|system";
 return true;
 }
 $chk_ban= $db->query("SELECT * FROM ip_ban WHERE user='$usrnickSql'");
if($chk_ban->num_rows<=0) {
 $ret['exe'][] ="write_msg|0|0|sys|*** Este usuario no esta baneado...|system";
 return true;
 }
 if (($prv&8)!=8) { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
 return; } 
 $sql="DELETE FROM ip_ban WHERE user='$usrnickSql'";
$query=$db->query($sql); 
if ($query) { return $ret['exe'][] ="write_msg|0|0|sys|*** Usuario desbaneado...|system";
} else { $ret['exe'][] ="write_msg|0|0|sys|*** Error desbaneado...|system";}
 return true; 
 break;
 case 'banner': 
 if ($prv<=126) return false;  
 $foto = (string) (array_shift($pt) ?? '');
 $fotoSql = $db->real_escape_string($foto);
 $get_banners= $db->query("SELECT * FROM banners WHERE name='$fotoSql'");
 $get_banner = $get_banners ? $get_banners->fetch_array(MYSQLI_ASSOC) : null;
 if (!$get_banner) return true;
 $name=  $get_banner['name_real'];
 $info =  $get_banner['info'];
 $url = implode(" ",$pt); 
 $exist = file_exists(xc_path('public/banners') . '/'.$name); 
 if ($exist) { 
  if($name==''){
  return false;
  }
  if ($url=='') 
$ms="write_msg|$me|0|banner|$name|system|0|0|$info|$bot"; 
else $ms="write_msg|$me|0|banner|$name|system|$url|0|$info|$bot"; 
chat_insert_command(0, 0, $ms);
 return true;
 }else{return true; 
 } 
 break;
default: 
if (($prv&255)==255){ 
$ret['exe'][] = "write_msg|0|0|cmdnotfound|0|0|0|0|0|$bot"; 
return true;
}
else {
	$ret['debug']=$cmd; return true;
	}
}
} 
return false; 
}
