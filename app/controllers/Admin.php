<?php
require_once __DIR__ . '/../bootstrap.php';

function index(): void
{
    require_once XC_ROOT . '/app/lib/Security.php';

    $_SESSION['zona']['home'] = "escritorio";
    $_SESSION['zona']['actual'] = "Escritorio";

    $ver_install = XC_ROOT . '/storage/INSTALL_YES';
    if (!file_exists($ver_install)) {
    header('Location: ' . xc_url());
    exit;
    }

    $ver_online = XC_ROOT . '/storage/ONLINE_YES';
    if (!file_exists($ver_online) && ($_SESSION['user_adm']['mmto'] ?? '') !== 'offline') {
    header('Location: ' . xc_url('iniciar-sesion'));
    exit;
    }

    require_once XC_ROOT . "/app/config/settings.php";

    // ---------------------------------------------------------------------
    // El panel de administracion debe existir y estar autenticado.
    // Antes, si faltaba el directorio se producia un error fatal con la ruta
    // interna expuesta, y no se comprobaba la sesion de administrador.
    // ---------------------------------------------------------------------
    $admin_nick = $_SESSION['user_adm']['nick'] ?? '';
    $admin_dir  = __DIR__ . "/xc_" . preg_replace('/[^A-Za-z0-9]/', '', (string) $adm_token) . "_admin";

    if (!is_dir($admin_dir)) {
        http_response_code(503);
        exit('Panel de administracion no disponible.');
    }

    if ($admin_nick === '' || empty($_SESSION['user_adm']['adm'])) {
        header('Location: ' . xc_url('iniciar-sesion'));
        exit;
    }

    require_once $admin_dir . "/header.php";
    addAdmZona();

    $obj = new DiskUsage;
    $path = xc_path('public/files') . '/';
    $size = $obj->_directorySize($path);

    if(isset($_GET['page']))
    {
        $pageno = $_GET['page'];
    }
    else
    {
        $page = 1;
    }

    if(!isset($_GET['sortby']))
    {
        $_GET['sortby']='id';
    }
    if(!isset($_GET['direction']))
    {
        $_GET['direction']='DESC';
    }

    $total_user_q = $conn->prepare("select * from users");
    $total_user_q->execute();
    $total_user = $total_user_q->rowCount();

    $banned_user_q = $conn->prepare("select 1 from ip_ban");
    $banned_user_q->execute();
    $banned_user = $banned_user_q->rowCount();

    $mess_q = $conn->prepare("select 1 from messages");
    $mess_q->execute();
    $mess = $mess_q->rowCount();

    $adm_user_q = $conn->prepare("select 1 from users where user_priv > 1");
    $adm_user_q->execute();
    $adm_user = $adm_user_q->rowCount();


    ?>
        <!-- Page Content -->
        <div id="page-wrapper">
            <div class="container-fluid">
                <div class="row bg-title">
                    <div class="col-lg-3 col-md-4 col-sm-4 col-xs-12">
                        <h4 class="page-title">Escritorio</h4>
                    </div>
                    <div class="col-lg-9 col-sm-8 col-md-8 col-xs-12">
                        <ol class="breadcrumb">
                            <li><a href="escritorio">Escritorio</a></li>
                        </ol>
                    </div>
                    <!-- /.col-lg-12 -->
                </div>
                <!-- .row -->

    					      <!-- .row
                <div class="row"> -->
   
    						<div class="col-lg-3 col-sm-3 col-xs-12">
                                <div class="white-box">
                                    <h3 class="box-title">Usuarios Totales</h3>
                                    <ul class="list-inline two-part">
                                        <li><i class="fa fa-users text-success"></i></li>
                                        <li class="text-right"><span class=""><?php echo $total_user; ?></span></li>
                                    </ul>
                                </div>
                            </div>
                             <div class="col-lg-3 col-sm-3 col-xs-12">
                                <div class="white-box">
                                    <h3 class="box-title">Usuarios Admines</h3>
                                    <ul class="list-inline two-part">
                                        <li><i class="fa fa-user text-warning"></i></li>
                                        <li class="text-right"><span class=""><?php echo $adm_user; ?></span></li>
                                    </ul>
                                </div>
                            </div>
    <div class="col-lg-3 col-sm-3 col-xs-12">
                                <div class="white-box">
                                    <h3 class="box-title">Usuarios Baneados</h3>
                                    <ul class="list-inline two-part">
                                        <li><i class="fa fa-user-times text-danger"></i></li>
                                        <li class="text-right"><span class=""><?php echo $banned_user; ?></span></li>
                                    </ul>
                                </div>
                                  </div>
                         	<div class="col-lg-3 col-sm-3 col-xs-12">
                                <div class="white-box">
                                    <h3 class="box-title">Archivos Adjuntos</h3>
                                    <ul class="list-inline two-part">
    								 <i class="fa fa-bar-chart-o"><?php echo " Uso de disco : ".$obj->_sizeFormat($size['size']); ?></i>
                                     <i class="fa fa-file"><?php echo " Total de Archivos : ".$size['count']; ?></i>
                                     <i class="fa fa-folder"><?php echo " Total de Directorios : ".$size['dircount']."<br><br>"; ?></i>
                                    </ul>
                                </div>
                            </div>
                                     <!-- .row
                <div class="row"> -->
    <div id="last-register" name="last-register" class="last-register col-md-6 col-lg-6 col-sm-12">
                        <div class="white-box">
                            <h3 class="box-title">Ultimos 3 Registrados</h3>

                            <div class="table-responsive">
                                <table class="table ">
                                    <thead>
                                    <tr>
                                        <th>Nombre</th>
                                        <th>Email</th>
                                        <th>Fecha</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                    $query = $conn->prepare("SELECT * FROM users order by id DESC LIMIT 3");
                                    $query->execute();
                                    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
                                    ?>
    								$fecha = str_replace('-', '/', date("d-m-Y", strtotime($row['user_register'])));
                                    ?>
                                
                                        <tr>
                                            <td class="txt-oflo"><img src="<?= xc_public('avatars/44/' . $row['user_thumb']) ?>" alt="<?php echo $row['user_nick']; ?>" class="img-circle bg-theme" width="40"> <?php echo $row['user_nick']; ?></td>
                                            <td><span class="label label-info label-rounded"><?php echo $row['user_email']; ?></span> </td>
                                            <td class="txt-oflo"><span class="label label-success label-rounded"><?php echo $row['user_register']; ?></span></td>
                                        </tr>
                                    <?php } ?>

                                    </tbody>
                                </table>
                                <a href="users">Ver todos los Usuarios</a>
                            </div>
                           </div>

                         </div>
        </div>
                        </div>
                    </div>
                </div>

    <?php include($admin_dir . "/footer.php"); ?>
<?php
}
