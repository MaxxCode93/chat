<?php
namespace Server;

use App;

require_once __DIR__ . '/../bootstrap.php';

// +----------------------------------------------------------------------+
// | Endurecimiento previo a cualquier salida                              |
// | - Errores al log, nunca al navegador                                 |
// | - MySQLi sin excepciones fatales (un error SQL ya no mata la petición)|
// | - Sesión con cookie HttpOnly / SameSite                              |
// +----------------------------------------------------------------------+
require_once XC_ROOT . '/app/lib/Security.php';

$ret=array(); 
include XC_ROOT . "/app/config/config.php"; 

// ----------------------------------------------------------------------
// Lista blanca de acciones.
// Solo estos métodos del objeto chat pueden invocarse desde el cliente.
// Cualquier otra acción (incluidos métodos internos como insert, get,
// querystr, getvar...) se descarta: antes bastaba con enviar
// act=insert&... para invocar cualquier método de la clase.
// ----------------------------------------------------------------------
const ACCIONES_PUBLICAS = [
    'start', 'login', 'signup', 'message', 'bwords', 'rpass', 'rcode',
    'send_sms', 'enviar_mensaje', 'viewsms', 'del_sms', 'seeall',
    'ver_sol_amigos', 'mis_amigos', 'frds', 'amigos', 'add_amigo',
    'del_amigo', 'acept_a', 'decline_a', 'chk_sol_a', 'mi_staff',
    'send_email', 'write', 'bye', 'changedata', 'find', 'kill', 'save',
    'del_foto', 'adm_del_foto', 'mute', 'chgpassw', 'rating', 'nopv',
    'matate', 'bloquear', 'desbloquear', 'viewban', 'uban', 'topic',
    'share', 'share_voice', 'send_youtube', 'trasnf_msg', 'deletefil',
];

// Acciones que un usuario anónimo (sin sesión) puede llamar.
const ACCIONES_ANONIMAS = ['start', 'login', 'signup', 'bwords', 'rpass', 'rcode'];


/**
 * handle() — punto de entrada del chat (antiguo server.php).
 * El protocolo con el cliente no cambia: POST data=act=...&...
 */
/**
 * Envuelve la ejecución del gateway.
 *
 * Con display_errors a 0 (ver app/lib/Security.php), cualquier excepción
 * no capturada dejaba un 500 con el cuerpo vacío: el cliente se quedaba
 * con "xconect: Off" y en la consola sólo aparecía un 500 sin explicación.
 * Aquí se registra el error completo en storage/logs/php-error.log y se
 * devuelve un JSON válido con la forma que el cliente ya entiende, para que
 * la sesión no se rompa y el fallo quede localizable.
 */
function handle(): void
{
    try {
        handle_interno();
    } catch (Throwable $e) {
        error_log(sprintf(
            '[CyberOne] chat: %s: %s en %s:%d',
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));

        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        echo json_encode([
            'exe' => ['write_msg|0|0|sys|Ha ocurrido un error en el chat. Recarga la página.|system'],
            'errors' => 1,
        ]);
    }
}

function handle_interno(): void
{
    // ----------------------------------------------------------------------
    // Estas tres variables las define app/config/config.php en ámbito GLOBAL
    // ($ret, $db, $now). Hasta la Fase 1, el gateway era un script que se
    // incluía directamente y las veía por estar en el mismo ámbito. Al
    // convertirlo en función, dejaron de estar a la vista: PHP las creaba
    // como null y `$db->query(...)` lanzaba
    //   "Call to a member function query() on null"
    // que es el 500 que se veía en la consola del navegador.
    //
    // $POST también: es donde se publica el comando actual para que los
    // métodos del chat lo lean con extract($POST). Sin el global, las
    // asignaciones de abajo creaban una copia local y los métodos seguían
    // viendo null.
    // ----------------------------------------------------------------------
    global $ret, $db, $now, $POST;

    $data = isset($_POST['data']) ? (string) $_POST['data'] : '';

    // El cliente (assets/js/ajax.js::cmd.send) construye el payload con
    // '\r\n' y lo pasa por encodeURI(). encodeURI NO escapa \r ni \n, así
    // que al servidor llegan como saltos de línea reales, no como el texto
    // "%0D%0A". Buscar el literal, como se hacía antes, devolvía un único
    // trozo con todo el payload mezclado:
    //   'login\r\nuser_nick=ana&user_passw=x'
    // y parse_str dejaba act="login\r\nuser_nick=ana" — el login no
    // funcionaba y los parámetros se perdían.
    //
    // Se aceptan las tres formas para no depender de cómo escape el cliente.
    $data = str_replace(array('%0D%0A', '\r\n', '\n'), "\n", $data);
    $prts = explode("\n", $data); 
    $chat = new chat; 
    $haySesion = isset($_SESSION['user_data']['id']) && (int) $_SESSION['user_data']['id'] > 0;

    // Cómo viaja la orden:
    //
    //   data = "act=login&user_nick=ana&user_passw=x" + '\r\n' + <siguiente>
    //
    // Cada línea es UNA acción con SUS parámetros, separados por '&'. El
    // cliente (ajax.js::cmd.send) une 'k=v' con '&' dentro de cada comando
    // y une los comandos con '\r\n' + encodeURI.
    //
    // Antes se hacía parse_str($pt, $POST) dentro del bucle, lo que
    // SUSTITUÍA $POST en cada iteración: con un payload de varias líneas,
    // act=login (línea 1) se perdía al procesar user_nick (línea 2) y el
    // login no llegaba a ejecutarse. Ahora se parsea cada línea en un array
    // propio y se ejecuta con sus parámetros completos.
    if (!isset($ret['errors']))
    foreach ($prts as $pt) {
        if (trim($pt) === '') {
            continue;
        }

        $parametros = array();
        parse_str($pt, $parametros);

        if ($parametros === array()) {
            continue;
        }

        // Cada valor se escapa una sola vez, como antes.
        foreach ($parametros as $k => $v) {
            $parametros[$k] = is_string($v) ? addslashes($v) : $v;
        }

        // $POST es la variable global que leen los métodos del chat (hacen
        // extract($POST)), así que se publica el comando actual.
        $POST = $parametros;

        $accion = isset($parametros['act']) ? (string) $parametros['act'] : '';

        if ($accion !== ''
            && in_array($accion, ACCIONES_PUBLICAS, true)
            && method_exists($chat, $accion)
            && ($haySesion || in_array($accion, ACCIONES_ANONIMAS, true))) {
            $chat->$accion();
        }
    }

     $svr = isset($_POST['svr']) ? (int) $_POST['svr'] : 0; 
     $myself=(isset($_SESSION['user_data']))?$_SESSION['user_data']['id']:0; 
     $counter = (isset($_SESSION['counter']))?$_SESSION['counter']:0; 
     if ($svr>0){ 
     if ($counter==15) $db->query("DELETE FROM cmds WHERE mtime<".($now-600)); 
     if ($counter==6 || $counter==12) $db->query("UPDATE users SET user_last=$now WHERE id=".$myself); 
     if ($counter==15){ $qry=$db->query("SELECT * FROM users WHERE user_online='1' AND user_last <".($now-600));
     if ($qry) while($row=$qry->fetch_array(MYSQLI_ASSOC)){ 
      extract($row); 
     $db->query("UPDATE users SET user_online='0', user_status='2' WHERE id=".$id); 
     insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>"bye|$id|0")); 
     }
     } 
      $lastsvr=$svr; 
      $exe=$db->query("SELECT * FROM cmds WHERE (id>$svr AND mfrom<>$myself AND (mdest=0 OR mdest=$myself)) ORDER BY id ASC"); 
     if ($exe && $exe->num_rows>0) { 
      while($row=$exe->fetch_array(MYSQLI_ASSOC)) { 
      extract($row);   
      $ret[$type][]=$cmd; 
      $lastsvr=$id; 
      } } 
     if ($lastsvr!=$svr){
     $ret['svr']=$lastsvr;
      } 
    $counter++; 
     if ($counter==16) $counter=0; 
    $_SESSION['counter']=$counter; 
    } 


    echo json_encode($ret);
}
 class chat { 
 function start(){ global $db,$ret,$now; 
 $name= 'site_name';
 $info= 'info';
 $ret['exe'][]="insert_sname|$name|$info"; 
$rating = array(); 
$qry = $db->query("SELECT * FROM users ORDER BY user_mess DESC LIMIT 0,5");
while($row=$qry->fetch_array(MYSQLI_ASSOC)){ 
array_push($rating,getdata($row,array('user_nick','user_thumb','user_mess'))); } 
$ret['act']['stats']['rating'] = $rating; 
$staff = array(); 
$qry = $db->query("SELECT * FROM users WHERE user_group>=11 AND user_online='1' ORDER BY user_priv DESC"); 
while($row=$qry->fetch_array(MYSQLI_ASSOC)){ 
array_push($staff,getdata($row,array('user_nick','user_thumb'))); } 
$ret['act']['stats']['staff'] = $staff;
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
global $db,$ret,$POST,$now; 
if (is_array($POST)) extract($POST); 
$browsers = array('OPR'			=> 'Opera', 'Flock'			=> 'Flock', 'Edge'			=> 'Spartan', 'Chrome'		=> 'Google Chrome', 'Opera.*?Version'	=> 'Opera', 'Opera'			=> 'Opera', 'MSIE'			=> 'Internet Explorer', 'Internet Explorer'	=> 'Internet Explorer', 'Trident.* rv'	=> 'Internet Explorer', 'Shiira'		=> 'Shiira', 'Firefox'		=> 'Firefox', 'Chimera'		=> 'Chimera', 'Phoenix'		=> 'Phoenix', 'Firebird'		=> 'Firebird', 'Camino'		=> 'Camino', 'Netscape'		=> 'Netscape', 'OmniWeb'		=> 'OmniWeb', 'Safari'		=> 'Safari', 'Mozilla'		=> 'Mozilla', 'Konqueror'		=> 'Konqueror', 'icab'			=> 'iCab', 'Lynx'			=> 'Lynx', 'Links'			=> 'Links', 'hotjava'		=> 'HotJava', 'amaya'			=> 'Amaya', 'IBrowse'		=> 'IBrowse', 'Maxthon'		=> 'Maxthon', 'Ubuntu'		=> 'Ubuntu Web Browser'); $platforms = array('windows nt 10.0'	=> 'Windows 10', 'windows nt 6.3'	=> 'Windows 8.1', 'windows nt 6.2'	=> 'Windows 8', 'windows nt 6.1'	=> 'Windows 7', 'windows nt 6.0'	=> 'Windows Vista', 'windows nt 5.2'	=> 'Windows 2003', 'windows nt 5.1'	=> 'Windows XP', 'windows nt 5.0'	=> 'Windows 2000', 'windows nt 4.0'	=> 'Windows NT 4.0', 'winnt4.0'			=> 'Windows NT 4.0', 'winnt 4.0'			=> 'Windows NT', 'winnt'				=> 'Windows NT', 'windows 98'		=> 'Windows 98', 'win98'				=> 'Windows 98', 'windows 95'		=> 'Windows 95', 'win95'				=> 'Windows 95', 'windows phone'			=> 'Windows Phone', 'windows'			=> 'Unknown Windows OS', 'android'			=> 'Android', 'blackberry'		=> 'BlackBerry', 'iphone'			=> 'iOS', 'ipad'				=> 'iOS', 'ipod'				=> 'iOS', 'os x'				=> 'Mac OS X', 'ppc mac'			=> 'Power PC Mac', 'freebsd'			=> 'FreeBSD', 'ppc'				=> 'Macintosh', 'linux'				=> 'Linux', 'debian'			=> 'Debian', 'sunos'				=> 'Sun Solaris', 'beos'				=> 'BeOS', 'apachebench'		=> 'ApacheBench', 'aix'				=> 'AIX', 'irix'				=> 'Irix', 'osf'				=> 'DEC OSF', 'hp-ux'				=> 'HP-UX', 'netbsd'			=> 'NetBSD', 'bsdi'				=> 'BSDi', 'openbsd'			=> 'OpenBSD', 'gnu'				=> 'GNU/Linux', 'unix'				=> 'Unknown Unix OS', 'symbian' 			=> 'Symbian OS'); $browser = null; $platform = null; if (isset($_SERVER['HTTP_USER_AGENT'])) {$agent = trim($_SERVER['HTTP_USER_AGENT']); foreach ($browsers as $key => $val) {if (preg_match('|'.$key.'.*?([0-9\.]+)|i', $agent, $match)) {$browser = $val; break; } } foreach ($platforms as $key => $val) {if (preg_match('|'.preg_quote($key).'|i', $agent)) {$platform = $val; break; } } } 
$ret['debug'] = $platform; 
$exist=$db->query("SELECT * FROM users WHERE user_nick='".$user_nick."'");
 if ($user=$exist->fetch_array(MYSQLI_ASSOC)){ if (xc_verify($user_passw, (string)$user['user_passw'])) {
 // Migracion transparente: cuentas con MD5 antiguo pasan a bcrypt/argon2 al entrar
 if (xc_needs_rehash((string)$user['user_passw'])) {
     $nuevoHash = xc_hash($user_passw);
     $stmtRehash = $db->prepare("UPDATE users SET user_passw=? WHERE id=?");
     if ($stmtRehash) { $stmtRehash->bind_param('si', $nuevoHash, $user['id']); $stmtRehash->execute(); $stmtRehash->close(); $user['user_passw'] = $nuevoHash; }
 }
 // Evita fijacion de sesion al autenticarse
 session_regenerate_id(true);
 $info=new info; $dataip=$info->dataip(); 
 if ($user['user_priv']==0){ $ips=''; 
 foreach ($dataip as $ip){ $ips.=" OR ip LIKE '%".$ip."%'"; } 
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
 if ($newr[$user['user_nick']]) { $cou = $newr[$user['user_nick']]; }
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
  
function signup(){ global $db,$conn,$ret,$POST; 
 if (is_array($POST)) extract($POST); 
$exist = $db->query("SELECT * FROM users WHERE user_nick='".$user_nick."'"); 
 if ($exist->num_rows>0){ $ret['exe'][] = "signup|1|El usuario ya existe..."; 
 return; }
 $exist_email= $db->query("SELECT * FROM users WHERE user_email='".$user_email."'"); 
 if ($exist_email->num_rows>0){ $ret['exe'][] = "signup|1|El email ya esta en uso..."; 
 return; } 
 if (strlen($user_passw)<6 || strlen($user_passw_reper)<6) { $ret['exe'][] = "signup|1|La contrase&ntilde;a debe contener 6 caracteres minimo..."; 
 return; } 
 if ($user_passw!=$user_passw_reper){ $ret['exe'][] = "signup|1|Las contrase&ntilde;as no coinciden..."; 
 return; } 
 if ($user_sexo=='?'){ $ret['exe'][] = "signup|1|Seleccione un sexo..."; 
 return; } 
 if (trim($user_nick)=='') { $ret['exe'][] = "signup|1|Disculpe introdusca un nombre de usuario..."; 
 return; } 
 if (strlen($user_nick)<3){ $ret['exe'][] = "signup|1|El nombre tiene que contener 3 caracteres o mas..."; 
 return; } 
 $info=new info; 
 $dataip=$info->dataip(); 
 $ips=''; 
 foreach ($dataip as $ip){ 
 $ips.=" OR ip LIKE '%".$ip."%'"; 
 } 
 $qry=$db->query("SELECT * FROM ip_ban WHERE user='".$user_nick."' ".$ips);
  if ($qry->num_rows>0){ 
  $ret['exe'][] = "signup|1|Estas baneado del servidor...";
 return; 
 }
 $user_thumb="default.png";
 $activation=bin2hex(random_bytes(16));
 $new = array( 'user_nick' => $user_nick, 'user_passw' => xc_hash($user_passw), 'user_sexo' => $user_sexo, 'user_email' => $user_email, 'user_age' => $user_age, 'user_thumb' => $user_thumb, 'user_register' => date("d-m-Y h:i:s a"), 'user_ip' => $dataip[0], 'code' => $activation ); 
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
  
function message()
 { global $db,$POST,$ret; 
 if (is_array($POST)) extract($POST); 
 $myself = $_SESSION['user_data']['id']; 
 $de = $_SESSION['user_data']['user_nick'];
 $priv = $this->get('user_priv'); 
 $stt = $_SESSION['user_data']['user_group']; 
 
  if ($this->get('mudo')=='1' && $from==0) { $ret['exe'][] = "write_msg|0|0|mudo|*** No tienes permitido escribir en la Sala Pública...|system"; 
 return; } 
 if ($from==0) { $db->query("UPDATE users SET user_mess=user_mess+1 WHERE id=".$myself); } 
 if (iscmd($msg)) { return; } $mudo=intval(getvar('mudo')); 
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

function rpass(){ 
global $db,$POST,$ret; 
if (is_array($POST)) extract($POST);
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
$config_id = $db->query("SELECT * FROM users WHERE user_email='".$email_us."'");

// Igual que en rcode: se comprueba la existencia ANTES de leer la fila.
if (!$config_id || $config_id->num_rows == 0) { $ret['exe'][]="rpass_error|0";
return; }

$fetchconfig_id = $config_id->fetch_array(MYSQLI_ASSOC);
$id_us = $fetchconfig_id['id'];
$estatus = $fetchconfig_id['estatus']; 
if ($estatus==0){ $ret['exe'][]="rpass_error|1"; 
return; } 
$query2_code = $db->query("UPDATE users SET code='1' WHERE user_email='".$email_us."'");
// Selecciona plantilla
$query1 = $db->query("SELECT * FROM mail_templates WHERE name='recover_pass_link'");
$fetchcode= $query1->fetch_array(MYSQLI_ASSOC);
$code = $fetchcode['code'];
$to = $email_us;
$subject = "Verificacion de cambio de clave";
$site_url = $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME'];
$site_url = xc_url('recuperar/');
$site_url = preg_replace('/server.php/', '', $site_url);
if (!empty($_SERVER['HTTPS'])) {
    $site_url = 'https://' . $site_url;
} else {
    $site_url = 'http://' . $site_url;
}
$link =$site_url.$id_us;
// $body era un string y $body->html no existe: lo que se enviaba era null.
$body = $code;
$body = str_replace('{var_site_name}', $site_name, $body);
$body = str_replace('{var_confirm_link}', $link, $body);
Send_Mail($to,$subject,$body,$host,$username,$password,$port,$secure,$site_name);
 if ($db) $ret['exe'][] = "signup|2";
  }
  
function rcode(){ 
global $db,$POST,$ret; 
if (is_array($POST)) extract($POST);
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
$config_id = $db->query("SELECT * FROM users WHERE user_email='".$email_us."'");

// Se leía la fila ANTES de comprobar si existía: con un correo no
// registrado, fetch_array() devolvía false, $id_us/$estatus/$oldcode eran
// null y PHP 8 llenaba la respuesta de warnings. Ahora se comprueba primero.
if (!$config_id || $config_id->num_rows == 0) { $ret['exe'][]="rcode_error|0";
return; }

$fetchconfig_id = $config_id->fetch_array(MYSQLI_ASSOC);
$id_us = $fetchconfig_id['id'];
$estatus = $fetchconfig_id['estatus'];
$oldcode = $fetchconfig_id['code']; 
if ($estatus==1){ $ret['exe'][]="rcode_error|1"; 
return; } 
// Selecciona plantilla
 $query1 = $db->query("SELECT code FROM mail_templates WHERE name='register'");
 while ($row = $query1->fetch_array(MYSQLI_ASSOC)) {
    $code = $row['code'];
 }
 $to=$email_us;
 $subject="Verificacion de Email";
 $site_url = $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME'];
 $site_url = xc_url('activar/');
 $site_url = preg_replace('/server.php/', '', $site_url);
if (!empty($_SERVER['HTTPS'])) {
    $site_url = 'https://' . $site_url;
} else {
    $site_url = 'http://' . $site_url;
}
 $link =$site_url.$oldcode;
 $body = $body->html;
 $body= $code;
 $body = str_replace('{var_site_name}', $site_name, $body);
 $body = str_replace('{var_varification_link}', $link, $body);
 Send_Mail($to,$subject,$body,$host,$username,$password,$port,$secure,$site_name);
 if ($db) $ret['exe'][] = "signup|3";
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
 
 function write()
 { global $db,$POST; 
 if (is_array($POST)) extract($POST); 
 $myself=$_SESSION['user_data']['id']; 
 if ($myself==0) return;
 insert('cmds',array('type'=>'exe','mfrom'=>$myself,'mdest'=>$dest,'cmd'=>"write|$myself|$wri"));} 
 
 function bye()
 { global $db,$POST,$ret; 
 if (is_array($POST)) extract($POST); 
 $myself = (isset($_SESSION['user_data']))?$_SESSION['user_data']['id']:0; 
 if ($myself==0) return; 
 insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>"bye|$myself|$motivo")); 
 $db->query("UPDATE users SET user_status='2', user_online='0' WHERE id=".$myself); 
 if ($motivo!=3) $ret['exe'][]="bye|$myself|$motivo";
 session_destroy(); 
 } 
 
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
 
 function find()
 { global $db,$POST,$ret; if (is_array($POST)) extract($POST); 
 if ($nick=='' || strlen($nick)<3) return; $ret['exe'][]='search_open'; 
 $qry=$db->query("SELECT * FROM users WHERE user_nick LIKE '%".$nick."%'"); 
 while ($us=$qry->fetch_array(MYSQLI_ASSOC)){ $ret['exe'][]="add_result|".getdata($us,array('id','user_nick','user_sexo','user_age','user_thumb','user_group','user_start','user_status','user_ip','user_mess','user_priv','mudo','user_cou','user_friends')); 
} 
 $ret['exe'][]='search_close'; 
 $ret['exe'][]='search_close_mobile'; 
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
 
 function chgpassw()
 { global $db,$POST,$ret; 
 if (is_array($POST)) extract($POST); 
 $myself = $_SESSION['user_data']['id']; $actual = $_SESSION['user_data']['user_passw']; 
 // El formulario (#chgpassw en home.php) sólo manda changePass1 y
 // changePass2: comprobar un tercero inexistente hacía que la función
 // saliera siempre sin cambiar nada.
 if (!isset($changePass1, $changePass2) || trim($changePass1)=='' || trim($changePass2)=='') { $ret['exe'][] = "myalert|Complete todos los campos";
 return; } 
 if (strlen($changePass1)<6 || strlen($changePass2)<6) { $ret['exe'][] = "myalert|Las contrase&ntilde;as deben contener minimo 6 caracteres"; 
 return; } 
 if (!xc_verify($changePass1, (string)$actual)) { $ret['exe'][] = "myalert|La contrase&ntilde;a actual no coincide"; 
 return; } 
 // El formulario no tiene campo de confirmación (sólo changePass1 y
 // changePass2), así que aquí no hay nada que comparar. Antes se comparaba
 // con $changePass3, que no existe: warning en PHP 8 y la función seguía.
 $nuevoHash = xc_hash($changePass2);
 $stmtPass = $db->prepare("UPDATE users SET user_passw=? WHERE id=?");
 $okPass = false;
 if ($stmtPass) { $stmtPass->bind_param('si', $nuevoHash, $myself); $okPass = $stmtPass->execute(); $stmtPass->close(); }
 if ($okPass) { $_SESSION['user_data']['user_passw'] = $nuevoHash; $ret['exe'][] = "chgpassw"; }
 else{ $ret['exe'][] = "myalert|Disculpe ha ocurrido un error"; 
 return; } } 
 
 function rating()
 { global $db,$ret; 
 $qry = $db->query("SELECT * FROM users ORDER BY user_mess DESC LIMIT 0,5"); 
 $ret['exe'][] = "showranking"; 
 while($row=$qry->fetch_array(MYSQLI_ASSOC)){ $ret['exe'][] = "insert_rating|".getdata($row,array('id','user_nick','user_sexo','user_age','user_thumb','user_group','user_start','user_status','user_ip','user_mess','user_priv','mudo','user_cou','user_friends')); } }
 
 function get($data,$where=0)
 { global $db; 
 $myself=$_SESSION['user_data']['id']; 
 $wh=($where==0)?$myself:$where; 
 $qry=$db->query("SELECT $data FROM users WHERE id=".$wh); 
 if ($qry->num_rows==0) return 0; 
 $row=$qry->fetch_array(MYSQLI_ASSOC); 
 if ($data=='*') return $row; 
 else return $row[$data]; } 
 
 function nopv()
 { global $db,$POST; 
 if (is_array($POST)) extract($POST); 
 $myself = $_SESSION['user_data']['id']; 
 insert('cmds',array('type'=>'exe','mfrom'=>$myself,'mdest'=>$to,'cmd'=>"nopv_acept|$to|$myself")); } 
 
 function matate()
 { global $db,$POST; 
 if (is_array($POST)) extract($POST); 
 $myself = $_SESSION['user_data']['id']; 
 insert('cmds',array('type'=>'exe','mfrom'=>$myself,'mdest'=>$to,'cmd'=>"matate|$to|$myself")); } 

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
 
 function topic()
 { global $db,$POST,$ret; 
 if (is_array($POST)) extract($POST); $mypriv=$this->get('user_priv'); 
 if (($mypriv&255)!=255) { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
 return; } 
 putvar('topic',$text); 
 thelog(xc_path('logs') . '/topic.log',$_SESSION['user_data']['user_nick']." -> Cambia topic a: ".urldecode($text).""); 
 return $ret['exe'][] = "savetopic|1"; 
 } 
 //-------------------------------------------------------------------
 function share() 
 { global $db,$POST,$ret; 
 if (is_array($POST)) extract($POST); 
 $me = $_SESSION['user_data']['id']; 
 $path=xc_path('public/files') . '/'.$me."/".$file.".tmp"; 
 if (file_exists($path)) { insert('cmds',array('type'=>'exe','mfrom'=>$me,'mdest'=>$to,'cmd'=>"write_msg|$me|$to|share|$file|system")); 
 $ret['exe'][]="write_msg|$me|$to|share|$file|system"; } }
//--------------------------------------------------------------------------------------

 // Voice -------------------------------------------------------------------
 function share_voice() 
 { global $db,$POST,$ret; 
 if (is_array($POST)) extract($POST); 
 $me = $_SESSION['user_data']['id']; 
 $path=xc_path('public/voice') . '/'.$file; 
 if (file_exists($path)) { insert('cmds',array('type'=>'exe','mfrom'=>$me,'mdest'=>$to,'cmd'=>"write_msg|$me|$to|share_voice|$file|system")); 
$ret['exe'][]="write_msg|$me|$to|share_voice|$file|system"; } }
 
//--------------------------------------------------------------------------------------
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
 
 } class info { 
 function getip(){ 
 $ii='0.0.0.0'; 
 if (getenv("REMOTE_ADDR")) $ii=getenv("REMOTE_ADDR"); 
 elseif (getenv("HTTP_X_FORWARDED_FOR")) $ii=getenv("HTTP_X_FORWARDED_FOR"); 
 elseif (getenv("HTTP_CLIENT_IP")) $ii=getenv("HTTP_CLIENT_IP"); 
 return $ii;
 } 
 
 function dataip($mip=''){ 
 if (isset($_POST['remote_ip'])) return $_POST['remote_ip']; 
 $a=array("HTTP_CLIENT_IP","HTTP_X_FORWARDED_FOR","REMOTE_ADDR");
 $r=array(); 
 if ($mip==''){ foreach($a as $i1){ $m=(getenv($i1))?getenv($i1):""; 
 if ($m!=''){ $m1=explode(",",$m); 
 foreach($m1 as $kk){ $kk=trim($kk); 
 array_push($r,dechex(ip2long($kk))); } } } } 
 else { array_push($r,dechex(ip2long($mip))); } return $r; } 
 function getcou($w='')
 { require_once XC_ROOT . '/app/lib/GeoIP.php'; 
 $theip=($w!='')?$w:$this->getip(); 
 $gi = geoip_open(XC_ROOT . '/storage/public/geoip/GeoIP.dat',0); 
 return geoip_country_id_by_addr($gi,$theip); } 
 
 function navig()
 { $nav=''; $br=$_SERVER['HTTP_USER_AGENT']; 
 $cl=array('Mozilla'=>'mo','MSIE'=>'ie','Firefox'=>'mz','Opera'=>'op','Safari'=>'sa','Chrome'=>'go','Navigator'=>'ns','K-Meleon'=>'ka','Lunascape'=>'ls','Iceweasel'=>'ic','Epiphany'=>'ep','Konqueror'=>'ko','Avant'=>'av'); 
 foreach($cl as $k=>$v) if (strpos($br,$k)>-1) $nav=$v; 
 if ($nav=='') $nav='uk'; 
 return $nav; } }
 
 function insert($t,$a)
 { global $db,$now; 
 if($t=='cmds') $a['mtime']=$now; 
 $qry="INSERT INTO $t ".querystr('i',$a); $db->query($qry); 
 return $db->insert_id; } 
 
 function getdata($r,$a) { 
 $ret=""; 
 foreach($a as $t ){ $dev=isset($r[$t])?$r[$t]:'-'; $ret.=(($ret=='')?'':'|').$dev; } 
 return $ret; 
 }
 
 function getvar($w) 
 { global $db; $r=''; 
 $qry=$db->query("SELECT * FROM system WHERE item='$w'"); 
 if ($row=$qry->fetch_array(MYSQLI_ASSOC)) { $r=$row['content']; } 
 return $r; } 
 
 function putvar($item,$content) 
 { global $db; 
 $r=''; $qry="SELECT * FROM system WHERE item='$item'"; $rsl=$db->query($qry); 
 if(!$row=$rsl->fetch_array(MYSQLI_ASSOC)){ $qry="INSERT INTO system (item,content) VALUES ('$item','$content')"; 
 $db->query($qry); }
 else{ $qry="UPDATE system SET content='$content' WHERE item='$item'"; 
 $db->query($qry); } return $r; } 
 
 function querystr($t,$a)
 { $r=''; switch($t){ case 'i': $s1=''; $s2=''; 
 foreach($a as $k=>$v){ $s1.=($s1=='')?'':', '; $s1.=$k; $po=$v; $sl=(is_string($v))?"'":''; 
 if ($sl!="'"){ $po=($po=='')?0:intval($po); } $s2.=(($s2=='')?'':',').($sl.$po.$sl); } $r="($s1) VALUES ($s2)"; 
 break; case 'u': break; } 
 return $r; }
 
 function myfiles($userid)
 { global $ret; $path=xc_path('public/files') . '/'.$userid; 
 if (is_dir($path)){ $d = dir($path); 
 while (false !== ($entry = $d->read())) 
 { if (substr($entry,strlen($entry)-3)=='tmp') $ret['files'][]=substr($entry,0,strlen($entry)-4); } 
$d->close(); } } 

function thelog($f,$w){ 
$nw=date("d/m/y  h:i->");
$w="$nw $w \r\n";
$fh=fopen($f,"a+");
fwrite($fh,$w);
fclose($fh);
}

function sms_cmd($to,$sms,$cmd)
 { global $db,$ret; 
$my=$_SESSION['user_data']['user_nick'];
$myt=$_SESSION['user_data']['user_thumb'];
$myg=$_SESSION['user_data']['user_group'];
$date=date("d-m-Y h:i a");

 if($cmd==1){
 $sql= $db->query("INSERT INTO messages (de,para,thumb,us_group,message,date) VALUES ('$my','$to','$myt','$myg','$sms','$date')");  
}
else{
$sql= $db->query("INSERT INTO messages (de,para,thumb,us_group,message,date) VALUES ('$my','$to','$myt','$myg','$sms','$date')"); 
return $ret['exe'][] ="write_msg|0|0|sys|*** Mensaje enviado correctamente...|system";
  } 
} 

function iscmd($str) 
 { global $ret,$db; 
 $prv = intval($_SESSION['user_data']['user_priv']); 
 $str = urldecode($str); 
 $bot= getvar('bot');
 $me = $_SESSION['user_data']['id']; 
 $my=$_SESSION['user_data']['user_nick']; 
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
 $time=implode(" ",$pt); 
 $mudo=($time*60)+time(); 
 putvar('mudo',$mudo); 
 if ($time>0) { 
 $ms="write_msg|0|0|sys|*** <b>".$_SESSION['user_data']['user_nick']."</b> deja muda la Sala Publica <b>".$time." minutos</b>...|system";
 thelog(xc_path('logs') . '/mudo.log',$_SESSION['user_data']['user_nick']." --> Mutea la sala Sala Publica por: --> $time minutos."); }
 else{ 
 $ms="write_msg|0|0|sys|*** <b>".$_SESSION['user_data']['user_nick']."</b> desmutea la <b>Sala Publica</b>...|system"; 
 thelog(xc_path('logs') . '/mudo.log',$_SESSION['user_data']['user_nick']." --> Desmutea la Sala Publica.");} 
 insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>$ms)); 
 return true; 
 break;
 case 'anuncio': 
 $sms=implode(" ",$pt); 
 if ($prv<=127)  return false; 
 $ms="write_msg|$me|0|anuncio|".$sms."|system|0|0|0|$bot";
 thelog(xc_path('logs') . '/anuncios.log',$_SESSION['user_data']['user_nick']." --> Anuncia via Anuncio: --> $sms");
 insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>$ms)); 
 return true; 
 break;
 case 'official': 
 $sms=implode(" ",$pt); 
 if (($prv&255)!= 255)  return false;  
 thelog(xc_path('logs') . '/anuncios.log',$_SESSION['user_data']['user_nick']." --> Anuncia via Oficial: --> $sms");
 $ms="write_msg|$me|0|oficial|".$sms."|system|0|0|0|$bot"; 
 insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>$ms)); 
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
 insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>$ms)); 
 return true; 
 break;
 case 'sms':
 $to_user = $command[1];
 $msg = str_replace("/sms {$command[1]}", '', $str);
 $the_mess=implode(" ",$pt0); 
 $chk_us= $db->query("SELECT * FROM users WHERE user_nick='$to_user'"); 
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
 $get_all= $db->query("SELECT user_nick FROM users WHERE user_nick!='$my'"); 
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
 $unick = $command[1];
 $mess= str_replace("/oper {$command[1]}", '', $str);
 if($prv==0) return true; 
$chk_us= $db->query("SELECT * FROM users WHERE user_nick='$unick'"); 
 if($myg<=10) return true;
 if($myg<=10 && $unick=="all") return true;
 if($unick==$my) return true; 
 if($chk_us->num_rows<=0 && $unick!="all") {
 $ret['exe'][] ="write_msg|0|0|sys|*** No existe el usuario...|system";
 return true; 
 }
 
 $get_dt= $db->query("SELECT * FROM users WHERE user_nick='$unick'"); 
 $qryi=$get_dt->fetch_array(MYSQLI_ASSOC);
 $id= $qryi['id'];
 if($unick=="all" && $myg>=11){
 $ops=array();
 $get_ops= $db->query("SELECT id FROM users WHERE user_group>=11 AND user_nick!='$my'"); 
 while ($top=$get_ops->fetch_array(MYSQLI_ASSOC)) { 
 $ops[] = $top['id'];
   } 
   foreach($ops as $op){
   $ms = "oper_noti|$my|$myf|$mess";
   insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>$op,'cmd'=>$ms)); 
	}
   $ret['exe'][] ="write_msg|0|0|sys|*** Mensaje enviado correctamente...|system";
 }else{
 $ms = "oper_noti|$my|$myf|$mess";
 insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>$id,'cmd'=>$ms));
 $ret['exe'][] ="write_msg|0|0|sys|*** Mensaje enviado correctamente...|system";
 }
 return true; 
 break;
 case 'kick':
 $unick = $command[1];
 $mess= str_replace("/kick {$command[1]}", '', $str);
 if($mess=='') $mess="No molestes a los demas...";
 if($prv<=2) return true; 
$chk_us= $db->query("SELECT * FROM users WHERE user_nick='$unick' AND user_online=1"); 
$kus=$chk_us->fetch_array(MYSQLI_ASSOC);
 $id= $kus['id'];
 if($unick==$my) return true; 
 if($chk_us->num_rows<=0) {
 $ret['exe'][] ="write_msg|0|0|sys|*** Nombre de usuario incorrecto o esta offline...|system";
 return true;
 }
 $ret['exe'][]  = "kick|$id|0|$mess";
 return true; 
 break;
 case 'ban':
 $unick = $command[1];
 $mess= str_replace("/ban {$command[1]}", '', $str);
 if($mess=='') $mess="No molestes a los demas...";
 if($prv<=2) return true; 
$chk_ban= $db->query("SELECT * FROM ip_ban WHERE user='$unick'"); 
if($chk_ban->num_rows>0) {
 $ret['exe'][] ="write_msg|0|0|sys|*** Ya esta baneado...|system";
 return true;
 }
$chk_us= $db->query("SELECT * FROM users WHERE user_nick='$unick' AND user_online=1"); 
$kus=$chk_us->fetch_array(MYSQLI_ASSOC);
 $id= $kus['id'];
 if($unick==$my) return true; 
 if($chk_us->num_rows<=0) {
 $ret['exe'][] ="write_msg|0|0|sys|*** Nombre de usuario incorrecto o esta offline...|system";
 return true;
 }
 $ret['exe'][]  = "kick|$id|1|$mess";
 return true; 
 break;
 case 'unban':
 $usrnick = $command[1];
 if($prv<=2) return true; 
 $chk_uban= $db->query("SELECT * FROM users WHERE user_nick='$usrnick'"); 
 $banus=$chk_uban->fetch_array(MYSQLI_ASSOC);
 $id= $banus['id'];
 if($usrnick==$my) return true; 
 if($chk_uban->num_rows<=0) {
 $ret['exe'][] ="write_msg|0|0|sys|*** Nombre de usuario incorrecto...|system";
 return true;
 }
 $chk_ban= $db->query("SELECT * FROM ip_ban WHERE user='$usrnick'"); 
if($chk_ban->num_rows<=0) {
 $ret['exe'][] ="write_msg|0|0|sys|*** Este usuario no esta baneado...|system";
 return true;
 }
 if (($prv&8)!=8) { $ret['exe'][] = "write_msg|0|0|sys|*** Privilegios insuficientes...|system"; 
 return; } 
 $sql="DELETE FROM ip_ban WHERE user='$usrnick'"; 
$query=$db->query($sql); 
if ($query) { return $ret['exe'][] ="write_msg|0|0|sys|*** Usuario desbaneado...|system";
} else { $ret['exe'][] ="write_msg|0|0|sys|*** Error desbaneado...|system";}
 return true; 
 break;
 case 'banner': 
 if ($prv<=126) return false;  
 $foto = array_shift($pt);
 $get_banners= $db->query("SELECT * FROM banners WHERE name='$foto'"); 
 $get_banner = $get_banners->fetch_array(MYSQLI_ASSOC);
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
insert('cmds',array('type'=>'exe','mfrom'=>0,'mdest'=>0,'cmd'=>$ms)); 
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

?>