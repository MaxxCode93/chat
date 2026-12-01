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

// Acciones que MODIFICAN estado y por tanto exigen token CSRF.
//
// El resto (message, start, frds, mis_amigos...) son de sólo lectura: pedirles
// token no aporta seguridad y sí rompería el chat, porque el long-polling
// manda varias por segundo desde pestañas que pueden estar desincronizadas.
//
// login y signup están aquí aunque sean anónimas: un formulario externo
// podría iniciar sesión al usuario en una cuenta ajena (login CSRF) o
// registrarlo sin querer.
const ACCIONES_CON_CSRF = [
    'message', 'send_sms', 'enviar_mensaje', 'del_sms', 'send_email',
    'write', 'bye', 'changedata', 'kill', 'save', 'del_foto',
    'adm_del_foto', 'mute', 'chgpassw', 'nopv', 'matate', 'bloquear',
    'desbloquear', 'uban', 'topic', 'share', 'share_voice',
    'send_youtube', 'trasnf_msg', 'deletefil', 'add_amigo', 'del_amigo',
    'acept_a', 'decline_a', 'signup', 'login', 'rpass', 'rcode',
];


/**
 * handle() — punto de entrada del chat (antiguo server.php).
 *
 * Ojo al depurar un 503: ese código NO lo genera el gateway. Lo emiten
 * app/lib/Database.php (cuando no puede conectar con MySQL) y index.php
 * (cuando no encuentra el controlador). Los dos escriben el motivo en
 * storage/logs/php-error.log, así que si /gateway devuelve 503, ese log es
 * el primer sitio donde mirar. Aquí se deja constancia de que la petición
 * sí llegó, para poder distinguir "la conexión falló" de "no se enrutó".
 *
 * El protocolo con el cliente no cambia: POST data=act=...&...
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
    } catch (\Throwable $e) {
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
    global $ret, $db, $now, $POST, $POST_RAW;

    // ----------------------------------------------------------------------
    // Long-polling (Fase 4).
    //
    // Antes, cada cliente preguntaba cada 5 s aunque no hubiera nada nuevo:
    // 1.000 usuarios conectados son ~200 peticiones por segundo, casi todas
    // para recibir "no hay nada". Ahora la petición se queda esperando hasta
    // que aparece un comando para ese usuario o hasta agotar la espera, y el
    // cliente vuelve a preguntar en el acto.
    //
    // Cómo se hace sin bloquear el servidor: no se duerme con sleep() dentro
    // de la petición (eso ataría un proceso de PHP-FPM por usuario y sería
    // peor). Se consulta la tabla de comandos, y si no hay nada se espera un
    // poco y se vuelve a consultar, hasta `XC_LONGPOLL_MS`. El coste por
    // espera es una consulta ligera por intervalo, no un proceso dormido.
    //
    // Sólo se activa si el cliente lo pide con 'lp=1' Y la petición no trae
    // acciones que ejecutar: si hay algo que hacer, se responde de inmediato
    // como siempre. Así el arranque, el login y los envíos no se retrasan.
    // ----------------------------------------------------------------------
    $longpoll = isset($_POST['lp']) && (int) $_POST['lp'] === 1;
    $longpollMs = 0;
    if ($longpoll) {
        // Tope por configuración: nunca más de lo que aguante el servidor.
        $longpollMs = (int) (defined('XC_LONGPOLL_MS') ? XC_LONGPOLL_MS : 20000);
        $longpollMs = max(0, min($longpollMs, 25000));
    }

    $data = isset($_POST['data']) ? (string) $_POST['data'] : '';

    // Protocolo actual: cada valor va codificado por separado y las acciones
    // se separan con CRLF real. No hay que separar un %0D%0A dentro de un
    // valor codificado. Para clientes antiguos se siguen admitiendo los
    // separadores literales que enviaban algunas versiones.
    if (($_POST['codec'] ?? null) === '2' || ($_POST['codec'] ?? null) === 2) {
        $data = str_replace("\r\n", "\n", $data);
    } else {
        $data = str_replace(["\r\n", '%0D%0A', '%0d%0a', '\r\n', '\n'], "\n", $data);
    }
    $prts = explode("\n", $data);
    $chat = new chat;

    // Cómo viaja la orden:
    //
    //   data = "act=login&user_nick=ana&user_passw=x" + '\r\n' + <siguiente>
    //
    // Cada línea es UNA acción con SUS parámetros, separados por '&'. El
    // cliente (ajax.js::cmd.send) codifica cada valor, une los pares con '&'
    // y separa los comandos con CRLF.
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

        // Las consultas preparadas y la verificación de contraseñas necesitan
        // los valores originales; el resto del código heredado usa $POST ya
        // escapado para sus consultas interpoladas.
        $POST_RAW = $parametros;

        // Cada valor se escapa una sola vez, como antes, pero con el escape
        // de la CONEXIÓN en lugar de addslashes(). addslashes no sabe del
        // charset: con utf8mb4 una secuencia multibyte puede atravesarlo. Si
        // no hay base de datos disponible se cae a addslashes, que es lo que
        // había, para no dejar el chat sin arrancar.
        foreach ($parametros as $k => $v) {
            if (!is_string($v)) {
                continue;
            }

            $parametros[$k] = \Database::available()
                ? \Database::escape($v)
                : addslashes($v);
        }

        // $POST es la variable global que leen los métodos del chat (hacen
        // extract($POST)), así que se publica el comando actual.
        $POST = $parametros;

        $accion = isset($parametros['act']) ? (string) $parametros['act'] : '';

        // Una misma petición puede contener login o bye seguido de otra
        // acción. La autorización debe reflejar la sesión *actual*, no la que
        // existía antes de procesar el primer comando.
        $haySesion = isset($_SESSION['user_data']['id']) && (int) $_SESSION['user_data']['id'] > 0;

        if ($accion !== ''
            && in_array($accion, ACCIONES_PUBLICAS, true)
            && method_exists($chat, $accion)
            && ($haySesion || in_array($accion, ACCIONES_ANONIMAS, true))) {

            // CSRF. El token viaja como campo aparte del POST (no dentro de
            // 'data'), así no interfiere con parse_str ni con los
            // parámetros que esperan los métodos.
            //
            // Sin token, la acción se descarta en silencio: se responde lo
            // mismo que a una acción desconocida. Devolver un error explícito
            // sólo ayudaría a quien está probando el ataque.
            if (in_array($accion, ACCIONES_CON_CSRF, true)
                && !xc_csrf_check($_POST['csrf'] ?? null)) {
                error_log(sprintf(
                    '[CyberOne] CSRF rechazado: acción=%s ip=%s',
                    $accion,
                    (string) ($_SERVER['REMOTE_ADDR'] ?? '?')
                ));
                continue;
            }

            $chat->$accion();
        }
    }

     $svr = isset($_POST['svr']) ? (int) $_POST['svr'] : 0; 
     $myself=(isset($_SESSION['user_data']))?$_SESSION['user_data']['id']:0; 
     $counter = (isset($_SESSION['counter']))?$_SESSION['counter']:0; 

     // ----------------------------------------------------------------------
     // Long-polling: si el cliente no ha mandado nada que ejecutar y pide
     // espera, se sondea la tabla de comandos hasta que haya algo nuevo para
     // él o se agote el tiempo. Se responde igual que siempre; el cliente no
     // distingue "hay novedades" de "se agotó la espera", así que no hace
     // falta tocar el frontend ni el formato de la respuesta.
     // ----------------------------------------------------------------------
     if ($longpoll && $longpollMs > 0 && $svr > 0 && $ret === array()) {
         $limite = microtime(true) + ($longpollMs / 1000);
         $intervalo = (int) (defined('XC_LONGPOLL_STEP_MS') ? XC_LONGPOLL_STEP_MS : 500);
         $intervalo = max(100, min($intervalo, 2000));

         do {
             if ($myself > 0) {
                 $hay = $db->query(
                     "SELECT id FROM cmds WHERE (id>$svr AND mfrom<>$myself AND (mdest=0 OR mdest=$myself)) LIMIT 1"
                 );

                 if ($hay instanceof \mysqli_result || (is_object($hay) && property_exists($hay, 'num_rows'))) {
                     if ($hay->num_rows > 0) {
                         break;
                     }
                 }
             }

             // Se suelta la sesión mientras se espera: si no, esta petición
             // bloquea las demás del mismo usuario. session_write_close es
             // idempotente y config.php sólo arranca la sesión si hace falta.
             if (session_status() === PHP_SESSION_ACTIVE) {
                 session_write_close();
             }

             usleep($intervalo * 1000);
         } while (microtime(true) < $limite);
     }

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
// +----------------------------------------------------------------------+
// | La clase chat se compone de los módulos de app/modules/.
// |
// | Antes era un único bloque de ~1200 líneas con 57 métodos mezclados:
// | autenticación, amigos, mensajes, moderación y utilidades de SQL en el
// | mismo sitio. El código de cada método es EXACTAMENTE el mismo, movido
// | tal cual; lo único que cambia es en qué archivo vive.
// |
// | Los métodos siguen usando $db, $ret, $POST y $now del ámbito global
// | porque así estaba y el comportamiento no debe cambiar en esta fase.
// | Endurecer eso (inyectar dependencias, consultas preparadas) va por
// | módulo y con tests que lo respalden, no de golpe.
// +----------------------------------------------------------------------+
// Ayudas compartidas (thelog, sms_cmd, iscmd). Los módulos las llaman como
// funciones libres del namespace Server, igual que antes.
require_once XC_ROOT . '/app/lib/ChatHelpers.php';

require_once XC_ROOT . '/app/modules/Nucleo.php';
require_once XC_ROOT . '/app/modules/Autenticacion.php';
require_once XC_ROOT . '/app/modules/Recuperacion.php';
require_once XC_ROOT . '/app/modules/Mensajes.php';
require_once XC_ROOT . '/app/modules/Amigos.php';
require_once XC_ROOT . '/app/modules/Perfil.php';
require_once XC_ROOT . '/app/modules/Moderacion.php';
require_once XC_ROOT . '/app/modules/Multimedia.php';

class chat {
    use Modules\Nucleo;
    use Modules\Autenticacion;
    use Modules\Recuperacion;
    use Modules\Mensajes;
    use Modules\Amigos;
    use Modules\Perfil;
    use Modules\Moderacion;
    use Modules\Multimedia;
}


?>