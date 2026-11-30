<?php
error_reporting(0);
@ini_set("memory_limit", "-1");
@set_time_limit(0);
$ServerErrors = array();
require_once('xc_include/settings.php');
require_once('xc_include/func.inc.php');

// +----------------------------------------------------------------------+
// | BLOQUEO DE SEGURIDAD                                                  |
// | Si el sitio ya está instalado, el instalador no debe poder ejecutarse: |
// | al reenviar el formulario hace DROP TABLE de toda la base de datos.    |
// | Se puede forzar una reinstalación borrando a mano el archivo          |
// | xc_include/INSTALL_YES desde el servidor (no por web).                |
// +----------------------------------------------------------------------+
$ver_install = 'xc_include/INSTALL_YES';
if (is_file($ver_install)) {
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Ya instalado</title></head>'
        . '<body style="font-family:system-ui,sans-serif;text-align:center;padding:4rem">'
        . '<h1>El sitio ya está instalado</h1>'
        . '<p>Por seguridad, el instalador está deshabilitado.</p>'
        . '<p><a href="./">Ir al sitio</a></p>'
        . '</body></html>';
    exit;
}

$settings_file_name = 'xc_include/settings.php';
$config_file_name = 'xc_include/config.local.php'; // credenciales fuera del repo
$test = '1.txt';
$ver_install = 'xc_include/INSTALL_YES';

if (!empty($_POST['install'])) {
	$token = crear_newpass();
	$mysqli = @new mysqli($_POST['sql_host'], $_POST['sql_user'], $_POST['sql_pass'], $_POST['sql_name']);
   if (mysqli_connect_errno()) {
       $ServerErrors[] = "Imposible conectar con MySQL: " . $mysqli->connect_error;
   }
   if (empty($_POST['admin_password']) or empty($_POST['admin_email']) ) {
       $ServerErrors[] = "El email y el password del admin no pueden estar vacios!";
   }
   if (empty($ServerErrors)) {
       $file_content = 
'<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | @author Maxwell
// | @mail carlosmaxwell93@gmail.com
// +------------------------------------------------------------------------+
// Credenciales generadas por el instalador.
// ESTE ARCHIVO NO DEBE SUBIRSE AL REPOSITORIO (esta en .gitignore).
// +------------------------------------------------------------------------+

$server = "'  . addslashes($_POST['sql_host']) . '";
$username = "'  . addslashes($_POST['sql_user']) . '";
$password = "'  . addslashes($_POST['sql_pass']) . '";
$database = "'  . addslashes($_POST['sql_name']) . '";
?>';

$file_content_settings = 
'<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | @author Maxwell
// | @mail carlosmaxwell93@gmail.com
// +------------------------------------------------------------------------+

//chat basic config
$site_name= "CyberOne";
$site_info= "Tu Comunidad Favorita";
$adm_token= "'.$token.'";
?>';
$success = '';
$new_htaccess = file_get_contents('xc_install/data/htaccess.txt');
$adm_folder ="xc_admin";
if(is_dir($adm_folder)){
rename($adm_folder,"xc_".$token."_admin");
$config_ht = str_replace($adm_folder, "xc_".$token."_admin", $new_htaccess);
} else {
rename("xc_".$adm_token."_admin","xc_".$token."_admin");
$config_ht = str_replace($adm_folder, "xc_".$token."_admin", $new_htaccess);
}
$config_file = file_put_contents($config_file_name, $file_content);
$settings_file = file_put_contents($settings_file_name, $file_content_settings);
$fp = fopen('.htaccess', "w");
fwrite($fp, $config_ht);
fclose($fp);

if ($config_file && $settings_file) {
	//Vaciar datos anteriores de la bd
	$res = $mysqli->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA='".$_POST['sql_name']."' ");
    if($res->num_rows > 0) {
        $tab = array();
        while($ress = mysqli_fetch_assoc($res)) {
            $mysqli->query('DROP TABLE IF EXISTS '.$ress['TABLE_NAME']);
        }
    }
    //start installation

    $sql = file_get_contents("xc_install/data/sql.initial.$.sql");

    //set admin information to database
    $now = date("d-m-Y H:i:s a");

    $sql = str_replace('{email_admin}', $_POST['admin_email'], $sql);
    $sql = str_replace('{admin_password}', password_hash($_POST['admin_password'], PASSWORD_DEFAULT), $sql); 
    $sql = str_replace('{admin_create_date}', $now, $sql);

    //crear tablas en la bd
    $mysqli->multi_query($sql);

    $mysqli->close();
    //bd creada
  
    //valida la instalacion
    fopen('xc_include/INSTALL_YES', 'w');
    //elimina fichero sql por seguridad lol
    //unlink('xc_install/data/sql.initial.$.sql'); 
    
	//chmod upload folder
    @chmod("xc_uploads", 0777);
    

    $success = 'Sitio configurado correctamente, espere..';
    } else {
     $ServerErrors[] = "Se ha producido un error!";
        }

   }
}
?>
<html>
    <head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
        <title>CyberOne | Instalacion</title>
        <link rel="shortcut icon" type="image/png" href="xc_static/img/favicon.png"/>
        <link rel="stylesheet" href="xc_install/css/general-style-plugins.css">
        <link rel="stylesheet" href="xc_install/css/style.css">
        <script type="text/javascript" src="xc_install/js/jquery-3.1.1.min.js"></script>
    </head>

        <?php 
            $page = 'req';
            $pages_array = array(
               'req',
               'installation',
               'finish'
            );
            if (!empty($_GET['page'])) {
               if (in_array($_GET['page'], $pages_array)) {
                  $page = $_GET['page'];
               }
            }

            $page_name = '';
            if ($page == 'req') {
              $page_name = 'Requerimientos';
            } else if ($page == 'installation') {
              $page_name = 'Instalacion';
            }else if ($page == 'finish') {
              $page_name = 'Tu sitio esta listo!';
            }
			$phpv = " (v".PHP_VERSION.")"; 
            $php = true;
            $disabled = false;
            $mysqli = true;
			$pdo = true;
            $is_writable_config = true;
			$is_writable_settings = true;
            $is_htaccess = true;
            $is_mod_rewrite = true;
            $is_sql = true;
            $zip = true;
            if (!function_exists('mysqli_connect')) {
            $mysqli = false;
            $disabled = true;
            }
            if (!extension_loaded('pdo_mysql')) {
			$pdo = false;
            $disabled = true;	
            }
            if (!version_compare(PHP_VERSION, '7.0.0', '>=')) {
            $php = false;
            $disabled = true;
            }
            if (!is_writable('xc_include') && !is_writable('xc_include/config.local.php')) {
            $is_writable_config = false;
            $disabled = true;
            }
			if (!is_writable('xc_include/settings.php')) {
            $is_writable_settings = false;
            $disabled = true;
            }
            if (!file_exists('.htaccess')) {
            $is_htaccess = false;
            $disabled = true;
            }
            if (!file_exists('xc_install/data/sql.initial.$.sql')) {
            $is_sql = false;
            $disabled = true;
            }
            if (!extension_loaded('zip')) {
            $zip = false;
            $disabled = true;
            }

?>
  <body class="<?php if ($page == 'req') { ?>step_one_done<?php } ?><?php if ($page == 'installation') { ?>step_two_done<?php } ?><?php if ($page == 'finish') { ?>step_three_done finished<?php } ?>">
        <div class="content-container container">
      <div class="row admin-panel">
        <div class="col-md-1"></div>
        <div class="col-md-10">
          <div class="wo_install_step">
                        <ul class="install_steps">
                            <li class="step-one <?php echo ($page == 'terms') ? 'active': '';?>">
                <span>1<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><path fill="currentColor" d="M21,7L9,19L3.5,13.5L4.91,12.09L9,16.17L19.59,5.59L21,7Z" /></svg></span>Preparando
              </li>
                            <li class="step-two <?php echo ($page == 'req') ? 'active': '';?>">
                <span>2<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><path fill="currentColor" d="M21,7L9,19L3.5,13.5L4.91,12.09L9,16.17L19.59,5.59L21,7Z" /></svg></span>Requerimientos
              </li>
                            <li class="step-three <?php echo ($page == 'installation') ? 'active': '';?>">
                <span>3<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><path fill="currentColor" d="M21,7L9,19L3.5,13.5L4.91,12.09L9,16.17L19.59,5.59L21,7Z" /></svg></span>Instalacion
              </li>
                            <li class="step-four <?php echo ($page == 'finish') ? 'active': '';?>"><span>4</span>OK!</li>
                        </ul>
            <div class="line"><div class="line_sec"></div></div>
          </div>
        </div>
        <div class="col-md-1"></div>
      </div>
      <div class="row admin-panel">
        <div class="col-md-1"></div>
        <div class="col-md-10">
          <div class="wo_install_wiz">
            <div>
                            <h2 class="light"><?php echo $page_name?></h2>
                            <div class="setting-well">
                                <?php if ($page == 'req') { ?>
                                <div class="req">
                  <table class="table table-hover">
                    <thead>
                      <tr>
                        <th class="bold">Nombre</th>
                        <th class="bold">Descripcion</th>
                        <th class="bold">Estatus</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>PHP 7.0+</td>
                        <td>PHP requerido 7.0 o mayor</td>
                        <td><?php echo ($php == true) ? '<font color="green"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M9.707 17.707l10-10-1.414-1.414L9 15.586l-4.293-4.293-1.414 1.414 5 5a.997.997 0 0 0 1.414 0z"/></svg> Correcto!'.$phpv.'</font>' : '<font color="red"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M6.707 18.707L12 13.414l5.293 5.293 1.414-1.414L13.414 12l5.293-5.293-1.414-1.414L12 10.586 6.707 5.293 5.293 6.707 10.586 12l-5.293 5.293z"/></svg> Incorrecto!'.$phpv.'</font>'?></td>
                      </tr>
                      <tr>
                        <td>MySQLi</td>
                        <td>Extension MySQLi</td>
                        <td><?php echo ($mysqli == true) ? '<font color="green"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M9.707 17.707l10-10-1.414-1.414L9 15.586l-4.293-4.293-1.414 1.414 5 5a.997.997 0 0 0 1.414 0z"/></svg> Correcto!</font>' : '<font color="red"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M6.707 18.707L12 13.414l5.293 5.293 1.414-1.414L13.414 12l5.293-5.293-1.414-1.414L12 10.586 6.707 5.293 5.293 6.707 10.586 12l-5.293 5.293z"/></svg> Incorrecto!</font>'?></td>
                      </tr>
					  <tr>
                        <td>PDO</td>
                        <td>Extension PDO_MySQL</td>
                        <td><?php echo ($pdo == true) ? '<font color="green"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M9.707 17.707l10-10-1.414-1.414L9 15.586l-4.293-4.293-1.414 1.414 5 5a.997.997 0 0 0 1.414 0z"/></svg> Correcto!</font>' : '<font color="red"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M6.707 18.707L12 13.414l5.293 5.293 1.414-1.414L13.414 12l5.293-5.293-1.414-1.414L12 10.586 6.707 5.293 5.293 6.707 10.586 12l-5.293 5.293z"/></svg> Incorrecto!</font>'?></td>
                      </tr>
                      <tr>
                      <tr>
                        <td>ZIP</td>
                        <td>Extension ZIP para realizar backup</td>
                        <td><?php echo ($zip == true) ? '<font color="green"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M9.707 17.707l10-10-1.414-1.414L9 15.586l-4.293-4.293-1.414 1.414 5 5a.997.997 0 0 0 1.414 0z"/></svg> Correcto!</font>' : '<font color="red"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M6.707 18.707L12 13.414l5.293 5.293 1.414-1.414L13.414 12l5.293-5.293-1.414-1.414L12 10.586 6.707 5.293 5.293 6.707 10.586 12l-5.293 5.293z"/></svg> Incorrecto!</font>'?></td>
                      </tr>
                      <tr>
                        <td>.htaccess</td>
                        <td>Archivo .htaccess para la seguridad del sitio</td>
                        <td><?php echo ($is_htaccess == true) ? '<font color="green"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M9.707 17.707l10-10-1.414-1.414L9 15.586l-4.293-4.293-1.414 1.414 5 5a.997.997 0 0 0 1.414 0z"/></svg> Encontrado</font>' : '<font color="red"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M6.707 18.707L12 13.414l5.293 5.293 1.414-1.414L13.414 12l5.293-5.293-1.414-1.414L12 10.586 6.707 5.293 5.293 6.707 10.586 12l-5.293 5.293z"/></svg> No Encontrado</font>'?></td>
                      </tr>
                      <tr>
                        <td>database.sql</td>
                        <td>Requerido para la instalacion<small>(Incluido en install_dir/data/database.sql)</small></td>
                        <td><?php echo ($is_sql == true) ? '<font color="green"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M9.707 17.707l10-10-1.414-1.414L9 15.586l-4.293-4.293-1.414 1.414 5 5a.997.997 0 0 0 1.414 0z"/></svg> Encontrado</font>' : '<font color="red"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M6.707 18.707L12 13.414l5.293 5.293 1.414-1.414L13.414 12l5.293-5.293-1.414-1.414L12 10.586 6.707 5.293 5.293 6.707 10.586 12l-5.293 5.293z"/></svg> No Encontrado</font>'?></td>
                      </tr>
                      <tr>
                        <td>config.php</td>
                        <td>Fichero config.php<small>(Es necesario que tenga permisos de escitura)</small></td>
                        <td><?php echo ($is_writable_config == true) ? '<font color="green"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M9.707 17.707l10-10-1.414-1.414L9 15.586l-4.293-4.293-1.414 1.414 5 5a.997.997 0 0 0 1.414 0z"/></svg> Editable</font>' : '<font color="red"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M6.707 18.707L12 13.414l5.293 5.293 1.414-1.414L13.414 12l5.293-5.293-1.414-1.414L12 10.586 6.707 5.293 5.293 6.707 10.586 12l-5.293 5.293z"/></svg> No Editable</font>'?></td>
                      </tr>
					  <tr>
                        <td>settings.php</td>
                        <td>Fichero settings.php<small>(Es necesario que tenga permisos de escitura)</small></td>
                        <td><?php echo ($is_writable_settings == true) ? '<font color="green"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M9.707 17.707l10-10-1.414-1.414L9 15.586l-4.293-4.293-1.414 1.414 5 5a.997.997 0 0 0 1.414 0z"/></svg> Editable</font>' : '<font color="red"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M6.707 18.707L12 13.414l5.293 5.293 1.414-1.414L13.414 12l5.293-5.293-1.414-1.414L12 10.586 6.707 5.293 5.293 6.707 10.586 12l-5.293 5.293z"/></svg> No Editable</font>'?></td>
                      </tr>
                    </tbody>
                  </table>
                                    <br>
                                    <form action="?page=installation" method="post">
                    <button type="submit" class="btn btn-main" id="next-terms" <?php echo ($disabled == true) ? 'disabled': '';?>>Siguiente <svg viewBox="0 0 19 14" xmlns="http://www.w3.org/2000/svg" width="18" height="18"><path fill="currentColor" d="M18.6 6.9v-.5l-6-6c-.3-.3-.9-.3-1.2 0-.3.3-.3.9 0 1.2l5 5H1c-.5 0-.9.4-.9.9s.4.8.9.8h14.4l-4 4.1c-.3.3-.3.9 0 1.2.2.2.4.2.6.2.2 0 .4-.1.6-.2l5.2-5.2h.2c.5 0 .8-.4.8-.8 0-.3 0-.5-.2-.7z"></path></svg></button>
                    <div class="setting-saved-update-alert milinglist"></div>
                                    </form>
                                </div>
                                <?php } else if ($page == 'finish') { ?>
                                <div class="req">
                                    <p>Instalacion terminada con exito. Para mas configuraciones(servidor de correo, topic, etc.) ir al Panel Admin</a></span>.</p>
									<p>Por razones de seguridad elimine o renombre xc_install e install.php</p>
                  <br>
                  <p>Sugerencias, ideas, bugs, <a href="mailto:carlosmaxwell93@gmail.com" class="main">aqui!</a>.</p>
                                    <br><br>
                                    <a href="home" class="btn btn-main" style="line-height: 50px;">Ir al Sitio !</a>
                                </div>
                                <?php } else if ($page == 'installation') { ?>
                                <div class="req">
                  <?php if (!empty($ServerErrors)) { ?>
                    <div class="alert alert-danger">
                      <?php
                        foreach ($ServerErrors as  $value) {
                          echo '- ' . $value . "<br>";
                        }
                      ?>
                    </div>
                  <?php } else if (!empty($success)) { ?>
                    <div class="alert alert-success">
                      <?php echo $success;?>
                      <script type="text/javascript">
                        var URL = '?page=finish';
                        var delay = 1000; 
                        setTimeout(function(){ window.location = URL; }, delay);
                      </script>
                    </div>
                  <?php } ?>
                  <form action="?page=installation" method="post" class="form-horizontal install-site-setting">
                                        <div class="form-group">
                      <div class="col-md-2"></div>
                                            <div class="col-md-8">
											  <label for="sql_host" class=" col-md-3">Host</label>
                                                <input type="text" class="form-control" name="sql_host" value="<?php echo (!empty($_POST['sql_host'])) ? $_POST['sql_host']: '';?>" placeholder="SQL host">
                                            </div>
                      <div class="col-md-2"></div>
                                        </div>
                                        <div class="form-group"> 
                      <div class="col-md-2"></div>
                                            <div class="col-md-8">
											  <label for="sql_user" class=" col-md-3">Usuario</label>
                                                <input type="text" class="form-control" name="sql_user" value="<?php echo (!empty($_POST['sql_user'])) ? $_POST['sql_user']: '';?>" placeholder="SQL user"> 
                                            </div>
                      <div class="col-md-2"></div>
                                        </div>
                                        <div class="form-group">
                      <div class="col-md-2"></div>
                                            <div class="col-md-8">
											<label for="sql_pass" class=" col-md-3">Password</label>
                                                <input type="text" class="form-control" name="sql_pass" value="<?php echo (!empty($_POST['sql_pass'])) ? $_POST['sql_pass']: '';?>" placeholder="SQL password">
                                            </div>
                      <div class="col-md-2"></div>
                                        </div>
                                        <div class="form-group">
                      <div class="col-md-2"></div>
                                            <div class="col-md-8">
											<label for="sql_name" class=" col-md-3">Base de Datos</label>
                                                <input type="text" class="form-control" name="sql_name" value="<?php echo (!empty($_POST['sql_name'])) ? $_POST['sql_name']: '';?>" placeholder="SQL database"> 
                                            </div>
                      <div class="col-md-2"></div>
                                        </div>
                                        <div class="form-group">
                      <div class="col-md-2"></div>
                                            <div class="col-md-8">
											<label for="admin_username" class=" col-md-3">Usuario Admin</label>
                                                <input type="text" class="form-control" name="admin_username" value="admin" placeholder="Admin username" disabled>
                                            </div>
                      <div class="col-md-2"></div>
                                        </div>
						                <div class="form-group">
                      <div class="col-md-2"></div>
                                            <div class="col-md-8">
											<label for="admin_email" class=" col-md-3">Email</label>
                                                <input type="text" class="form-control" name="admin_email" value="<?php echo (!empty($_POST['admin_email'])) ? $_POST['admin_email']: '';?>" placeholder="Email del Admin">
                                            </div>
                      <div class="col-md-2"></div>
                                        </div>
                                        <div class="form-group">
                      <div class="col-md-2"></div>
                                            <div class="col-md-8">
											<label for="admin_password" class=" col-md-3">Password</label>
                                                <input type="text" class="form-control" name="admin_password" value="<?php echo (!empty($_POST['admin_password'])) ? $_POST['admin_password']: '';?>" placeholder="Admin password">
                                            </div>
                      <div class="col-md-2"></div>
                                        </div>
                                        <div class="form-group"> 
                      <div class="col-md-2"></div>
                                            <div class="col-md-8">
                                                Nota: Este proceso puede tardar unos minutos.
                                            </div>
                      <div class="col-md-2"></div>
                                        </div>
                                        
                                        <input type="hidden" name="install" value="install">
                                        <div class="form-group last-btn">
                                           <label class="col-md-2"></label>  
                                           <div class="col-md-8">
                                              <button type="submit" onclick="Co_SubmitButton();" class="btn btn-main" <?php echo ($disabled == true) ? 'disabled': '';?>>Configurar <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="19" height="19"><path fill="currentColor" d="M10,17L6.5,13.5L7.91,12.08L10,14.17L15.18,9L16.59,10.41M19.35,10.03C18.67,6.59 15.64,4 12,4C9.11,4 6.6,5.64 5.35,8.03C2.34,8.36 0,10.9 0,14A6,6 0 0,0 6,20H19A5,5 0 0,0 24,15C24,12.36 21.95,10.22 19.35,10.03Z"></path></svg></button>   
                                           </div>
                                        </div>
                                    </form>
                                </div>
                                <?php } ?>
                            </div>
                        </div>
          </div>
        </div>
        <div class="col-md-1"></div>
      </div>
        </div>
    
    <svg version="1.1" id="Layer_1" xmlns="http://www.w3.org/2000/svg" x="0px" y="0px" viewBox="0 0 800 800" class="finish_confetti"> <g class="confetti-cone"> <path class="conf0" d="M131.5,172.6L196,343c2.3,6.1,11,6.1,13.4,0l65.5-170.7L131.5,172.6z"/> <path class="conf1" d="M131.5,172.6L196,343c2.3,6.1,11,6.1,13.4,0l6.7-17.5l-53.6-152.9L131.5,172.6z"/> <path class="conf2" d="M274.2,184.2c-1.8,1.8-4.2,2.9-7,2.9l-129.5,0.4c-5.4,0-9.8-4.4-9.8-9.8c0-5.4,4.4-9.8,9.9-9.9l129.5-0.4 c5.4,0,9.8,4.4,9.8,9.8C277,180,275.9,182.5,274.2,184.2z"/> <polygon class="conf3" points="231.5,285.4 174.2,285.5 143.8,205.1 262.7,204.7 "/> <path class="conf4" d="M166.3,187.4l-28.6,0.1c-5.4,0-9.8-4.4-9.8-9.8c0-5.4,4.4-9.8,9.9-9.9l24.1-0.1c0,0-2.6,5-1.3,10.6 C161.8,183.7,166.3,187.4,166.3,187.4z"/> <ellipse transform="matrix(0.7071 -0.7071 0.7071 0.7071 -89.8523 231.0278)" class="conf2" cx="233.9" cy="224" rx="5.6" ry="5.6"/> <path class="conf5" d="M143.8,205.1l5.4,14.3c6.8-2.1,14.4-0.5,19.7,4.8c7.7,7.7,7.6,20.1-0.1,27.8c-1.7,1.7-3.7,3-5.8,4l11.1,29.4 l27.7,0l-28-80.5L143.8,205.1z"/> <path class="conf2" d="M169,224.2c-5.3-5.3-13-6.9-19.7-4.8l13.9,36.7c2.1-1,4.1-2.3,5.8-4C176.6,244.4,176.6,231.9,169,224.2z"/> <ellipse transform="matrix(0.7071 -0.7071 0.7071 0.7071 -119.0946 221.1253)" class="conf6" cx="207.4" cy="254.3" rx="11.3" ry="11.2"/> </g> <rect x="113.7" y="135.7" transform="matrix(0.7071 -0.7071 0.7071 0.7071 -99.5348 209.1582)" class="conf7" width="178" height="178"/> <line class="conf7" x1="76.8" y1="224.7" x2="328.6" y2="224.7"/> <polyline class="conf7" points="202.7,350.6 202.7,167.5 202.7,98.9 "/><circle class="conf2" id="b1" cx="195.2" cy="232.6" r="5.1"/> <circle class="conf0" id="b2" cx="230.8" cy="219.8" r="5.4"/> <circle class="conf0" id="c2" cx="178.9" cy="160.4" r="4.2"/> <circle class="conf6" id="d2"cx="132.8" cy="123.6" r="5.4"/> <circle class="conf0" id="d3" cx="151.9" cy="105.1" r="5.4"/> <path class="conf0" id="d1" d="M129.9,176.1l-5.7,1.3c-1.6,0.4-2.2,2.3-1.1,3.5l3.8,4.2c1.1,1.2,3.1,0.8,3.6-0.7l1.9-5.5 C132.9,177.3,131.5,175.7,129.9,176.1z"/> <path class="conf6" id="b5" d="M284.5,170.7l-5.4,1.2c-1.5,0.3-2.1,2.2-1,3.3l3.6,3.9c1,1.1,2.9,0.8,3.4-0.7l1.8-5.2 C287.4,171.9,286.1,170.4,284.5,170.7z"/> <circle class="conf6" id="c3"cx="206.7" cy="144.4" r="4.5"/> <path class="conf2" id="c1" d="M176.4,192.3h-3.2c-1.6,0-2.9-1.3-2.9-2.9v-3.2c0-1.6,1.3-2.9,2.9-2.9h3.2c1.6,0,2.9,1.3,2.9,2.9v3.2 C179.3,191,178,192.3,176.4,192.3z"/> <path class="conf2" id="b4" d="M263.7,197.4h-3.2c-1.6,0-2.9-1.3-2.9-2.9v-3.2c0-1.6,1.3-2.9,2.9-2.9h3.2c1.6,0,2.9,1.3,2.9,2.9v3.2 C266.5,196.1,265.2,197.4,263.7,197.4z"/><path id="yellow-strip" d="M179.7,102.4c0,0,6.6,15.3-2.3,25c-8.9,9.7-24.5,9.7-29.7,15.6c-5.2,5.9-0.7,18.6,3.7,28.2 c4.5,9.7,2.2,23-10.4,28.2"/> <path class="conf8" id="yellow-strip" d="M252.2,156.1c0,0-16.9-3.5-28.8,2.4c-11.9,5.9-14.9,17.8-16.4,29c-1.5,11.1-4.3,28.8-31.5,33.4"/> <path class="conf0" id="a1" d="M277.5,254.8h-3.2c-1.6,0-2.9-1.3-2.9-2.9v-3.2c0-1.6,1.3-2.9,2.9-2.9h3.2c1.6,0,2.9,1.3,2.9,2.9v3.2 C280.4,253.5,279.1,254.8,277.5,254.8z"/> <path class="conf3" id="c4" d="M215.2,121.3L215.2,121.3c0.3,0.6,0.8,1,1.5,1.1l0,0c1.6,0.2,2.2,2.2,1.1,3.3l0,0c-0.5,0.4-0.7,1.1-0.6,1.7v0 c0.3,1.6-1.4,2.8-2.8,2l0,0c-0.6-0.3-1.2-0.3-1.8,0h0c-1.4,0.7-3.1-0.5-2.8-2v0c0.1-0.6-0.1-1.3-0.6-1.7l0,0 c-1.1-1.1-0.5-3.1,1.1-3.3l0,0c0.6-0.1,1.2-0.5,1.5-1.1v0C212.5,119.8,214.5,119.8,215.2,121.3z"/> <path class="conf3" id="b3" d="M224.5,191.7L224.5,191.7c0.3,0.6,0.8,1,1.5,1.1l0,0c1.6,0.2,2.2,2.2,1.1,3.3v0c-0.5,0.4-0.7,1.1-0.6,1.7l0,0 c0.3,1.6-1.4,2.8-2.8,2h0c-0.6-0.3-1.2-0.3-1.8,0l0,0c-1.4,0.7-3.1-0.5-2.8-2l0,0c0.1-0.6-0.1-1.3-0.6-1.7v0 c-1.1-1.1-0.5-3.1,1.1-3.3l0,0c0.6-0.1,1.2-0.5,1.5-1.1l0,0C221.7,190.2,223.8,190.2,224.5,191.7z"/> <path class="conf3" id="a2" d="M312.6,242.1L312.6,242.1c0.3,0.6,0.8,1,1.5,1.1l0,0c1.6,0.2,2.2,2.2,1.1,3.3l0,0c-0.5,0.4-0.7,1.1-0.6,1.7v0 c0.3,1.6-1.4,2.8-2.8,2l0,0c-0.6-0.3-1.2-0.3-1.8,0h0c-1.4,0.7-3.1-0.5-2.8-2v0c0.1-0.6-0.1-1.3-0.6-1.7l0,0 c-1.1-1.1-0.5-3.1,1.1-3.3l0,0c0.6-0.1,1.2-0.5,1.5-1.1v0C309.9,240.6,311.9,240.6,312.6,242.1z"/> <path class="conf8" id="yellow-strip" d="M290.7,215.4c0,0-14.4-3.4-22.6,2.7c-8.2,6.2-8.2,23.3-17.1,29.4c-8.9,6.2-19.8-2.7-32.2-4.1 c-12.3-1.4-19.2,5.5-20.5,10.9"/> </g> </svg>
    
    </body>
</html>

<script>
function Co_SubmitButton() {
    $('button').attr('disabled', true);
    $('button').text('Espere...');
    $('form').submit();
}
</script>