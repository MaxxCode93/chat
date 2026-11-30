<?php
require_once __DIR__ . '/../bootstrap.php';

function id(string $id): void
{
    require_once XC_ROOT . '/app/config/config.php'; 
    $msg='';
    if($id !== '')
    { 
    
    $get_new_mail = $db->query("SELECT * FROM users WHERE id='$id'");
    $fetchmail = $get_new_mail->fetch_array(MYSQLI_ASSOC);
    $mail = $fetchmail['new_email'];

    if ($get_new_mail->num_rows==0 || $mail==''){ 
    $msg ="Usted no ha solicitado cambiar su email!"; 
    }else{
    $db->query("UPDATE users SET user_email='".$mail."' WHERE id='".$id."'");
    $db->query("UPDATE users SET new_email='' WHERE id='".$id."'");
    $msg ="Email cambiado correctamente!";
    }
    }else
    {
    $msg ="Error comprobando datos!";
    }

    ?>
    <!DOCTYPE html>
    <html lang="es" dir="ltr">
    <head>
    <title>CyberOne - Cambio de Email</title>
    		<meta charset="utf-8">
    		<meta http-equiv="X-UA-Compatible" content="IE=edge" />
    		<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

    		<meta name="title" content="Invitado - &Uacute;nete a nuestra comunidad" />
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
    							<a class="navbar-brand navbar-left"><i class="" style="color: white;"></i>Cambio de Email</a>	
							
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
