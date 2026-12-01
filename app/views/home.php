<!DOCTYPE html>
<html lang="es" dir="ltr">
<head>
<title class="site-name"></title>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=edge" />
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />
		<meta name="title" content="Invitado - &Uacute;nete a nuestra comunidad" />
		<meta name="description" content="Descubre, participa, y conoce amigos de todas partes! Somos CyberOne, nueva comunidad para tu disfrute, no esperes mas y &uacute;nete ya!" />
		<meta name="keywords" content="CyberOne, Chat, Chat gratis" />
		<meta name="author" content="Maxwell" />
		<meta name="robots" content="index, follow" />
		<meta name="googlebot" content="index, follow" />

		<link rel="shortcut icon" type="image/png" href="<?= xc_url('assets/img/favicon.png') ?>" />
	    <link rel="stylesheet" href="<?= xc_url('assets/plugins/alertify/alertify.css') ?>"/>
        <link rel="stylesheet" href="<?= xc_url('assets/plugins/icofont/icofont.min.css') ?>"/>

		<link type="text/css" rel="stylesheet" href="<?= xc_url('assets/css/animate.min.css') ?>" />
		<link type="text/css" rel="stylesheet" href="<?= xc_url('assets/css/bootstrap.min.css') ?>" />
		<link type="text/css" rel="stylesheet" href="<?= xc_url('assets/css/confirm.min.css') ?>" />
		<link type="text/css" rel="stylesheet" href="<?= xc_url('assets/css/fancybox.min.css') ?>" />
		<link type="text/css" rel="stylesheet" href="<?= xc_url('assets/css/pace.min.css') ?>" />
		<link type="text/css" rel="stylesheet" href="<?= xc_url('assets/css/switchery.min.css') ?>" />
		<link type="text/css" rel="stylesheet" href="<?= xc_url('assets/css/simple-line-icons.css') ?>" />
		<link type="text/css" rel="stylesheet" href="<?= xc_url('assets/css/dataTables.bootstrap.min.css') ?>" />
		<link type="text/css" rel="stylesheet" href="<?= xc_url('assets/fonts/open_sans/open-sans.css') ?>" />
		<link type="text/css" rel="stylesheet" href="<?= xc_asset('css/v4/main.css') ?>" />
		<!-- Capa de tema v5: se carga DESPUÉS de main.css y adapta colores,
		     componentes y detalles de presentación para escritorio y móvil. -->
		<link type="text/css" rel="stylesheet" href="<?= xc_asset('css/v5/theme.css') ?>" />
		<link type="text/css" rel="stylesheet" href="<?= xc_asset('css/v5/login.css') ?>" />
        <link rel="stylesheet" type="text/css" href="<?= xc_url('assets/css/cookieconsent.min.css') ?>" /> 
        <link type="text/css" rel="stylesheet" href="<?= xc_url('assets/css/notifIt.css') ?>">
		<style>
			table.dataTable thead .sorting:after {
			    opacity: 1;
			}
			table.dataTable thead .sorting_asc:after {
			     opacity: 1;
			}
		</style>
 <script>
/* Base pública del sitio: la inyecta index.php. */
window.XC = { base: <?= json_encode(XC_BASE) ?>, url: function (p) { return this.base + '/' + String(p).replace(/^\/+/, ''); } };

/* Token CSRF de la sesión. Se manda con cada petición al gateway para que
   otra web no pueda reutilizar la sesión abierta del usuario. */
window.XC.csrf = <?= json_encode(defined('XC_SECURITY_LOADED') ? xc_csrf_token() : '') ?>;

/* Tema, ANTES de pintar: si se espera al DOMContentLoaded, quien tenga el
   modo oscuro guardado ve un destello blanco en cada carga. */
(function () {
    try {
        var t = localStorage.getItem('xc-theme');
        if (t === 'dark' || t === 'light') {
            document.documentElement.setAttribute('data-theme', t);
        }
    } catch (e) { /* localStorage bloqueado: se queda en automático */ }
})();
</script>
</head>

	<body app-view="index" class="xc-guest">
	
	<header>
			<nav class="navbar navbar-default navbar-fixed-top" role="navigation">
				<div id="mynavbar" class="container">
					<a class="navbar-brand"><span class="xc-brand-mark"><i class="icofont-speech-comments" aria-hidden="true"></i></span><span class="xc-brand-copy"><site class="site">CyberOne</site><small class="xc-brand-caption">Comunidad. Ideas. Conexiones.</small></span></a>
					<!-- --><ul class="nav navbar-search-user navbar-nav navbar-left hidden-xs hidden-sm">
						<li>
							<form class="navbar-form" onsubmit="return false;">
		                        
		                        <input id="search" class="form-control navbar-search" placeholder="Buscar usuario..." type="text">
								
								<div id="search-results" class="dropdown-menu animated fadeInUp dropdown-widget dropdown-open dropdown-search" style="display: none;">
									<div class="dropdown-widget-header">
										Resultados de la b&uacutesqueda
									</div>
									<div class="dropdown-widget-body">
										<div class="loader-search mt10 mb10"></div>
									</div>
								</div>

		                   	</form>
						</li>
					</ul> <!-- -->
					<div class="pull-right">
						<ul class="nav navbar-nav navbar-right">
							<li>
								<a href="#" id="xc-theme-toggle" class="xc-theme-toggle" role="button"
								   title="Cambiar tema" aria-label="Cambiar tema">
									<i class="icofont-ui-theme"></i>
								</a>
							</li>
							<li id="cntonline" class="hidden-sm usonline">
								<a role="button">
									<i class="icofont-users-alt-2" style="margin-right: -2px;"></i><span style="margin-top: -5px;" class="badge bg14">Online </span>
							</a>
							</li>
								<li class="vis register" data-toggle="modal" href="#modal-register" >  <!-- #modal-register style="position: relative;top:2px;" -->
										<a  role="button">			
											<i class="icofont-sign-in" style="margin-right: 5px;"></i>Registrarse
									</a>
							</li>
						
							<li class="opcion dropdown notify hidden"><a class="dropdown-toggle dropdown-mn" data-toggle="dropdown" role="button" aria-haspopup="true" onclick="shownotify();"><i class="icofont-bell-alt"></i>

			<span class="count-notify hidden">0
			</span></a>
			<ul notify="0" class="dropdown-menu notifications dropdown-menu-right animated fadeInUp" style="padding-bottom: 0px;padding-top: 0px;">
			<li style="padding-bottom: 10px;padding-top: 10px;">

<div style="text-align: center"><i class="icofont-bell-alt"></i> No hay Notificaciones
</div></li>
</ul></li>

<li class="opcion dropdown sms hidden"><a class="dropdown-toggle dropdown-mn" data-toggle="dropdown" role="button" aria-haspopup="true" onclick="show_sms();"><i class="icofont-ui-chat"></i>

			<span class="count-sms hidden">0
			</span></a>
			<ul sms="0" id="mensajes"  name="mensajes" class="dropdown-menu mensajes dropdown-menu-right animated fadeInUp" style="padding-bottom: 0px;padding-top: 0px;">
			<li style="padding-bottom: 10px;padding-top: 10px;">

</li>
</ul></li>
<li class="opcion dropdown s_amigos hidden"><a class="dropdown-toggle dropdown-mn" data-toggle="dropdown" role="button" aria-haspopup="true"><i class="icofont-users-alt-4"></i>

			<span class="count-sol-amigos hidden">0
			</span></a>
			<ul amigos="0" id="sol-amigos"  name="sol-amigos" class="dropdown-menu sol-amigos dropdown-menu-right animated fadeInUp" style="padding-bottom: 0px;padding-top: 0px;">
			
			<li style="padding-bottom: 10px;padding-top: 10px;">

</li>
</ul></li>
<!--
<li id="uspreferencias" title="Preferencias" class="opcion preferencias hidden" data-toggle="modal" href="#modal-change-prefer">
							    <a role="button">										
									<i class="icofont-settings" style="margin-right: 5px;"></i> 
								</a>
							</li>
							
							<li id="usperfil" title="Modificar Perfil" class="opcion opciones hidden" data-toggle="modal" href="#modal-change-data">
							    <a  role="button">	
									<i class="icofont-ui-edit" style="margin-right: 5px;"></i>
							</a>
							</li> -->
							<li id="view_user_list" show="0" class="opcion hidden">
								<a role="button">
									<i class="icofont-users" style="font-size: 16px;"></i>							
								</a>
							</li>
							<li class="dropdown opcion1 hidden">							
								<a class="dropdown-toggle dropdown-mn" data-toggle="dropdown" role="button" aria-haspopup="true">
									<img id="myavatar" class="img-circle" src="<?= xc_public('avatars/default.png') ?>" width="21" height="21">
									<b id="mynick"></b>
									<b style="margin-left: 8px;" class="caret"></b>
									</a>
								<ul class="dropdown-menu menu-p dropdown-user-opcion dropdown-menu-right animated fadeInUp">
						
									<li class="qban hidden">
										<a onclick="viewban();" role="button">	
											<i class="icofont-ban" style="margin-right: 5px;"></i> Ver Baneados
										</a>
									</li>

									<li class="divider qban hidden"></li>	
									<li class="acp hidden">
										<a onClick="window.open('escritorio')" role="button">	
											<i class="icofont-shield" style="margin-right: 5px;"></i> Admininstraci&oacuten v4.1(Beta)
										</a>
									</li>
									<li class="divider acp hidden"></li>
									<li>
										<a onclick="myemail();" data-toggle="modal" href="#modal-change-data" role="button">										
											<i class="icofont-ui-edit" style="margin-right: 5px;"></i> Editar Perfil
										</a>
									</li>	
									<li class="divider"></li>
                           <li>
										<a data-toggle="modal" href="#modal-change-prefer" role="button">										
											<i class="icofont-settings" style="margin-right: 5px;"></i> Preferencias
										</a>
									</li>	
									<li class="divider"></li>
									<li>
										<a data-toggle="modal" href="#changePass" role="button">										
											<i class="icofont-key" style="margin-right: 5px;"></i> Cambiar Contrase&ntilde;a
										</a>
									</li>
									<li id="search-mobile-divider" class="divider"></li>
                                    <li id="search-mobile-li"><a data-toggle="modal" href="#buscar_mobile" role="button"><i class="icofont-ui-search" style="margin-right: 5px;"></i> Buscar Usuario</a>
									</li>
									<li class="divider"></li>
									<li onclick="show_send_mess();"><a data-toggle="modal" href="#sms_u" role="button"><i class="icofont-ui-messaging" style="margin-right: 5px;">
									</i> Dejar un Mensaje</a>
									</li>
									<li class="divider"></li>	
	<li onclick="ver_mis_amigos();"><a data-toggle="modal" href="#list_amigos" role="button"><i class="icofont-users-alt-4" style="margin-right: 5px;">
									</i> Mis Amigos</a>
									</li>
									<li class="divider"></li>
									<li>
										<a data-toggle="modal" href="#estatus_privis" role="button">	
											<i class="icofont-ui-user-group" style="margin-right: 5px;"></i> Estatus & Privilegios
										</a>
									</li>
									<li class="divider"></li>	
									<li>
										<a data-toggle="modal" href="#terminos_de_uso" role="button">	
											<i class="icofont-book" style="margin-right: 5px;"></i> Reglamento
										</a>
									</li>
									
										 <li class="divider"></li>
									<li>
										<a href="javascript:close();" role="button">										
											<i class="icofont-logout" style="margin-right: 5px;"></i> Desconectarme
										</a>
									</li>							
								</ul>									
							</li>
						</ul>
					</div>			
				</div>			
			</nav>
		</header>
		
		<div class="login-shell">
            <main class="log-false xc-landing" id="xc-landing">
                <div class="xc-landing-inner">
                    <div class="xc-landing-grid">
                        <section class="xc-hero" aria-labelledby="xc-hero-title">
                            <div class="xc-eyebrow"><i class="icofont-star" aria-hidden="true"></i> Una comunidad, muchas conversaciones</div>
                            <h1 id="xc-hero-title">Las buenas conversaciones <span>empiezan aquí.</span></h1>
                            <p class="xc-hero-description">Conecta con personas, comparte tus ideas y encuentra nuevas amistades.</p>
                            <ul class="xc-hero-features" aria-label="Nuestra comunidad">
                                <li><span class="xc-feature-icon"><i class="icofont-speech-comments" aria-hidden="true"></i></span><span><strong>Conversa</strong><small>Comparte lo que te inspira</small></span></li>
                                <li><span class="xc-feature-icon"><i class="icofont-users-alt-4" aria-hidden="true"></i></span><span><strong>Conecta</strong><small>Conoce nuevas personas</small></span></li>
                                <li><span class="xc-feature-icon"><i class="icofont-heart" aria-hidden="true"></i></span><span><strong>Participa</strong><small>Una comunidad para todos</small></span></li>
                            </ul>
                            <div class="xc-hero-art" aria-hidden="true">
                                <svg viewBox="0 0 640 240" role="presentation" focusable="false">
                                    <ellipse class="xc-art-orbit" cx="302" cy="121" rx="228" ry="78" transform="rotate(-17 302 121)" />
                                    <ellipse class="xc-art-orbit xc-art-orbit-faint" cx="305" cy="124" rx="194" ry="65" transform="rotate(17 305 124)" />
                                    <circle class="xc-art-dot xc-art-dot-a" cx="94" cy="93" r="9" /><circle class="xc-art-dot xc-art-dot-b" cx="494" cy="59" r="13" />
                                    <circle class="xc-art-dot xc-art-dot-c" cx="462" cy="176" r="8" /><circle class="xc-art-dot xc-art-dot-d" cx="161" cy="183" r="12" />
                                    <path class="xc-art-bubble" d="M225 61h154a51 51 0 0 1 51 51v14a51 51 0 0 1-51 51h-73l-40 25v-25h-41a51 51 0 0 1-51-51v-14a51 51 0 0 1 51-51z" />
                                    <path class="xc-art-line" d="M222 103h123M222 125h88M222 147h58" />
                                    <path class="xc-art-bubble-small" d="M395 131h58a36 36 0 0 1 36 36v3a36 36 0 0 1-36 36h-12l-22 15v-15h-24a36 36 0 0 1-36-36v-3a36 36 0 0 1 36-36z" />
                                    <circle class="xc-art-small-dot" cx="399" cy="168" r="5"/><circle class="xc-art-small-dot" cx="421" cy="168" r="5"/><circle class="xc-art-small-dot" cx="443" cy="168" r="5"/>
                                </svg>
                            </div>
                        </section>

                        <section class="portada_top xc-login-card" aria-labelledby="xc-login-title">
                            <div class="xc-login-heading">
                                <span class="xc-login-mark" aria-hidden="true"><i class="icofont-speech-comments"></i></span>
                                <div><h2 id="xc-login-title">Bienvenido de vuelta</h2><p>Tu comunidad te está esperando.</p></div>
                            </div>
                            <form class="form_signin xc-login-form" autocomplete="on" role="form">
                                <label for="log_us">Usuario</label>
                                <div class="xc-login-field">
                                    <i class="icofont-user" aria-hidden="true"></i>
                                    <input id="log_us" type="text" name="user_nick" class="form-control" placeholder="Tu usuario" autocomplete="username" required>
                                </div>
                                <label for="log_passw">Contraseña</label>
                                <div class="xc-login-field">
                                    <i class="icofont-lock" aria-hidden="true"></i>
                                    <input id="log_passw" type="password" name="user_passw" class="form-control" placeholder="Tu contraseña" autocomplete="current-password" required>
                                    <button type="button" class="xc-password-toggle" id="xc-password-toggle" aria-controls="log_passw" aria-label="Mostrar contraseña" aria-pressed="false"><i class="icofont-eye" aria-hidden="true"></i></button>
                                </div>
                                <div class="xc-forgot"><a data-toggle="modal" href="#modal-rpassw">¿Olvidaste tu contraseña?</a></div>
                                <button type="submit" class="login__submit btn btn-block btn-red xc-login-submit">Entrar al chat <i class="icofont-arrow-right" aria-hidden="true"></i></button>
                                <div id="error_login" class="alert alert-danger hidden" role="alert"></div>
                            </form>
                            <div class="xc-login-divider"><span>o</span></div>
                            <div class="xc-signup"><a data-toggle="modal" href="#modal-register">Crear cuenta</a><p>¿Eres nuevo por aquí? Únete a la conversación.</p></div>
                        </section>
                    </div>

                    <section class="xc-community" aria-labelledby="xc-community-title">
                        <div class="xc-community-heading">
                            <div><h2 id="xc-community-title">Nuestra comunidad</h2><p id="xc-community-status" role="status" aria-live="polite">Consultando los datos de la comunidad…</p></div>
                            <button type="button" id="xc-refresh-stats" title="Actualizar datos de la comunidad" disabled><i class="icofont-refresh" aria-hidden="true"></i> Actualizar</button>
                        </div>
                        <div class="xc-community-grid">
                            <div class="xc-community-metric"><div class="xc-metric-label"><span class="xc-online-dot" aria-hidden="true"></span> En línea</div><strong id="xc-online-count">—</strong><small>En la última consulta</small></div>
                            <div class="xc-community-metric"><div class="xc-metric-label"><i class="icofont-users-alt-4" aria-hidden="true"></i> Miembros</div><strong id="xc-member-count">—</strong><small>Cuentas registradas</small></div>
                            <div class="xc-community-ranking"><h3><i class="icofont-trophy" aria-hidden="true"></i> Ranking de miembros</h3><p class="xc-ranking-caption">Por contador de mensajes; puede incluir transferencias</p><ol id="xc-ranking"><li class="xc-empty">Cargando ranking…</li></ol></div>
                            <div class="xc-community-staff"><h3><i class="icofont-shield-alt" aria-hidden="true"></i> Staff conectado</h3><ul id="xc-staff"><li class="xc-empty">Consultando…</li></ul></div>
                        </div>
                    </section>
                    <footer class="xc-landing-footer"><span><strong class="xc-site-name">CyberOne</strong> · Tu comunidad para conectar</span><a data-toggle="modal" href="#terminos_de_uso">Reglamento</a><span>Powered by CyberOne</span></footer>
                </div>
            </main>
        </div>

		<div class="container-fluid">
			<div class="log-true" style="display: none;">
				<div class="row">
					<div class="navbar-header header-start">
						<div class="header-privados">
							
							<!-- zone table active -->
							<ul id="zone-header" class="list-inline list-unstyled">
								
								<li zone="0" class="active">
									<img src="<?= xc_url('assets/img/home.png') ?>" class="img-circle" width="44" height="42">
								</li>
							
							</ul>
							<!-- end zone table active -->

						</div>
						<div class="header-usuario">
							<!--(?) <i class="icon-people"></i>-->
						</div>
					</div>
					<div class="row" id="main-z">
						
						<!-- user list -->
						<aside class="user-list"> </aside>
						<!-- end user list -->

						<!-- view profile -->
						<aside id="profile_view" class="view-profile animated">
							<div class="about clearfix">
								<div class="thumb">
									<div class="avatar">
										<div class="avatar-image" alt="Cargando.."></div>
									</div>		
								</div>
								<div class="id_us" id="id_us"></div>
									<div class="info">
									<h4>
										<span class="unamenick">Unamenick</span> <small>[level]</small>
									</h4>
									<p>
										<small class="data">Sexo, ??? a&ntilde;os</small>
									</p>
									<p id="us_sms">
										<small class="usr_sms">Mensajes: ???</small>
									</p>
									<p>
										<small class="t_amigos">Amigos: ???</small>
									</p>
								</div>
								<nav>							
									<button type="button" user-id="" class="init-charla btn btn-primary btn-block"><i class="icofont-speech-comments"></i> Iniciar Conversaci&oacute;n</button>
									<div class="extra1"></div>
									<button type="button" id="btn_adda" user-nick="" user-thumb="" class="add-amigo btn btn-primary btn-block"><i class="icofont-plus-circle"></i> Agregar Amigo</button>
									<button type="button" id="btn_cancela" user-nick="" class="cancel-amigo btn btn-info btn-block hidden"><i class="icofont-ban"></i> Cancelar Solicitud</button>
								
									<button type="button" id="btn_view_f" user-nick="" class="ver-amigos btn btn-primary btn-block"><i class="icofont-eye-alt"></i> Ver Amigos</button>
									
<button type="button" user-id="" class="bloking btn btn-danger btn-block"><i class="icofont-ui-block"></i> Ignorar Usuario</button>
									<div class="extra"></div>								
									<button class="login__submit btn btn-default back"><span>Volver Atr&aacutes</span><i class="icofont-caret-right"></i> </button>
								</nav>
							</div>			
						</aside>
						<!-- end view profile -->

						<div class="col-lg-12 col-xs-12 chat-container">
							
							<!-- zona de mensajes -->
							<div id="zone-boddy" class="contenedor" name="zone-boddy">	
								
								<div id="float-mnu">
					             	<div style="width:100%;">Activos en P&uacute;blico</div>
					             	<div id="float-mnu2"></div>
					             	<div style="width:100%;">&Uacute;ltimas Entradas</div>
					             	<div id="float-mnu4"></div>
					            </div>
								
								<!-- publica -->
								<div zone-id="0">
										
									<div class="app-item">						
										<div class="app-item-msg">
											<span class="tx-gray">*** <site class="site"></site> (c) Powered by <site class="site"></site> - Todos los derechos reservados...</span>
										</div>
									</div>	
									<!-- topic -->
									<div class="app-item">						
										<div class="app-item-msg topic2">
											<span class="tx-system">*** TOPIC: </span> <span class="topic"></span>
										</div>
									</div>												

								</div>

							</div>
							<!-- end zona de mensajes -->
						<div class="footer-start">					
								<ul class="nav navbar-nav navbar-left clearfix">
									<li class="dropup">
									    <button data-toggle="dropdown" class="btn btn-default btn-sm dropdown-toggle" style="border-radius: 20px;"><i class="icon-note"></i><span class="hidden-xs">Texto</span></button>
										<ul class="dropdown-menu dropdown-menu-left dropup-m animated fadeInUp" role="menu" style="border-radius: 20px;"> <li>
									<li>
										<button data-toggle="button" type="button" class="btn btn-format btn-default btn-sm" aria-pressed="false" style="border-radius: 20px;">
					                        <i class="icofont-bold"></i>
					                    </button> <button data-toggle="button" type="button" class="btn btn-format btn-default btn-sm" aria-pressed="false" style="border-radius: 20px;">
					                        <i class="icofont-italic"></i>
					                    </button> <button data-toggle="button" type="button" class="btn btn-format btn-default btn-sm" aria-pressed="false" style="border-radius: 20px;">
					                        <i class="icofont-underline"></i>
					                    </button><input style="border-radius: 20px;" type="color" class="btn btn-format btn-default attcolor btn-xs" value="#000000">
									</li>
									</li>
									</ul>
									<li class="dropup">
										<button id="showemojis" type="button" data-toggle="dropdown" class="btn btn-default btn-sm dropdown-toggle" style="border-radius: 20px;">
											<i class="icon-emotsmile"></i> <span class="hidden-xs"> Emoticons</span>
					                    </button>
					                    <ul class="dropdown-menu dropdown-menu-left emojis dropup-m animated fadeInUp" role="menu"></ul>
									</li>
									<li class="dropup">
										<button id="showemot" type="button" data-toggle="dropdown" class="btn btn-default btn-sm dropdown-toggle" style="border-radius: 20px;">
											<i class="icon-present"></i> <span class="hidden-xs"> Gif</span>
					                    </button>
					                    <ul class="dropdown-menu dropdown-menu-left emoticons dropup-m animated fadeInUp" role="menu"></ul>
									</li>
									<li class="dropup">
									    <button id="showstick" type="button" data-toggle="dropdown" class="btn btn-default btn-sm dropdown-toggle" aria-expanded="false" style="border-radius: 20px;">
									<i class="icon-fire"></i>
									<span class="hidden-xs" style="border-radius: 20px;"> Stickers</span> 
									    </button> 
									<ul class="dropdown-menu dropdown-menu-left stickers dropup-m animated fadeInUp" role="menu"></ul>
									</li>
									<li class="dropup hidden-sm">
									    <button id="addfile" type="button" data-toggle="dropdown" class="btn btn-default btn-sm dropdown-toggle" style="border-radius: 20px;"><i class="icon-camera"></i> 
										<span class="hidden-xs" style="border-radius: 20px;"> Fotos</span> </button>
					                    <ul class="dropdown-menu dropdown-menu-left adjuntos dropup-m animated fadeInUp" role="menu">
					                    	<table class="table" style="margin-bottom: 0px;">
					                    		<thead>
					                    			<tr>
					                    				<th>
					                    					<button type="button" class="btn btn-block btn-sm btn-primary btn-upload-file" onclick="$('#upl-fil').trigger('click');">Subir Foto</button>
					                    					<form action="<?= xc_url('subir/avatar') ?>" id="form-upload" enctype="multipart/form-data" method="post">
					                    						<input type="file" name="file" id="upl-fil" class="form-control hidden" onchange="$('#form-upload').submit();">
					                    						<input id="upload_sess" name="sess" type="text" class="hidden" value="">
					                    					</form>
					                    				</th>
					                    			</tr>
					                    		</thead>
					                    		<tbody id="files_contens">
					                    		</tbody>
					                    	</table>
					                    </ul>
									</li>
									
									<li class="dropup hidden-sm">
									    <button id="addaudio" type="button" data-toggle="dropdown" class="btn btn-default btn-sm dropdown-toggle" style="border-radius: 20px;"><i class="icon-microphone"></i> 
										<span class="hidden-xs" style="border-radius: 20px;"> Audio</span> </button>
					                  
                                          <ul class="div-audio dropdown-menu dropdown-menu-left adjuntos dropup-m animated fadeInUp" role="menu">
					              
	                                         <table class="table" style="margin-bottom: 0px;">
					                    		<thead>
					                    			<tr>
					                    				<th>
					                    					 <div>
                                                                  <select name="listaDeDispositivos" id="listaDeDispositivos"></select>
																  <li class="divider"></li>	
                                                                   <p id="duracion"></p>
																   <li class="divider"></li>	
                                                                   <button class="rec_button" id="btnComenzarGrabacion"><i class="icon-microphone"></i></button>
                                                                   <button class="rec_button_stop" id="btnDetenerGrabacion"><i class="icofont-upload"></i></button>             
                                                             </div>
					                    				</th>
					                    			</tr>
					                    		</thead>
												<tbody id="audio_contens">
					                    		</tbody>
					                    	</table>
					
					                    </ul>
					              
								</li>
								
                             </li>
									 <li class="dropup hidden-sm">
										<button id="addytb" type="button" data-toggle="dropdown" class="btn btn-warning btn-sm dropdown-toggle" style="border-radius: 20px;">
											<i class="icon-social-youtube"></i> <span class="hidden-xs">YouTube</span>
					                    </button>
										
										
										
										<ul id="cartelito"class="dropdown-menu dropdown-menu-left adjuntos dropup-m animated fadeInUp" role="menu">
					                    	<table class="table" style="margin-bottom: 0px;">
					                    		<thead>
					                    			<th>
													
												<div id="wrapper">
																								
													 <div class="input-group-inline">
													 													
													<input id="texturl" type="url" class="form-control" placeholder="https://www.youtube.com" required>
													<input type="button" class="btn btn-danger btn-sm btn-block" id="sendvideo" onclick="sendvideo();"value="Compartir Video"></input>
													
													</div>
																								
												</div>
			                   				</th>
					                    			
					                    		</thead>
					                    		
					                    	</table>
					                    </ul>
                                     </li> 
									<li class="dropup hidden-xs">
										<button onclick="showrating(this);" show="0" type="button" data-toggle="dropdown" class="btn btn-default btn-sm dropdown-toggle" style="border-radius: 20px;">
											<i class="icon-chart"></i> <span class="hidden-xs">Ranking</span>
					                    </button>
					                    <ul class="dropdown-menu dropdown-menu-right rating dropup-m" role="menu">
					                    	<div class="loader-up-avatar mt10 mb10"></div>
					                    </ul>
									</li>
									
									<li class="pull-right" style="padding-right: 6px;">
										<small style="font-size:11px;">
											<span id="xconect" name="xconect">!! </span> 
											
											(<span class="xpin">-5</span>)<span class="hidden-xs"> Lag:<span class="xlag">0.024</span></span>
										</small>
									</li>
								</ul>
								<div class="col-md-12">
									<div class="row">
										<div class="input-group">		        
									       	<input type="text" id="tx-mess" maxlength="200" placeholder="Escriba su mensaje aqui..." style="border-radius: 20px;" class="form-control">
									        <span class="input-group-btn"><button type="button" class="btn xc-send" onclick="send_message();" aria-label="Enviar mensaje"><i class="icofont-paper-plane" aria-hidden="true"></i></button></span>
									    </div>
									</div>
									
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Login -->
		<div class="modal fade" id="modal-login">
			<div class="modal-dialog login">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
						<h4 class="modal-title"></i> Acceder</h4>
					</div>
					<div class="modal-body">
						<form class="form_signin" autocomplete="on" role="form">
		                    <div style="margin-bottom: 10px" class="input-group">
                            <span class="input-group-addon"><i class="icon-user"></i></span>
                              <input id="modal_log_us" type="text" class="form-control" name="user_nick" placeholder="Usuario" aria-label="Usuario" autocomplete="username" required>
                        </div>
                        <div style="margin-bottom: 10px" class="input-group">
                            <span class="input-group-addon"><i class="icon-lock"></i></span>

                            <input id="modal_log_passw" type="password" class="form-control" name="user_passw" placeholder="Contraseña" aria-label="Contraseña" autocomplete="current-password" required>
                        </div>               
		                    
		                    <button type="submit" class="login__submit btn btn-block btn-red">Iniciar</button>                                        
                                    <a class="login__submit btn btn-block btn-default btn-rpass" data-toggle="modal" data-dismiss="modal" href="#modal-rpassw" id="rpass_button">Recuperar Clave</a>  
		                     <!--  error -->
		                    <div id="error_login_modal" class="alert alert-danger hidden" style="margin-top: 10px;margin-bottom: 0px;" role="alert"></div>
		                    <!-- error -->
		                </form>
					</div>
				</div>
			</div>
		</div>
                
                <div class="modal fade" id="modal-rpassw">
			<div class="modal-dialog login">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
						<h4 class="modal-title"><i class="icon-lock"></i> Recuperar Clave</h4>
					</div>
					<div class="modal-body">
						<form class="form_rpass" autocomplete="on" a role="form">
		                    <div style="margin-bottom: 10px" class="input-group">
                            <span class="input-group-addon"><i class="icofont-envelope"></i></span>
                              <input id="email_us" type="email" class="form-control" name="email_us" value="" placeholder="Escriba su correo" required>                                        
                        </div>
   
		                    <button type="submit" class="login__submit btn btn-block btn-red">Recuperar</button> 
                           <!-- <a class="btn btn-block btn-rpass" data-toggle="modal" data-dismiss="modal" href="#modal-rcode">Re-Enviar Codigo de Activacion</a> -->						

		                    <!-- error -->
		                    <div class="alert alert-danger hidden" style="margin-top: 10px;margin-bottom: 0px;" role="alert"></div>
		                    <!-- error -->
		                </form>
					</div>
				</div>
			</div>
		</div>
		
		<div class="modal fade" id="modal-rcode">
			<div class="modal-dialog login">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
						<h4 class="modal-title"><i class="icon-key"></i> Enviar Nuevo Codigo</h4>
					</div>
					<div class="modal-body">
						<form class="form_rcode" autocomplete="on" a role="form">
		                    <div style="margin-bottom: 10px" class="input-group">
                            <span class="input-group-addon"><i class="icon-envelope"></i></span>
                              <input id="r_email_us" type="email" class="form-control" name="r_email_us" value="" placeholder="Escriba su correo" required>                                        
                        </div>
   
		                    <button type="submit" class="btn btn-block btn-red">Enviar</button>                                        

		                    <!-- error -->
		                    <div class="alert alert-danger hidden" style="margin-top: 10px;margin-bottom: 0px;" role="alert"></div>
		                    <!-- error -->
		                </form>
					</div>
				</div>
			</div>
		</div>

		<div class="modal fade" id="modal-register">
			<div class="modal-dialog login">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
						<h4 class="modal-title"><i class="icon-plus"></i> Crear Cuenta</h4>
					</div>
					<div class="modal-body">
						<form class="form_signup" method="post" autocomplete="off" role="form">
								  		<div style="margin-bottom: 10px" class="input-group"><span class="input-group-addon"><i class="icon-user"></i></span> 
                                                                                <input id="reg_us" name="user_nick" maxlength="16" minlength="3" type="text" class="form-control" placeholder="Nombre de usuario" required=""> 
                                                                                </div>
					                   <div style="margin-bottom: 10px" class="input-group"><span class="input-group-addon"><i class="icon-lock"></i></span> 
								  			<input id="reg_passw" name="user_passw" minlength="6" type="password" class="form-control" placeholder="Ingrese una contrase&ntilde;a" required="">                    
					                    </div>
					                    <div style="margin-bottom: 10px" class="input-group"><span class="input-group-addon"><i class="icon-lock"></i></span> 
								  			<input id="reg_passw_reper" name="user_passw_reper" minlength="6" type="password" class="form-control" placeholder="Repita la contrase&ntilde;a ingresada" required="">                    
					                    </div>
					                    <div style="margin-bottom: 10px" class="input-group"><span class="input-group-addon"><i class="icon-envelope"></i></span> 
								  			<input id="reg_email" name="user_email" minlength="6" type="email" class="form-control" placeholder="Escriba su email" required="required">                    
					                    </div>
					                    <div style="margin-bottom: 10px" class="input-group"><span class="input-group-addon"><i class="icon-pin"></i></span> 
					                    	<input type="number" id="reg_age" name="user_age" class="form-control" value="" min="12" max="75" step="1" required="required" placeholder="Edad">
					                    </div>	
					
					                   <div style="margin-bottom: 10px" class="input-group"><span class="input-group-addon"><i class="icon-people"></i></span> 
								  			<select id="reg_sex" name="user_sexo" class="form-control uneditable-input">
								  				<option value="?" selected="">Seleccione su sexo:</option>
								  				<option value="m">Hombre</option>
								  				<option value="f">Mujer</option>
								  			</select>                    
					                    </div>                             <br>
					                    <p>
				                            <small>
				                            Al Registrarte, aceptas nuestros <a data-toggle="modal" href="#terminos_de_uso" role="button">T&eacuterminos de Uso</a>
				                            </small>
				                        
									  	<div class="form-group">
									  		<button type="submit" class="login__submit btn btn-block btn-red">Registrarme</button>
									  	</div>		  	
									</form>	
					</div>
				</div>
			</div>
		</div>

		<div class="modal fade" id="uban">
			<div class="modal-dialog medium">
				<div class="modal-content">
					<div class="modal-header">
						<h4 class="modal-title"></h4>
					</div>
					<div class="modal-body">
						<form class="form-horizontal" role="form">				
								<div id="form_uban" class="form-group" style="margin-bottom:0px;">
									<div class="col-md-12">
										<input type="number" id="uban_kill" class="hidden" value="">
										<input type="number" id="uban_user" class="hidden" value="">
										<textarea id="uban_motiv" class="form-control" rows="3" required="required">No moleste a los dem&aacute;s...</textarea>
									</div>	
								</div>
						</form>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
						<button type="button" onclick="$('#form_uban').submit();" class="btn btn-primary"></button>
					</div>
				</div>
			</div>
		</div>
		
		<!-- modal buscar mobile-->
		<div class="modal fade" id="buscar_mobile">
			<div class="modal-dialog medium">
				<div class="modal-content">             <form class="navbar-form-mobile-search navbar-form" onsubmit="return false;">
		                        <h4 class="modal-title"><i class="icofont-ui-search" style="margin-right: 5px;"></i>Buscar Usuario</h4>
		<div class="div-separator-buscar"></div>
		                        <input id="search-mobile" class="buscar form-control navbar-search" placeholder="Buscar usuario..." type="text">
								
								<div id="search-results-mobile" class="dropdown-menu animated fadeInUp dropdown-widget dropdown-open dropdown-search-mobile" style="display: none;">
									<div class="dropdown-widget-header">
										Resultados de la b&uacutesqueda
									</div>
									<div class="dropdown-widget-body">
										<div class="loader-search-mobile mt10 mb10"></div>
									</div>
								</div>
		              	</form>
					</div>
			</div>
	</div>
		
		<!-- modal change data -->
		<div class="modal fade" id="modal-change-data">
			<div class="modal-dialog medium">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
						<h4 class="modal-title"><i class="icofont-ui-edit" style="margin-right: 5px;"></i> Modificar perfil</h4>
					</div>
					<div class="modal-body" style="padding-bottom: 0px;">
					
					<div class="text-center avatar-up">
 <div class="js-upload-avatar">
					
								<div class="loader-up-avatar" style="position: relative;top:80px;"></div>
							</div>
							<img id="tx-pflth" src="<?= xc_public('avatars/default.png') ?>" class="img-circle" width="125" height="125"></img>
						
						<form id="form-change-avatar" action="<?= xc_url('subir/avatar') ?>" enctype="multipart/form-data" method="post">
							<input class="change-avatar-file form-control" type="file" name="avatar" onchange="$('#form-change-avatar').submit();">
							<input id="thumb_sess" name="sess" type="text" class="hidden" value="">
						</form>	
					</div>
					<br>
						<form class="form-horizontal form_changedata" role="form">
								<div class="form-group">
									<div class="col-sm-12">
										<label for="edad"><i class="icofont-birthday-cake"></i> Edad:</label>
										<input type="number" id="tx-pflage" name="edad" class="form-control" value="" min="12" max="75" step="1" required="required" title="">
									</div>
								</div>	
								<div class="form-group">
									<div class="col-sm-12">
										<label for="sexo"><i class="icofont-users-alt-4"></i> Sexo:</label>
										<select name="sexo" id="tx-pflsex" class="form-control">
											<option value="m">Hombre</option>
											<option value="f">Mujer</option>
										</select>
									</div>
								</div>	
								<div class="form-group">
									<div class="col-sm-12">
										<label for="status"><i class="icofont-chat"></i> Estado:</label>
										<select name="status" id="tx-pflstatu" class="form-control">
											<option value="1">En linea</option>
											<option value="3">Ausente</option>
										</select>
									</div>
								</div>
														<div class="form-group">
									<div class="col-sm-12">
										<label><i class="icofont-envelope"></i> Correo:</label>
										<input placeholder="Agregue un nuevo correo..." type="email" name="tx-email" id="tx-email" class="form-control">
										<small class="email-actual" name="email-actual">Actual: ???</small>
										</div>
								</div>			
								<div class="form-group">
									<div class="col-sm-12">
										<label><i class="icofont-pen-alt-1"></i> Firma:</label>
										<textarea maxlength="255" id="tx-firma" class="form-control"></textarea>
									</div>
								</div>						
								<div class="form-group">
									<div class="col-sm-12">
										<button type="submit" class="login__submit btn btn-block btn-red">Guardar</button>
									</div>
								</div>
						</form>
					</div>
				</div>
			</div>
		</div>

		<!-- modal change preferencias -->
		<div class="modal fade" id="modal-change-prefer">
			<div class="modal-dialog medium">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
						<h4 class="modal-title"><i class="icofont-settings" style="margin-right: 5px;"></i> Preferencias</h4>
					</div>
					<div class="modal-body" style="padding-bottom: 0px;">
						<form class="form-horizontal form_changepref" role="form">
							<div class="form-group">
								<div class="col-md-12">
									<div class="checkbox">
										<label>
											<input id="prefnopv" type="checkbox" value="" data-plugin="switchery" data-color="#2f3e4f" data-size="small">
											&nbsp;&nbsp;<small><b>No aceptar privados</b></small>
										</label>
									</div>
								</div>
							</div>
							<div class="form-group">
								<div class="col-md-12">
									<div class="checkbox">
										<label>
											<input id="prefsound" type="checkbox" value="" data-plugin="switchery" data-color="#2f3e4f" data-size="small">
											&nbsp;&nbsp;<small><b>Sin sonidos</b></small>
										</label>
									</div>
								</div>
							</div>
							
							<div class="form-group">
								<div class="col-sm-12">
									<button type="submit" class="login__submit btn btn-block btn-red">Guardar</button>
								</div>
							</div>
						</form>
					</div>
				</div>
			</div>
		</div>
		
		<!-- modal admin user -->
		<div class="modal fade" id="adminuser">
			<div class="modal-dialog modal-sm">
			    <div class="modal-content">
				    <div class="modal-header">
				        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
				        <h4 class="modal-title">Privilegios de Usuario</h4>
				    </div>
				    <div class="modal-body">
				            <form class="form-horizontal" onsubmit="return false;">
				                <div class="form-group">
					                <div class="row">
				                       	<label class="col-md-4 col-xs-4 control-label" style="padding-top:0px;">Usuario:</label><label class="col-md-8 col-xs-8" id="prof_nick">Usuario:</label>
				                    </div>
				                    <div class="row">
				                        <label class="col-md-4 col-xs-4 control-label">Estrellas</label>
				                        <div class="col-md-4 col-xs-4">
				                            <select id="prof_stars" class="form-control">
				                                <option value="1">1</option>
				                                <option value="2">2</option>
				                                <option value="3">3</option>
				                                <option id="star4" value="4">4</option>
				                                <option id="star5" value="5">5</option>
				                            </select>
				                        </div>
				                    </div>
				                    <div class="row">
				                       	<label class="col-md-4 col-xs-4 control-label">Estatus</label>
				                       	<div class="col-md-7 col-xs-7" id="status_xone"></div>
				                    </div>
								</div>
				                <div class="mypriv">
								   <div class="row">
					                    <div class="checkbox col-md-offset-2 col-xs-offset-2 col-md-10 col-xs-10">
					                        <label class="etiqueta_check">
					                            <input type="checkbox" priv="1"> Ver IP
												<span class="checkmark"></span>
					                        </label>
					                    </div>
					                </div>
					                <div class="row">
					                    <div class="checkbox col-md-offset-2 col-xs-offset-2 col-md-10 col-xs-10">
					                        <label class="etiqueta_check">
					                            <input type="checkbox" priv="2"> Expulsar
												<span class="checkmark"></span>
					                        </label>
					                    </div>
					                </div>
									<div class="row">
					                    <div class="checkbox col-md-offset-2 col-xs-offset-2 col-md-10 col-xs-10">
					                        <label class="etiqueta_check">
					                            <input type="checkbox" priv="4"> Banear
												<span class="checkmark"></span>
					                        </label>
					                    </div>
					                </div>
									<div class="row">
					                    <div class="checkbox col-md-offset-2 col-xs-offset-2 col-md-10 col-xs-10">
					                        <label class="etiqueta_check">
					                            <input type="checkbox" priv="8"> Desbanear
												<span class="checkmark"></span>
					                        </label>
					                    </div>
					                </div>
									<div class="row">
					                    <div class="checkbox col-md-offset-2 col-xs-offset-2 col-md-10 col-xs-10">
					                        <label class="etiqueta_check">
					                            <input type="checkbox" priv="16"> Mutear/Desmutear
												<span class="checkmark"></span>
					                        </label>
					                    </div>
					                </div>
					                <div class="row" id="priv_s_a">
					                    <div class="checkbox col-md-offset-2 col-xs-offset-2 col-md-10 col-xs-10">
					                        <label class="etiqueta_check">
					                            <input type="checkbox" priv="32"> Sub-Admin
												<span class="checkmark"></span>
					                        </label>
					                    </div>
					                </div>   
   							   <div class="row" id="priv_g_e">
					                    <div class="checkbox col-md-offset-2 col-xs-offset-2 col-md-10 col-xs-10">
					                        <label class="etiqueta_check">
					                            <input type="checkbox" priv="64"> Cambiar Grupos/Estrellas
												<span class="checkmark"></span>
					                        </label>
					                    </div>
					                </div>
                                                    <div class="row" id="priv_c_t">
					                    <div class="checkbox col-md-offset-2 col-xs-offset-2 col-md-10 col-xs-10">
					                        <label class="etiqueta_check">
					                            <input type="checkbox" priv="128"> Cambiar Privilegios
												<span class="checkmark"></span>
					                        </label>
					                    </div>
					                </div>
								</div>
				                <input type="hidden" class="field" id="prof_id" />
				            </form> 			      
				    </div>
				    <div class="modal-footer">
				        <label type="button" class="btn btn-default" data-dismiss="modal">Cerrar</label>
				   		<button class="btn btn-primary" onClick="changepriv();">Guardar</button>
				    </div>
				</div>
			</div>
		</div>
		
		<!-- cambiar passw -->
		<div class="modal fade" id="changePass">
			<div class="modal-dialog modal-sm">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
						<h4 class="modal-title"><i class="icofont-lock"></i> Cambiar contrase&ntilde;a</h4>
					</div>
					<div class="modal-body" style="padding-bottom: 0px;">
						<form id="chgpassw" class="form-horizontal" role="form">
					    	
<div class="form-group">    
						      	<label for="changePass1" class="col-sm-3 control-label"> Anterior:</label>
						      	<div class="col-sm-9">
						        	<input type="password" minlength="6" class="form-control" name="changePass1" placeholder="Password" required="required" />
						      	</div>
					      	</div>
					      	<div class="form-group">				      
					      		<label for="changePass2" class="col-sm-3 control-label"> Nueva:</label>
					      		<div class="col-sm-9">
					      			<input type="password" minlength="6" class="form-control" name="changePass2" placeholder="Password" required="required"/>
					      		</div>
					      	</div>
					      	<div class="form-group">				      
					      		<label for="changePass3" class="col-sm-3 control-label"> Repetir:</label>
						      	<div class="col-sm-9">
						        	<input type="password" minlength="6" class="form-control" name="changePass3" placeholder="Password" required="required"/>
						      	</div>	      
					      	</div>	
					      	<div class="form-group">
								<div class="col-sm-12">
									<button type="submit" class="login__submit btn btn-block btn-red">Guardar</button>
								</div>
							</div>			     
					  	</form>
					</div>
				</div>
			</div>
		</div>

		
		<!-- desbanear -->
<div class="modal fade" id="uban_users">
			<div class="modal-dialog large">
				<div class="desban_modal modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
						<h4 class="modal-title"><i class="icofont-ban" style="margin-right: 5px;"></i> Desbanear usuarios</h4>
					</div>
					<div class="modal-body">
<center style="background-color: red;color: white;font-family: bold;">No desbanear usuarios de otros operadores. Las operaciones quedaran registradas.</center>
						<table id="datatable" class="table table-bordered">
                            <thead>
								<th>Desbanear</th>
                                <th>Usuario</th>
                                <th>Ip</th>
                                <th>Operador</th>
                                <th>Motivo</th>
                                <th>Fecha</th>
							</thead>
							<tbody id="users_ban">
								
							</tbody>
						</table>
					</div>
					<div class="modal-footer">
				   		<button class="btn btn-uban btn-primary" onClick="uban_users();">Desbanear</button>
				    </div>
				</div>
			</div>
		</div>
		
<!--<div class="modal fade" id="transf">

					<div class="modal-dialog modal-sm">

					<div class="modal-content">

					<div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button><h4 class="modal-title"><i class="icofont-ui-text-chat" style="margin-right: 5px;"></i> Transferir mensajes</h4>
					</div>

					<div class="modal-body text-center" style="max-height: 450px;overflow: auto;">

					<form id="transferir_msg" class="form-horizontal" role="form"> 

                     <div class="form-group"> 
                     <label for="transf_us" style="text-align: left;" class="col-xs-12 control-label"><i class="icofont-users"></i> Usuarios conectados:
                     </label> 

					<div class="col-sm-12"> 
                  <select class="form-control uneditable-input" id="transf_us" name="transf_us" placeholder="Seleccionar usuario">
                  </select> 
                 </div> 
                 </div> 

<div class="form-group"> 
        <label for="transf_msg" class="col-xs-12 control-label" style="text-align: left;" ><i class="icofont-ui-messaging" style="margin-right: 5px;"></i> Mensajes:</label> 
          <div class="col-sm-12"> 
             <input type="number" class="form-control" id="transf_msg" name="transf_msg" placeholder="Definir cantidad" min="100" max="100000" required="required"/> 
  </div> 
</div> 

<div class="alert alert-info" style="font-size:11px;padding:10px;padding-left:5px;padding-right:5px;"><i class="icofont-exclamation-circle"></i> Cada transferencia le resta <b>1000</b> mensajes
</div> 

<div class="form-group">
  <div class="col-sm-12"><button type="submit" id="submit_transf" class="login__submit btn btn-block btn-red">Transferir</button>
               </div>
             </div> 
           </form>
         </div>
      </div>
    </div>
</div> -->

<!-- Deja Mensaje -->
<div class="modal fade" id="sms_u">

					<div class="modal-dialog modal-sm">

					<div class="modal-content">

					<div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button><h4 class="modal-title"><i class="icofont-ui-messaging" style="margin-right: 5px;"></i> Dejar un Mensaje</h4>
					</div>

					<div class="modal-body text-center" style="max-height: 450px;overflow: auto;">

					<form id="send_msg" class="form-horizontal" role="form"> 

                     <div class="form-group"> 
                     <label style="text-align: left;" class="col-xs-12 control-label"><i class="icofont-user"></i> Amigo:
                    </label> 
                    
					<div id="div_select_us_to_sms" class="col-sm-12"> 
                  <select class="form-control uneditable-input us_to_sms" id="us_to_sms" placeholder="Seleccionar amigo">
                  </select> 
                <!--  <input type="text" class="form-control hidden us_to_smss" id="us_to_smss" placeholder="Nombre exacto del usuario" required/> -->
                 </div> 
         <!--  <li class="divider"></li>     
<button id="seleccionar" class="btn btn-default" disabled><i  class="icofont-ui-user"></i></button><i  class="icofont-bubble-left"></i><i  class="icofont-bubble-right"></i><button id="buscar" class="btn btn-default"><i  class="icofont-ui-search"></i></button> -->
                 </div> 

<div class="form-group"> 
        <label for="sms_to_us" style="text-align: left;" class="col-xs-12 control-label"><i class="icofont-ui-messaging"></i> Mensaje:</label> 
          <div class="col-sm-12"> 
             <textarea maxlength="90" class="form-control" id="sms_to_us" name="sms_to_us" placeholder="Escribe aqui tu mensaje..." required></textarea>
  </div> 
</div> 
<div class="alert alert-info" style="font-size:11px;padding:10px;padding-left:5px;padding-right:5px;"><i class="icofont-exclamation-circle"></i> Solo se les puede dejar mensajes a los <code>usuarios que son tus amigos</code>(maximo <code>90 caracteres</code>). Para dejar a otro usuario buscar su perfil y desde ahi se le envia el mensaje.
</div> 
<div class="form-group">
  <div class="col-sm-12"><button type="submit" id="submit_sms" class="login__submit btn btn-block btn-red">Enviar</button>
               </div>
             </div> 
           </form>
         </div>
      </div>
    </div>
</div>

<!-- Deja Mensaje Directamente -->
<div class="modal fade" id="sms_u_d">

					<div class="modal-dialog modal-sm">

					<div class="modal-content">

					<div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button><h4 class="modal-title"><i class="icofont-ui-messaging" style="margin-right: 5px;"></i> Dejar un mensaje a:</h4>
					</div>

					<div class="modal-body text-center" style="max-height: 450px;overflow: auto;">

					<form id="send_msg_d" class="form-horizontal" role="form"> 

                     <div class="form-group">  
					<div id="div_select_us_to_sms_d" class="col-sm-12"> 
              <img id="user_to_sms_d_foto" class="img-circle" src="" width="95" height="95">
									<br>
<b id="user_to_sms_d_nick"></b>
 <input id="us_to_sms_d" type="text" class="hidden" value="">
 <br>
<div class="modal-footer">  </div> 

<div class="form-group"> 
        <label for="sms_to_us_d" style="text-align: left;" class="col-xs-12 control-label"><i class="icofont-ui-messaging"></i> Mensaje:</label> 
          <div class="col-sm-12">
          <textarea maxlength="90" class="form-control" id="sms_to_us_d" placeholder="Escribe aqui tu mensaje..." required></textarea>
  </div> 
</div> 
<div class="alert alert-info" style="font-size:11px;padding:10px;padding-left:5px;padding-right:5px;"><i class="icofont-exclamation-circle"></i>Maximo <code>90 caracteres</code>.
</div> 
<div class="form-group">
  <div class="col-sm-12"><button type="submit" id="submit_sms_d" class="login__submit btn btn-block btn-red">Enviar</button>
               </div>
             </div> 
           </form>
         </div>
      </div>
    </div>
</div>
  </div>
</div>

<!-- Lista de amigos -->

<div class="modal fade" id="list_amigos">
   <div class="modal-dialog modal-lg-friends">
        <div class="modal-content">

					<div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button><h4 class="modal-title"><i class="icofont-users-alt-4" style="margin-right: 5px;"></i> <tamigos id="title_amigos"> Amigos</tamigos></h4>
					</div>
<div class="modal-body" style="max-height: 450px;overflow: auto;">
 <div id="mis_amigos" class="list-amigos">   </div>

           </form>
         </div>
         <div class="modal-footer">
	     <label type="button" class="btn btn-default" data-dismiss="modal">Cerrar</label>
				    </div>
				</div>
      </div>
    </div>
</div>  

<!-- Staff -->

<div class="modal fade" id="list_staff">
   <div class="modal-dialog modal-lg-friends">
        <div class="modal-content">

					<div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button><h4 class="modal-title"><i class="icofont-users-alt-5" style="margin-right: 5px;"></i><tstaff id="tstaff">Staff</tstaff></h4>
					</div>
<div class="modal-body" style="max-height: 450px;overflow: auto;">
 <div id="my_oper"></div>
<div id="mi_staff" class="list-staff"></div>
           </form>
         </div>
         <div class="modal-footer">
	     <label type="button" class="btn btn-default" data-dismiss="modal">Cerrar</label>
				    </div>
				</div>
      </div>
    </div>
</div>  

		<!-- Reglamento -->
<div class="modal fade" id="terminos_de_uso">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
						<h4 class="modal-title"><i class="icofont-book" style="margin-right: 5px;"></i> T&eacuterminos de Uso</h4>
					</div>
					<div class="modal-body text-center" style="max-height: 450px;overflow: auto;">
						<p>
							<small>
								Estos T&eacuterminos de uso estan basados y estructurados para lograr la satisfacci&oacuten plena de cada usuario que se registre en el Sitio. Sirve de orientaci&oacuten para cada uno de los miembros de este sitio web, donde los mismos tendran a su disposici&oacuten todos los parametros a seguir y cumplir con el fin de avanzar en estados mientras esten inscritos. Lo que se expone a continuaci&oacuten es de estricto cumplimiento tanto por los usuarios como por el equipo de administraci&oacuten del sitio; por lo tanto ning&uacuten usuario podra violar lo establecido en los T&eacuterminos de Uso.
							</small>
						</p>

						<h3>Acerca del Sitio:</h3>
							<small>
								<p>
									1- El desconocimiento del contenido de los T&eacuterminos de Uso por parte del usuario que se registre, en el Sitio, no exime a este de cumplirlo y acatar la totalidad de sus disposiciones.
								</p>

								<p>
									2- Las reglas que a continuaci&oacuten se enumeran acerca de los Usuarios, rigen en todo el sitio, cada Sitio en la red podr&aacute poseer sus propias normas espec&iacuteficas, las cuales no estamos en desacuerdo con ninguna, pero en este caso, se agrega este nuestros T&eacuterminos de Uso, por el cual usted se debe regir mientras este compartiendo en nuestro sitio.
								</p>

								<p>
									3- El objetivo de este chat es propiciar un espacio para el debate de diversos temas de conversaci&oacuten y darles la oportunidad de conocer y ampliar su marco de amistades online.
								</p>

								<p>
									4- Al registrarse se le recomienda no usar como password el mismo nombre de usuario, preferentemente elegir un password complejo, dif&iacutecil de adivinar por otro usuario para evitar la perdida de la cuenta de usuario.
								</p>
							</small>
						

						<h3>Acerca de los Usuarios:</h3>
							
							<small>
								<p>
									Los usuarios registrados en el sitio, estan obligados a aceptar las siguientes condiciones de no serlo asi no se registre:
								</p>

								<p>
									1- Una vez registrados en el sitio, su cuenta es personal e intransferible, y es el propietario de la misma, el m&aacuteximo responsable del uso que se le de a ella.
								</p>

								<p>
									2- No utilizar nombres de usuario vulgares, excluyentes, que infieran de forma directa o no su preferencia sexual, propagandisticos, pol&iacutetico, que puedan prestarse para su interpretaci&oacuten explicita o con un doble sentido (en ambos casos el usuario ser&aacute expulsado del sitio) y la cuenta ser&aacute suspendida o eliminada.
								</p>

								<p>
									3- Esta prohibido cualquier tipo de insulto o amenaza tanto directa como indirecta a cualquier miembro del sitio, acosar, violentar, amenazar o causar molestias a cualquier otro participante, esto ser&aacute motivo de expulsi&oacuten inmediata por cualquier miembro del staff presente en dicho momento.
								</p>

								<p>
									4- Queda terminantemente prohibido hablar de pol&iacutetica tanto en la sala como en los privados ya que este es un sitio para conocer amigos, de serlo asi se tomaran las medidas establecidas por el Staff y se puede llegar hasta hacer una queja a sus proveedores de servicios.
								</p>

								<p>
									5- Esta prohibida la Publicidad de otros sitios en la Sala P&uacuteblica.
								</p>

								<p>
									6- El sub-staff administrativo(<strong class="stt11">Asistentes</strong>, <strong class="stt12">Operadores</strong> y <strong class="stt13">Supervisores</strong>) tiene el permiso para llamar la atenci&oacuten tanto p&uacuteblicamente como en privado a un usuario siempre y cuando ellos lo vean conveniente debido a el incumplimiento de uno de estos par&aacutemetros.
								</p>

								<p>
									7- Si un <strong class="stt15">Administrador</strong> tiene seleccionada la opcion (Ocupado) no debe ser molestado. Ni en sala ni en privado, cualquier duda o sugerencia pueden contactar con el sub-staff que est&aacute para aconsejar, ayudar y orientar a cada miembro del chat.
								</p>

								<p>
									8- Cualquier duda o sugerencia acerca del chat pueden contar con el sub-staff si ellos no pueden solucionar el problema son los encargados de comunicarselo a los <strong class="stt15">Administradores</strong>.
								</p>
							</small>
							
							<h3>Acerca de la Pol&iacutetica de Datos:</h3>
							<small>
								<p>
									1. Nuestro sitio no compartir&aacute o mostrar&aacute la informaci&oacuten personal(digase mensajes, email, edad, fotos, etc.) que usted guarde en el mismo a terceros, solo se permitir&aacute el acceso a sus datos personales cuando lo dicte la ley.
								</p>
								</small>
								
								<h3>Eliminaci&oacuten de Cuentas:</h3>
							<small>
								<p>
									Para proceder a la eliminaci&oacuten de una cuenta se tendr&aacuten en cuenta los siguientes aspectos:
									<br>
									1. Sea decisi&oacuten del propietario y se haya solicitado al equipo administrativo.
									<br>
									2. Sea desici&oacuten del equipo administrativo por incumplir con lo antes expuesto en los T&eacuterminos de Uso.
								</p>
								<p>
								<strong>Nota:</strong> La eliminaci&oacuten de cuentas normalmente contar&aacute con un per&iacuteodo de no m&aacutes de 30 d&iacuteas, iniciados a partir de la fecha solicitud del usuario.
								</p>
								
								</small>
					</div>
				</div>
			</div>
		</div>
		
		<!-- Estatus y Privilegios -->
		<div class="modal fade" id="estatus_privis">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
						<h4 class="modal-title"><i class="icofont-ui-user-group" style="margin-right: 5px;"></i> Estatus y Privilegios</h4>
					</div>
					<div class="modal-body text-center" style="max-height: 450px;overflow: auto;">
						<h3>Requisitos para cambiar su estatus</h3>
							
							<small>
								<p>
								<strong class="stt2">Nivel 1 :</strong> Tener una foto de perfil correcta y 1000 mensajes.
								</p>
								<p>
								<strong class="stt3">Nivel 2 :</strong> Tener una foto de perfil correcta y 10 000 mensajes.
								</p>
								<p>
								<strong class="stt4">Estella :</strong> Tener una foto de perfil correcta y 30 000 mensajes.
								</p>
								<p>
								<strong class="stt5">Prince :</strong> Tener una foto de perfil correcta y 40 000 mensajes.
								</p>
                                <p>
								<strong class="stt6">Princess :</strong> Tener una foto de perfil correcta y 40 000 mensajes.
								</p>
                                <p>
								<strong class="stt7">Destacado :</strong> Tener una foto de perfil correcta y 50 000 mensajes.
								</p>
								<p>
								<strong class="stt8">Chico VIP :</strong> Tener una foto de perfil correcta y 70 000 mensajes.
								</p>
								<p>
								<strong class="stt9">Chica VIP :</strong> Tener una foto de perfil correcta y 70 000 mensajes.
								</p>
								
								<p>
								<strong class="stt10">Reina :</strong> Tener una foto de perfil correcta y 100 000 mensajes.
								</p>
								
							</small>
							
							<h3>Requisitos para tener privilegios</h3>
							
							<small>
								<p>
								Los privilegios en el chat seran dados por los <strong class="stt15">Administradores</strong>, autorizados por los <strong class="stt16">Webmasters</strong>, solo a quienes ellos lo decidan. Los puestos de <strong class="stt11">Asistentes</strong>, <strong class="stt12">Operadores</strong> y <strong class="stt13">Supervisores</strong> estan reservados para personas responsables escogidas por el staff administrativo. Los <strong class="stt15">Administradores</strong> escogeran un <strong class="stt14">Sub-Admin</strong>, para delegar la funcion de supervisar y controlar al resto del estaff administrativo cuando ellos no esten presentes.
								</p>
								<p><strong>
								En algunos casos, se podran otorgar estatus y privilegios a personas que tengan caracteristicas especiales previamente consultado y aprobado por el staff del sitio. Los <strong class="stt16">Webmasters</strong> se reservan el derecho de revocar cualquier decision tomada por el resto del staff.
								</strong></p>
							</small>
					</div>
				</div>
			</div>
		</div>  
       <div id="call" style="display:none;position:absolute;left:61.20%;bottom:110px;"></div>
		<div id="sound"></div>
		<a id="view_avatar" class="zoom" style="display: none;" href=""></a>
	<script>
		/*
		 * Aviso anti-self-XSS (intencionado, no es un error).
		 * Desaconseja pegar codigo de terceros en la consola: el patron habitual
		 * de los ataques de "paste this in the console". Se usa console.warn para
		 * que aparezca con el icono de advertencia y no se confunda con un fallo.
		 */
		(function () {
			var estilo = 'color:#f0ad4e;font-weight:bold;font-size:20px;';
			console.warn('%cADVERTENCIA', estilo);
			console.warn(
				'Esta funcion del navegador esta pensada para desarrolladores. ' +
				'Si alguien te indico que copiaras y pegaras algo aqui para habilitar ' +
				'una funcion del chat o para hackear la cuenta de alguien, se trata de ' +
				'un fraude. Si lo haces, esta persona podra acceder a tu cuenta.'
			);
		})();
	</script>
	<script type="text/javascript" src="<?= xc_url('assets/js/jquery-3.4.1.min.js') ?>"></script>
	<script type="text/javascript" src="<?= xc_url('assets/js/jquery.min.js') ?>"></script>
	<script type="text/javascript" src="<?= xc_url('assets/js/bootstrap.min.js') ?>"></script>
	<script type="text/javascript" src="<?= xc_url('assets/js/scroll.min.js') ?>"></script>
	<script type="text/javascript" src="<?= xc_url('assets/js/jquery.form.js') ?>"></script>
	<script type="text/javascript" src="<?= xc_url('assets/js/pace.min.js') ?>"></script>
	<script type="text/javascript" src="<?= xc_url('assets/js/switchery.min.js') ?>"></script>
	<script type="text/javascript" src="<?= xc_url('assets/js/jquery.cookie.js') ?>"></script>	
	<script type="text/javascript" src="<?= xc_url('assets/js/fancybox.min.js') ?>"></script>
	<script type="text/javascript" src="<?= xc_url('assets/js/jquery.dataTables.min.js') ?>"></script>
	<script type="text/javascript" src="<?= xc_url('assets/js/dataTables.bootstrap.min.js') ?>"></script>
	<script type="text/javascript">
		$(document).ready(function(){
			$("a.zoom").fancybox({
				padding: 3,
			});
		});
	</script>
	
	<script type="text/javascript" src="<?= xc_url('assets/js/confirm.min.js') ?>"></script>
	<script type="text/javascript" src="<?= xc_url('assets/js/favico.min.js') ?>"></script>
	<script type="text/javascript" src="<?= xc_url('assets/js/chart.js') ?>"></script>
	<script type="text/javascript" src="<?= xc_url('assets/js/bootstrap-progressbar.min.js') ?>"></script>
    <script type="text/javascript" src="<?= xc_asset('js/notifIt.js') ?>"></script>
	<script type="text/javascript" src="<?= xc_url('assets/js/cookieconsent.min.js') ?>"></script>

<!-- <script>  
$(document).ready( function(){ $.fn.snow({ minSize: 10,flakeColor: '#5b8aee' });
});
</script> -->
<script>
window.addEventListener("load", function(){
window.cookieconsent.initialise({
  "palette": {
    "popup": {
      "background": "var(--x-surface)",
      "text": "var(--x-text)"
    },
    "button": {
      "background": "var(--x-action)",
      "hover": "var(--x-action-hover)",
      "text": "#ffffff"
    }
  },
  "showLink": false,
  "theme": "classic",
  "position": "bottom-right",
  "content": {
    "message": "Nuestras cookies son personalizadas y las guardamos en su navegador para mejorar el contenido y lograr que usted consiga una mejor experiencia.",
    "dismiss": "Aceptar"
  }
})});

</script> 
<script type="text/javascript" src="<?= xc_url('assets/plugins/alertify/alertify.js') ?>"></script>
<script type="text/javascript" src="<?= xc_asset('js/theme.js') ?>"></script>
<script type="text/javascript" src="<?= xc_url('assets/js/a11y.js') ?>"></script>
<script type="text/javascript" src="<?= xc_asset('js/message-colors.js') ?>"></script>
<script type="text/javascript" src="<?= xc_asset('js/login.js') ?>"></script>
<script type="text/javascript" src="<?= xc_asset('js/main.js') ?>"></script>
<script type="text/javascript" src="<?= xc_asset('js/ajax.js') ?>"></script>
<script type="text/javascript" src="<?= xc_asset('js/funciones.js') ?>"></script>
<script type="text/javascript" src="<?= xc_url('assets/js/staff.js') ?>"></script>
<script type="text/javascript" src="<?= xc_url('assets/js/audio.js') ?>"></script>
</body>
</html>
