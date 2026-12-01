<?php
require_once __DIR__ . '/../bootstrap.php';

function code(string $code): void
{
    require_once XC_ROOT . '/app/config/config.php';
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    $msg = 'El enlace no es válido o ya fue utilizado. Solicita uno nuevo.';
    // Los códigos de registro y reenvío son aleatorios y de un solo uso.
    if (preg_match('/\A[0-9a-f]{32}\z/', $code)) {
        $empty = '';
        $stmt = $db->prepare('UPDATE users SET estatus=1, code=? WHERE BINARY code=? AND estatus=0 LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('ss', $empty, $code);
            if ($stmt->execute() && $stmt->affected_rows === 1) $msg = 'Tu cuenta ha sido activada!';
            $stmt->close();
        }
    }

    ?>
    <!DOCTYPE html>
    <html lang="es" dir="ltr">
    <head>
    <title>CyberOne - Activacion de Cuenta</title>
    		<meta charset="utf-8">
            <meta name="referrer" content="no-referrer">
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
    							<a class="navbar-brand navbar-left"><i class="" style="color: white;"></i>Activacion de Cuenta</a>	
							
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
    			<a href="<?= xc_url() ?>" role="button" class="">Ir al Sitio</a>
    							</div>
    	</body>	
	
    	<script type="text/javascript" src="<?= xc_asset('js/jquery-3.4.1.min.js') ?>"></script>
    	<script type="text/javascript" src="<?= xc_asset('js/jquery.min.js') ?>"></script>
    	<script type="text/javascript" src="<?= xc_asset('js/bootstrap.min.js') ?>"></script>
    </html>
<?php
}
