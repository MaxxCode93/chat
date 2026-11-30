<?php
require_once __DIR__ . '/../bootstrap.php';

function id(string $id): void
{
    require_once XC_ROOT . '/app/config/database.php'; 
    require_once XC_ROOT . '/app/lib/helpers.php'; 
    require_once XC_ROOT . '/app/lib/Mailer/Send_Mail.php';

    $msg='';
    if($id !== '')
    {
    	$id_us=$id;
	
    	$query_code="SELECT * FROM users WHERE id=:id_us";
    	$query = $conn->prepare($query_code);
        $query->bindParam(':id_us', $id_us, PDO::PARAM_INT);
        $query->execute(); 
        $fetchcode = $query->fetch(PDO::FETCH_ASSOC);
        $code= $fetchcode['code'];

    if($code==1){
        $num = $query->rowCount();  
    if($num > 0){
        $config = "SELECT * FROM config";
        $query_c = $conn->prepare($config);  
        $query_c->execute(); 
        $fetchconfig = $query_c->fetch(PDO::FETCH_ASSOC);
        $host = $fetchconfig['smtp_host'];
        $user = $fetchconfig['smtp_user'];
        $pass = $fetchconfig['smtp_pass'];
        $port= $fetchconfig['smtp_port'];
        $secure = $fetchconfig['smtp_secure'];

        $recover_p = "recover_pass";
        $query_m = "SELECT code FROM mail_templates WHERE name=:recover_p";
        $query1 = $conn->prepare($query_m);  
        $query1->bindParam(':recover_p', $recover_p, PDO::PARAM_STR);
        $query1->execute(); 
 
     while ($row = $query1->fetch(PDO::FETCH_ASSOC)) {
        $code = $row['code'];
     }
        $query_conf="SELECT * FROM system WHERE item='site_name'";
        $queryc = $conn->prepare($query_conf);
        $queryc->execute();
        $fetchconf = $queryc->fetch(PDO::FETCH_ASSOC);
        $name= $fetchconf['content'];
	
        $config_mail = "SELECT * FROM users WHERE id=:id_us";
        $query2 = $conn->prepare($config_mail);
        $query2->bindParam(':id_us',$id_us,PDO::PARAM_INT);
        $query2->execute();
        $fetchconfig_mail= $query2->fetch(PDO::FETCH_ASSOC);
        $email_us = $fetchconfig_mail['user_email'];
 
        $newpass=crear_newpass();
        $newpassmd5=xc_hash($newpass);

        $to=$email_us;
        $subject="Recuperar Clave";
        $user_pass = $newpass;
        $body = $body->html;
        $body= $code;
        $body = str_replace('{var_site_name}', $name, $body);
        $body = str_replace('{var_user_pass}', $user_pass, $body);
        Send_Mail($to,$subject,$body,$host,$user,$pass,$port,$secure);

        // Nota: la nueva clave se guarda con password_hash() (ver app/lib/Password.php)
        $query_up = "UPDATE users SET user_passw=:newpassmd5, code=:user_pass WHERE id=:id_us";
        $query3 = $conn->prepare($query_up);
    	$query3->bindParam(':id_us',$id_us,PDO::PARAM_INT);
    	$query3->bindParam(':newpassmd5',$newpassmd5,PDO::PARAM_STR);
    	$query3->bindParam(':user_pass',$user_pass,PDO::PARAM_STR);
        $query3->execute();
 
        $msg="Confirmacion de cambio de clave verificada, revisa tu email, te hemos enviado una nueva clave.";
    }else{
    	$msg ="Error verificando los datos!";
        }
    }else{
    	$msg ="Usted no ha solicitado la recuperacion de su cuenta o el enlace ha caducado!";
        }
    }else
        {
    	$msg ="Error verificando los datos!";
        }
    
    ?>
    <!DOCTYPE html>
    <html lang="es" dir="ltr">
    <head>
    <title>CyberOne - Recuperacion de Cuenta</title>
    		<meta charset="utf-8">    
    		<meta http-equiv="X-UA-Compatible" content="IE=edge" />
    		<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

    		<meta name="description" content="Descubre, participa, y conoce amigos de todas partes! Somos CyberOne, nueva comunidad para tu disfrute, no esperes mas y &uacute;nete ya!" />
    		<meta name="keywords" content="CyberOne, Chat, Chat gratis" />
    		<meta name="author" content="CyberOne" />

    		<meta name="robots" content="index, follow" />
    		<meta name="googlebot" content="index, follow" />

    		<link rel="shortcut icon" type="image/png" href="<?= xc_asset('img/favicon.png') ?>" />
	
		
    		<link type="text/css" rel="stylesheet" href="<?= xc_asset('css/bootstrap.min.css') ?>" />
		
    		<link type="text/css" rel="stylesheet" href="<?= xc_asset('fonts/open_sans/open-sans.css') ?>" />
    		<link type="text/css" rel="stylesheet" href="<?= xc_asset('css/v4/main.css') ?>" />

     </head>

    	<body app-view="index">
	
    	<header>
    			<nav class="navbar navbar-default navbar-fixed-top" role="navigation">
    				<div id="mynavbar" class="container">
    					<a class="navbar-brand hidden-xs"><i class="icon-speech" style="color: white;"></i> CyberOne    -</a>		
					
					
    						<ul class="nav navbar-nav navbar-center">
    							<a class="navbar-brand navbar-left"><i class="" style="color: white;"></i>Recuperacion de Cuenta</a>	
							
    								</ul>									
    							</li>
    						</ul>
					
    				</div>			
    			</nav>
    		</header>
    		<div class="container">	
    			<div class="log-false">
    				<div class="container">
					
    					<div class="row">
    						<div class="col-lg-12 portada_top" style="overflow: hidden;">
    							<div class="col-lg-8 animated fadeInLeft">
								
    			<h4><?php echo $msg; ?></h4>
    			<br>
    			<a href="<?= xc_url() ?>" role="button" class="">Regresar al Sitio</a>
    							</div>
    	</body>	
	
    	<script type="text/javascript" src="<?= xc_asset('js/jquery-3.4.1.min.js') ?>"></script>
    	<script type="text/javascript" src="<?= xc_asset('js/jquery.min.js') ?>"></script>
    	<script type="text/javascript" src="<?= xc_asset('js/bootstrap.min.js') ?>"></script>
    </html>
<?php
}
