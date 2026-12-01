<?php
namespace Server\Modules;

// +------------------------------------------------------------------+
// | Módulo: Autenticacion
// | Extraído de app/controllers/ChatGateway.php sin cambios de lógica.
// | Los métodos siguen leyendo $db, $ret, $POST y $now del ámbito
// | global porque así estaba y el comportamiento no debe cambiar.
// +------------------------------------------------------------------+

trait Autenticacion
{
 function start(){ global $db,$ret,$now;
 // Los valores viajan como datos JSON, no interpolados en las órdenes
 // separadas por «|»: los nombres configurados pueden contener ese carácter.
 // Se conserva la orden histórica para los clientes anteriores.
 $ret['act']['stats']['site_name'] = getvar('site_name');
 $ret['act']['stats']['site_info'] = getvar('info');
 $ret['exe'][]="insert_sname|site_name|info";
$rating = array();
$landingRating = array();
$qry = $db->query("SELECT * FROM users ORDER BY user_mess DESC LIMIT 0,5");
while($row=$qry->fetch_array(MYSQLI_ASSOC)){
array_push($rating,getdata($row,array('user_nick','user_thumb','user_mess')));
$landingRating[] = array('nick' => (string) $row['user_nick'], 'count' => (int) $row['user_mess']); }
$ret['act']['stats']['rating'] = $rating;
$ret['act']['stats']['landing_rating'] = $landingRating;
$staff = array();
$landingStaff = array();
$qry = $db->query("SELECT * FROM users WHERE user_group>=11 AND user_online='1' ORDER BY user_priv DESC");
while($row=$qry->fetch_array(MYSQLI_ASSOC)){
array_push($staff,getdata($row,array('user_nick','user_thumb')));
$landingStaff[] = array('nick' => (string) $row['user_nick']); }
$ret['act']['stats']['staff'] = $staff;
$ret['act']['stats']['landing_staff'] = $landingStaff;
$onlines = $db->query("SELECT * FROM users WHERE user_online='1'"); 
$ret['act']['stats']['online'] = $onlines->num_rows;
$stats = $db->query("SELECT * FROM visitas ORDER BY id DESC limit 0,7"); 
$visitas=array(); 
$max=array(); 
$c=0; 
$ds=array('Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'); 
while($stat=$stats->fetch_array(MYSQLI_ASSOC)) {
 if ($c==0) $visitas['Hoy'] = $stat['visitas']; 
elseif ($c==1) $visitas['Ayer'] = $stat['visitas']; 
else $visitas[$ds[date('w',$now-$c*60*60*24)]." ".date('d',$now-$c*60*60*24)] = $stat['visitas']; 
$max[]=$stat['max']; 
$c++; } 
$ret['act']['stats']['visitas'] = array_reverse($visitas); 
$ret['act']['stats']['max'] = array_reverse($max); 
$users = $db->query("SELECT * FROM users"); 
$ret['act']['stats']['total'] = $users->num_rows; 
$masculino = $db->query("SELECT * FROM users WHERE user_sexo='m'"); 
$ret['act']['stats']['masculino'] = $masculino->num_rows; 
$get_media = $db->query("SELECT * FROM config");
// config tiene una sola fila, pero puede no existir (base recién creada sin
// pasar por el instalador). fetch_array() devuelve false y leer una clave
// sobre false es un warning en PHP 8; con los valores por defecto el chat
// funciona igual en vez de llenar el log.
$row_m = ($get_media ? $get_media->fetch_array(MYSQLI_ASSOC) : null) ?: array();
$ret['act']['media']['fotos'] = $row_m['fotos'] ?? 1;
$ret['act']['media']['audio'] = $row_m['audio'] ?? 1;
$ret['act']['media']['ytb']   = $row_m['ytb']   ?? 0; 
$ret['exe'][] = "start_complete";
 }

function login()
{
global $db,$ret,$POST,$POST_RAW,$now;
if (is_array($POST)) extract($POST, EXTR_SKIP);
// El gateway conserva la entrada original junto a la versión escapada: la
// consulta preparada y password_verify no deben recibir texto SQL escapado.
$rawNick = isset($POST_RAW['user_nick']) && is_string($POST_RAW['user_nick']) ? $POST_RAW['user_nick'] : (string) ($user_nick ?? '');
$rawPass = isset($POST_RAW['user_passw']) && is_string($POST_RAW['user_passw']) ? $POST_RAW['user_passw'] : (string) ($user_passw ?? '');
$browsers = array('OPR'			=> 'Opera', 'Flock'			=> 'Flock', 'Edge'			=> 'Spartan', 'Chrome'		=> 'Google Chrome', 'Opera.*?Version'	=> 'Opera', 'Opera'			=> 'Opera', 'MSIE'			=> 'Internet Explorer', 'Internet Explorer'	=> 'Internet Explorer', 'Trident.* rv'	=> 'Internet Explorer', 'Shiira'		=> 'Shiira', 'Firefox'		=> 'Firefox', 'Chimera'		=> 'Chimera', 'Phoenix'		=> 'Phoenix', 'Firebird'		=> 'Firebird', 'Camino'		=> 'Camino', 'Netscape'		=> 'Netscape', 'OmniWeb'		=> 'OmniWeb', 'Safari'		=> 'Safari', 'Mozilla'		=> 'Mozilla', 'Konqueror'		=> 'Konqueror', 'icab'			=> 'iCab', 'Lynx'			=> 'Lynx', 'Links'			=> 'Links', 'hotjava'		=> 'HotJava', 'amaya'			=> 'Amaya', 'IBrowse'		=> 'IBrowse', 'Maxthon'		=> 'Maxthon', 'Ubuntu'		=> 'Ubuntu Web Browser'); $platforms = array('windows nt 10.0'	=> 'Windows 10', 'windows nt 6.3'	=> 'Windows 8.1', 'windows nt 6.2'	=> 'Windows 8', 'windows nt 6.1'	=> 'Windows 7', 'windows nt 6.0'	=> 'Windows Vista', 'windows nt 5.2'	=> 'Windows 2003', 'windows nt 5.1'	=> 'Windows XP', 'windows nt 5.0'	=> 'Windows 2000', 'windows nt 4.0'	=> 'Windows NT 4.0', 'winnt4.0'			=> 'Windows NT 4.0', 'winnt 4.0'			=> 'Windows NT', 'winnt'				=> 'Windows NT', 'windows 98'		=> 'Windows 98', 'win98'				=> 'Windows 98', 'windows 95'		=> 'Windows 95', 'win95'				=> 'Windows 95', 'windows phone'			=> 'Windows Phone', 'windows'			=> 'Unknown Windows OS', 'android'			=> 'Android', 'blackberry'		=> 'BlackBerry', 'iphone'			=> 'iOS', 'ipad'				=> 'iOS', 'ipod'				=> 'iOS', 'os x'				=> 'Mac OS X', 'ppc mac'			=> 'Power PC Mac', 'freebsd'			=> 'FreeBSD', 'ppc'				=> 'Macintosh', 'linux'				=> 'Linux', 'debian'			=> 'Debian', 'sunos'				=> 'Sun Solaris', 'beos'				=> 'BeOS', 'apachebench'		=> 'ApacheBench', 'aix'				=> 'AIX', 'irix'				=> 'Irix', 'osf'				=> 'DEC OSF', 'hp-ux'				=> 'HP-UX', 'netbsd'			=> 'NetBSD', 'bsdi'				=> 'BSDi', 'openbsd'			=> 'OpenBSD', 'gnu'				=> 'GNU/Linux', 'unix'				=> 'Unknown Unix OS', 'symbian' 			=> 'Symbian OS'); $browser = null; $platform = null; if (isset($_SERVER['HTTP_USER_AGENT'])) {$agent = trim($_SERVER['HTTP_USER_AGENT']); foreach ($browsers as $key => $val) {if (preg_match('|'.$key.'.*?([0-9\.]+)|i', $agent, $match)) {$browser = $val; break; } } foreach ($platforms as $key => $val) {if (preg_match('|'.preg_quote($key).'|i', $agent)) {$platform = $val; break; } } } 
$ret['debug'] = $platform; 
// Sentencia preparada: $user_nick viene del formulario de login y aquí se
// decide si la contraseña coincide. Interpolar aquí era el punto más
// delicado del chat.
$stmtLogin = $db->prepare("SELECT * FROM users WHERE user_nick=? LIMIT 1");
$exist = false;
if ($stmtLogin) {
    $stmtLogin->bind_param('s', $rawNick);
    $stmtLogin->execute();
    $exist = $stmtLogin->get_result();
}
 if ($exist && ($user=$exist->fetch_array(MYSQLI_ASSOC))){
 // Versiones anteriores podían hashear la contraseña ya escapada. Si coincide
 // sólo así, conservar el acceso y migrarla al valor original al entrar.
 $legacyEscaped = !xc_verify($rawPass, (string)$user['user_passw'])
     && $rawPass !== (string) ($user_passw ?? '')
     && xc_verify((string) $user_passw, (string)$user['user_passw']);
 if ($legacyEscaped || xc_verify($rawPass, (string)$user['user_passw'])) {
 // Migración transparente: hashes antiguos y contraseñas escapadas se actualizan.
 if ($legacyEscaped || xc_needs_rehash((string)$user['user_passw'])) {
     $nuevoHash = xc_hash($rawPass);
     $stmtRehash = $db->prepare("UPDATE users SET user_passw=? WHERE id=?");
     if ($stmtRehash) { $stmtRehash->bind_param('si', $nuevoHash, $user['id']); $stmtRehash->execute(); $stmtRehash->close(); $user['user_passw'] = $nuevoHash; }
 }
 // Evita fijacion de sesion al autenticarse
 session_regenerate_id(true);
 // Los métodos de info pasaron a este trait; usar el objeto chat que los contiene.
 $info=$this; $dataip=$info->dataip();
 if ($user['user_priv']==0){ $ips=''; 
 foreach ($dataip as $ip){ if ($ip !== '0') $ips.=" OR ip LIKE '%".$ip."%'"; }
 $qry=$db->query("SELECT * FROM ip_ban WHERE user='".$user_nick."' ".$ips);
 if ($dan=$qry->fetch_array(MYSQLI_ASSOC)){ unset($user); 
 return $ret['exe'][]="log_error|2"; } 
 } 
 $sql2 = $db->query("SELECT * FROM config");
while ($r2=$sql2->fetch_array(MYSQLI_ASSOC)){
$reg_m=$r2["reg_mail"];
break;
}
if($reg_m==1 ){ 
$sql1 = $db->query("SELECT * FROM users WHERE user_nick='$user_nick'");
while ($r=$sql1->fetch_array(MYSQLI_ASSOC)){ 
$estatus=$r["estatus"];
break;
}
if($estatus==0 ){
return $ret['exe'][]="log_error|3"; 
}
}
 $newr = array( '883848' => 225, '223823' => 108 ); 
 if (isset($newr[$user['user_nick']])) { $cou = $newr[$user['user_nick']]; }
 else{ $cou = $info->getcou($info->getip()); } $db->query("UPDATE users SET user_last=$now, user_ip='".$dataip[0]."', user_status='1', user_online='1', user_cou='".$cou."' WHERE id=".$user['id']); }
 else{ unset($user); return $ret['exe'][]="log_error|1"; } }
 else{ unset($user); return $ret['exe'][]="log_error|0"; } 
 if (isset($user)){ $user['user_status']=1; $user['user_online']=1; $user['user_ip']=$dataip[0]; 
 $_SESSION['user_data'] = $user; 
$user_s=$user_nick; 
$sql11 = $db->query("SELECT * FROM users WHERE user_nick='$user_s'");
///////////////////////////////////////////// Cambios pal panel admin
while ($row=$sql11->fetch_array(MYSQLI_ASSOC)){ 
$get_id=$row["id"];
$get_nick=$row["user_nick"];
$get_sexo=$row["user_sexo"];
$get_age=$row["user_age"];
$get_thumb=$row["user_thumb"];
$get_group=$row["user_group"];
$get_start=$row["user_start"];
$get_status=$row["user_status"];
$get_ip=$row["user_ip"];
$get_mess=$row["user_mess"];
$get_priv=$row["user_priv"];
$get_mudo=$row["mudo"];
$get_cou=$row["user_cou"];
$get_pass=$row["user_passw"];
$get_acp=$row["acp"];
break;
}
if($get_acp == 1 && $get_priv == 255){
$_SESSION['user_adm']['adm']= 1; 
$_SESSION['user_adm']['id']= $get_id;
$_SESSION['user_adm']['nick']= $get_nick; 
$_SESSION['user_adm']['pass']= $get_pass; 
}else{
$_SESSION['user_adm']['id']= null; 
$_SESSION['user_adm']['adm']= null; 
$_SESSION['user_adm']['nick']= null; 
$_SESSION['user_adm']['pass']= null; 
}
//////////////////////////////////////////////
 $_SESSION['sess'] = $_POST['sess']; 
 $enter = getdata($user,array('id','user_nick','user_sexo','user_age','user_thumb','user_group','user_start','user_status','user_ip','user_mess','user_priv','mudo')); 
 $enter.="|".$cou."|".$user['firma']."|".$browser."|".$platform."|".$user['user_friends'];
 $onlines = $db->query("SELECT * FROM users WHERE user_online='1' ORDER BY user_group DESC, user_nick ASC");
while ($us=$onlines->fetch_array(MYSQLI_ASSOC)) { 
if($us['id']!=$user['id']) $ret['exe'][] = "online|".getdata($us,array('id','user_nick','user_sexo','user_age','user_thumb','user_group','user_start','user_status','user_ip','user_mess','user_priv','mudo','user_cou','user_friends')); } 
$last_server = insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>"enter|$enter")); 
// La tabla visitas no se escribía en ningún sitio: los datos de "Hoy",
// "Ayer" y el histórico del panel salían siempre vacíos porque nunca había
// una fila que leer. Se registra aquí el acceso del día con un upsert
// (fecha es UNIQUE desde la Fase 2).
$day = date('Y-m-d');
$stmtVisit = $db->prepare(
    "INSERT INTO visitas (act, stats, max, total, visitas, fecha) VALUES ('', '', 0, 1, 1, ?) "
    . "ON DUPLICATE KEY UPDATE visitas = visitas + 1, total = total + 1, max = GREATEST(max, visitas + 1)"
);
$stmtVisit->bind_param('s', $day);
$stmtVisit->execute();
$stmtVisit->close();
$visit = $db->query("SELECT * FROM visitas WHERE fecha = '".$db->real_escape_string($day)."'"); 
 
$ret['exe'][]="signin|$enter"; 
$ret['exe'][]="chk_sol_a"; 
$ret['exe'][]="chk_m_ami"; 
$ret['exe'][]="updateChat";
$ret['exe'][]="topic|".getvar('topic');
 myfiles($user['id']); $bloqueados = $db->query("SELECT * FROM blokings WHERE user=".$user['id']); 
 while ($bloking=$bloqueados->fetch_array(MYSQLI_ASSOC)) { $ret['exe'][] = "bloquear|".$bloking['bloking']; } $ret['svr']=$last_server; } }

function signup(){ global $db,$conn,$ret,$POST,$POST_RAW;
 if (is_array($POST)) extract($POST);
 $rawNick = isset($POST_RAW['user_nick']) && is_string($POST_RAW['user_nick']) ? $POST_RAW['user_nick'] : (string) ($user_nick ?? '');
 $rawEmail = isset($POST_RAW['user_email']) && is_string($POST_RAW['user_email']) ? $POST_RAW['user_email'] : (string) ($user_email ?? '');
 $rawPass = isset($POST_RAW['user_passw']) && is_string($POST_RAW['user_passw']) ? $POST_RAW['user_passw'] : (string) ($user_passw ?? '');
 $rawPassRepeat = isset($POST_RAW['user_passw_reper']) && is_string($POST_RAW['user_passw_reper']) ? $POST_RAW['user_passw_reper'] : (string) ($user_passw_reper ?? '');
// Igual que en login: las sentencias preparadas reciben los valores originales.
$stmtNick = $db->prepare("SELECT id FROM users WHERE user_nick=? LIMIT 1");
$exist = false;
if ($stmtNick) {
    $stmtNick->bind_param('s', $rawNick);
    $stmtNick->execute();
    $exist = $stmtNick->get_result();
}
 if ($exist && $exist->num_rows>0){ $ret['exe'][] = "signup|1|El usuario ya existe..."; 
 return; }
 $stmtMail = $db->prepare("SELECT id FROM users WHERE user_email=? LIMIT 1");
 $exist_email = false;
 if ($stmtMail) {
     $stmtMail->bind_param('s', $rawEmail);
     $stmtMail->execute();
     $exist_email = $stmtMail->get_result();
 }
 
 if ($exist_email && $exist_email->num_rows>0){ $ret['exe'][] = "signup|1|El email ya esta en uso..."; 
 return; } 
 if (strlen($rawPass)<6 || strlen($rawPassRepeat)<6) { $ret['exe'][] = "signup|1|La contrase&ntilde;a debe contener 6 caracteres minimo...";
 return; }
 if (strlen($rawPass)>72 || strpos($rawPass, "\0") !== false) { $ret['exe'][] = "signup|1|La contrase&ntilde;a no es valida...";
 return; }
 if ($rawPass!=$rawPassRepeat){ $ret['exe'][] = "signup|1|Las contrase&ntilde;as no coinciden...";
 return; } 
 if ($user_sexo=='?'){ $ret['exe'][] = "signup|1|Seleccione un sexo..."; 
 return; } 
 if (trim($user_nick)=='') { $ret['exe'][] = "signup|1|Disculpe introdusca un nombre de usuario..."; 
 return; } 
 if (strlen($user_nick)<3){ $ret['exe'][] = "signup|1|El nombre tiene que contener 3 caracteres o mas..."; 
 return; } 
 $info=$this;
 $dataip=$info->dataip(); 
 $ips=''; 
 foreach ($dataip as $ip){
 if ($ip !== '0') $ips.=" OR ip LIKE '%".$ip."%'";
 } 
 $qry=$db->query("SELECT * FROM ip_ban WHERE user='".$user_nick."' ".$ips);
  if ($qry->num_rows>0){ 
  $ret['exe'][] = "signup|1|Estas baneado del servidor...";
 return; 
 }
 $user_thumb="default.png";
 $activation=bin2hex(random_bytes(16));
 // El esquema usa modo estricto: firma no tiene valor por defecto y la
 // fecha debe caber en user_register (19 caracteres).
 $new = array( 'user_nick' => $user_nick, 'user_passw' => xc_hash($rawPass), 'user_sexo' => $user_sexo, 'user_email' => $user_email, 'user_age' => $user_age, 'user_thumb' => $user_thumb, 'firma' => '', 'user_register' => date("d-m-Y H:i:s"), 'user_ip' => $dataip[0], 'code' => $activation );
 $user = insert('users',$new);  
//busca registro por email
 $sql2 = $db->query("SELECT * FROM config");
 while ($r2=$sql2->fetch_array(MYSQLI_ASSOC)){ 
$reg_m=$r2["reg_mail"];
 break;
}
//Si hay registro por email envia correo
 if($reg_m==1 ){ 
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
 $query1 = $db->query("SELECT code FROM mail_templates WHERE name='register'");
 while ($row = $query1->fetch_array(MYSQLI_ASSOC)) {
    $code = $row['code'];
 }
 $to=$user_email;
 $subject="Verificacion de Email";
 $site_url = $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME'];
$site_url = xc_url('activar/');
$site_url = preg_replace('/server.php/', '', $site_url);
if (!empty($_SERVER['HTTPS'])) {
    $site_url = 'https://' . $site_url;
} else {
    $site_url = 'http://' . $site_url;
}
$link =$site_url.$activation;
 $body = $body->html;
 $body= $code;
 $body = str_replace('{var_site_name}', $site_name, $body);
 $body = str_replace('{var_varification_link}', $link, $body);
Send_Mail($to,$subject,$body,$host,$username,$password,$port,$secure,$site_name);
 }
$sql2 = $db->query("SELECT * FROM config");
while ($r2=$sql2->fetch_array(MYSQLI_ASSOC)) {
$reg_m=$r2["reg_mail"];
break;
}
if($reg_m==1 ){ 
 if ($user) { $ret['exe'][] = "signup|4"; }
  else{ $ret['exe'][] = "signup|1|Disculpe ha ocurrido un error..."; }
  }else{
	if ($user) { $ret['exe'][] = "signup|0"; }
  else{ $ret['exe'][] = "signup|1|Disculpe ha ocurrido un error..."; }  
  }
  }

function bye()
{ global $db,$POST,$ret; 
if (is_array($POST)) extract($POST); 
$myself = (isset($_SESSION['user_data']))?$_SESSION['user_data']['id']:0; 
if ($myself==0) return; 
insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>"bye|$myself|$motivo")); 
$db->query("UPDATE users SET user_status='2', user_online='0' WHERE id=".$myself); 
if ($motivo!=3) $ret['exe'][]="bye|$myself|$motivo";
// Vaciar toda la identidad y rotar el id invalida la sesión autenticada.
// Se conserva sólo el token CSRF de la pestaña para poder iniciar sesión de
// nuevo sin recargar, incluso si «bye» y «login» llegan en la misma cola.
$csrf = $_SESSION['xc_csrf'] ?? null;
$_SESSION = [];
if (is_string($csrf) && $csrf !== '') $_SESSION['xc_csrf'] = $csrf;
session_regenerate_id(true);
}

function matate()
{ global $db,$POST; 
if (is_array($POST)) extract($POST); 
$myself = $_SESSION['user_data']['id']; 
insert('cmds',array('type'=>'exe','mfrom'=>$myself,'mdest'=>$to,'cmd'=>"matate|$to|$myself")); }

function nopv()
{ global $db,$POST; 
if (is_array($POST)) extract($POST); 
$myself = $_SESSION['user_data']['id']; 
insert('cmds',array('type'=>'exe','mfrom'=>$myself,'mdest'=>$to,'cmd'=>"nopv_acept|$to|$myself")); }

function getip(){
$ii='0.0.0.0';
foreach (['REMOTE_ADDR', 'HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP'] as $key) {
    $value = $_SERVER[$key] ?? getenv($key);
    if (is_string($value) && $value !== '') { $ii = $value; break; }
}
return $ii;
}

function dataip($mip=''){
// No aceptar remote_ip del formulario: el cliente podría suplantar su IP y
// esquivar un baneo. Los valores usados en SQL se validan como IP reales.
$a=array("HTTP_CLIENT_IP","HTTP_X_FORWARDED_FOR","REMOTE_ADDR");
$r=array();
if ($mip=='') {
    foreach ($a as $key) {
        $m = $_SERVER[$key] ?? getenv($key);
        if (!is_string($m) || $m === '') continue;
        foreach (explode(',', $m) as $kk) {
            $kk = trim($kk);
            if (filter_var($kk, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) $r[] = dechex(ip2long($kk));
            elseif (filter_var($kk, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) $r[] = $kk;
        }
    }
} elseif (filter_var($mip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
    $r[] = dechex(ip2long($mip));
} elseif (filter_var($mip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
    $r[] = $mip;
}
return $r !== [] ? $r : ['0'];
}

function getcou($w='')
{
    // GeoIP.dat es opcional y no se distribuye con el repositorio. Si falta,
    // usar país desconocido en vez de impedir el login de toda la instalación.
    $file = XC_ROOT . '/storage/public/geoip/GeoIP.dat';
    if (!is_readable($file)) {
        return 0;
    }
    require_once XC_ROOT . '/app/lib/GeoIP.php';
    $theip = ($w != '') ? $w : $this->getip();
    $gi = geoip_open($file, 0);
    $country = geoip_country_id_by_addr($gi, $theip);
    geoip_close($gi);
    return $country;
}

}
