-- MySQL dump
-- Base de Datos CyberOne v4.1.1 Beta
-- Powered by Maxwell
-- Correo: carlosmaxwell93@gmail.com

SET NAMES utf8;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

SET NAMES utf8mb4;

DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` int(255) NOT NULL AUTO_INCREMENT,
  `id_us` int(255) NOT NULL,
  `user_nick` varchar(255) NOT NULL,
  `user_priv` int(255) NOT NULL,
  `user_acp_priv` int(255) NOT NULL,
  `user_group` int(255) NOT NULL,
  `user_start` int(255) NOT NULL,
  `tpl_name` varchar(255) NOT NULL DEFAULT 'style-light.css',
  `tpl_color` varchar(255) NOT NULL DEFAULT 'defecto.css',
  `transfer_filter` int(1) NOT NULL DEFAULT '0',
  `online` int(1) NOT NULL DEFAULT '0',
  `zona` varchar(255) NOT NULL,
  `fecha` varchar(255) NOT NULL DEFAULT '00:00:00 00:00',
  `rem_token` varchar(255) NOT NULL,
  `expire_token` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

INSERT INTO `admins` (`id`, `id_us`, `user_nick`, `user_priv`, `user_acp_priv`, `user_group`, `user_start`, `tpl_name`, `tpl_color`, `transfer_filter`, `online`, `zona`, `fecha`, `rem_token`, `expire_token`) VALUES
(1,	1,	'admin',	255,	3,	17,	12,	'style-light.css',	'defecto.css',	0,	1,	'Usuarios',	'27/05/20  12:00',	'',	'');

DROP TABLE IF EXISTS `bwords`;
CREATE TABLE `bwords` (
  `id` int(255) NOT NULL AUTO_INCREMENT,
  `word` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `oper` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `bwords` (`id`, `word`, `oper`) VALUES
(1,	'pinga',	'admin'),
(2,	'mierda',	'admin'),
(3,	'cojone',	'admin'),
(4,	'culo',	'admin'),
(5,	'bollo',	'admin'),
(6,	'puta',	'admin'),
(7,	'maricon',	'admin');

DROP TABLE IF EXISTS `banners`;
CREATE TABLE `banners` (
  `id` int(255) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_real` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `info` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

DROP TABLE IF EXISTS `blokings`;
CREATE TABLE `blokings` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `user` varchar(20) NOT NULL,
  `bloking` varchar(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

DROP TABLE IF EXISTS `chistes`;
CREATE TABLE `chistes` (
  `id` int(255) NOT NULL AUTO_INCREMENT,
  `chiste` varchar(999) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

INSERT INTO `chistes` (`id`, `chiste`) VALUES
(1, '¿Que hace un pato con una pata? Caerse.'),
(2, 'Me da un cafe con leche corto. Se me ha roto la maquina, cambio.');

DROP TABLE IF EXISTS `cmds`;
CREATE TABLE `cmds` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(3) NOT NULL,
  `mfrom` int(11) NOT NULL,
  `mdest` int(11) NOT NULL,
  `cmd` varchar(600) NOT NULL,
  `mtime` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

DROP TABLE IF EXISTS `config`;
CREATE TABLE `config` (
  `id` int(10) unsigned NOT NULL,
  `reg_mail` varchar(50) NOT NULL DEFAULT '0',
  `mmto` int(2) NOT NULL,
  `mmto_date` varchar(255) NOT NULL,
  `smtp_host` varchar(255) NOT NULL,
  `smtp_user` varchar(255) NOT NULL,
  `smtp_pass` varchar(255) NOT NULL,
  `smtp_port` int(255) NOT NULL,
  `smtp_secure` varchar(255) NOT NULL,
  `fotos` int(1) NOT NULL,
  `audio` int(1) NOT NULL,
  `ytb` int(1) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

INSERT INTO `config` (`id`, `reg_mail`, `mmto`, `mmto_date`, `smtp_host`, `smtp_user`, `smtp_pass`, `smtp_port`, `smtp_secure`, `fotos`, `audio`, `ytb`) VALUES
(1,	'0',	0,	'May 23, 2020 01:00:00',	'localhost',	'admin@xenzona.cu',	'1234567',	25,	'',	1,	1,	0);

DROP TABLE IF EXISTS `files`;
CREATE TABLE `files` (
  `id` int(255) NOT NULL AUTO_INCREMENT,
  `user` varchar(255) NOT NULL,
  `file` varchar(255) NOT NULL,
  `dir` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

DROP TABLE IF EXISTS `friends`;
CREATE TABLE `friends` (
  `id` int(255) NOT NULL AUTO_INCREMENT,
  `id_f` int(255) NOT NULL,
  `de` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `thumb_de` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `para` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `thumb_para` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `us_group` int(2) NOT NULL,
  `date` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` int(1) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ip_ban`;
CREATE TABLE `ip_ban` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ip` varchar(11) NOT NULL,
  `user` varchar(20) NOT NULL,
  `oper` varchar(20) NOT NULL,
  `motivo` varchar(400) NOT NULL,
  `fecha` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

SET NAMES utf8mb4;

DROP TABLE IF EXISTS `messages`;
CREATE TABLE `messages` (
  `id` int(255) NOT NULL AUTO_INCREMENT,
  `de` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `para` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `thumb` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `us_group` int(255) NOT NULL,
  `message` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `visto` int(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

CREATE TABLE `mess` (
  `id` int(255) NOT NULL,
  `de` varchar(255) NOT NULL,
  `para` varchar(255) NOT NULL,
  `message` varchar(255) NOT NULL,
  `fecha` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

ALTER TABLE `mess`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `mess`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

DROP TABLE IF EXISTS `staff`;
CREATE TABLE `staff` (
  `id` int(255) NOT NULL AUTO_INCREMENT,
  `op_id` int(255) NOT NULL,
  `op_nick` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `op_thumb` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `op_priv` int(255) NOT NULL,
  `staff_id` int(255) NOT NULL,
  `staff_nick` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `staff_thumb` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `staff_rango` int(255) NOT NULL,
  `date` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `system`;
CREATE TABLE `system` (
  `item` varchar(40) NOT NULL,
  `content` varchar(600) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

INSERT INTO `system` (`item`, `content`) VALUES
('topic',	'Sean bienvenidos a nuestro sitio web.'),
('bot',	'MaxBot'),
('site_name',	'CyberOne'),
('info',	'Tu Comunidad Favorita');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `user_nick` varchar(20) NOT NULL,
  `user_email` varchar(255) NOT NULL DEFAULT 'sin_email@cyberone.cu',
  `user_passw` varchar(255) NOT NULL, -- ampliado: bcrypt=60 y argon2id=97 caracteres
  `user_sexo` varchar(1) NOT NULL,
  `user_age` varchar(2) NOT NULL,
  `acp` int(1) NOT NULL DEFAULT '0',
  `user_priv` int(11) NOT NULL,
  `user_mess` int(50) NOT NULL,
  `user_thumb` varchar(14) NOT NULL DEFAULT 'default.png',
  `user_group` int(11) NOT NULL DEFAULT '1',
  `firma` text NOT NULL,
  `mudo` int(1) NOT NULL,
  `user_last` int(11) NOT NULL,
  `user_ip` varchar(50) NOT NULL,
  `ip_long` varchar(255) NOT NULL,
  `user_status` int(1) NOT NULL,
  `user_online` int(70) NOT NULL,
  `user_cou` varchar(50) NOT NULL,
  `user_start` int(11) NOT NULL DEFAULT '1',
  `user_register` varchar(255) NOT NULL,
  `estatus` int(2) NOT NULL DEFAULT '0',
  `code` varchar(255) NOT NULL,
  `user_friends` int(255) NOT NULL,
  `new_email` varchar(255) NOT NULL,
  `last_time` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_nick` (`user_nick`),
  KEY `user_online` (`user_online`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

INSERT INTO `users` (`id`, `user_nick`, `user_email`, `user_passw`, `user_sexo`, `user_age`, `acp`, `user_priv`, `user_mess`, `user_thumb`, `user_group`, `firma`, `mudo`, `user_last`, `user_ip`, `ip_long`, `user_status`, `user_online`, `user_cou`, `user_start`, `user_register`, `estatus`, `code`) VALUES
(1,	'admin',	'{email_admin}',	'{admin_password}',	'm',	'26',	1,	255,	3,	'default.png',	16,	'',	0,	1576286734,	'7f000001',	'',	1,	0,	'0',	5,	'{admin_create_date}',	1,	'MaxCode20');

DROP TABLE IF EXISTS `visitas`;
CREATE TABLE `visitas` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `act` varchar(8) NOT NULL,
  `stats` varchar(8) NOT NULL,
  `max` int(8) NOT NULL,
  `total` int(11) NOT NULL,
  `visitas` int(11) NOT NULL,
  `fecha` varchar(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

CREATE TABLE `mail_templates` (
  `id` int(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

INSERT INTO `mail_templates` (`id`, `name`, `code`) VALUES
(2, 'recover_pass', '<meta name="viewport" content="width=device-width">\r\n<style type="text/css">\r\n    /* CLIENT-SPECIFIC STYLES */\r\n    #outlook a{padding:0;} /* Force Outlook to provide a "view in browser" message */\r\n    .ReadMsgBody{width:100%;} .ExternalClass{width:100%;} /* Force Hotmail to display emails at full width */\r\n    .ExternalClass, .ExternalClass p, .ExternalClass span, .ExternalClass font, .ExternalClass td, .ExternalClass div {line-height: 100%;} /* Force Hotmail to display normal line spacing */\r\n    body, table, td, a{-webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;} /* Prevent WebKit and Windows mobile changing default text sizes */\r\n    table, td{mso-table-lspace:0pt; mso-table-rspace:0pt;} /* Remove spacing between tables in Outlook 2007 and up */\r\n    img{-ms-interpolation-mode:bicubic;} /* Allow smoother rendering of resized image in Internet Explorer */\r\n\r\n    /* RESET STYLES */\r\n    body{margin:0; padding:0;}\r\n    img{border:0; height:auto; line-height:100%; outline:none; text-decoration:none;}\r\n    table{border-collapse:collapse !important;}\r\n    body{height:100% !important; margin:0; padding:0; width:100% !important;}\r\n\r\n    /* iOS BLUE LINKS */\r\n    .appleBody a {color:#68440a; text-decoration: none;}\r\n    .appleFooter a {color:#999999; text-decoration: none;}\r\n\r\n    /* MOBILE STYLES */\r\n    @media screen and (max-width: 525px) {\r\n\r\n        /* ALLOWS FOR FLUID TABLES */\r\n        table[class="wrapper"]{\r\n          width:100% !important;\r\n        }\r\n\r\n        /* ADJUSTS LAYOUT OF LOGO IMAGE */\r\n        td[class="logo"]{\r\n          text-align: left;\r\n          padding: 20px 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="logo"] img{\r\n          margin:0 auto!important;\r\n        }\r\n\r\n        /* USE THESE CLASSES TO HIDE CONTENT ON MOBILE */\r\n        td[class="mobile-hide"]{\r\n          display:none;}\r\n\r\n        img[class="mobile-hide"]{\r\n          display: none !important;\r\n        }\r\n\r\n        img[class="img-max"]{\r\n          max-width: 100% !important;\r\n          height:auto !important;\r\n        }\r\n\r\n        /* FULL-WIDTH TABLES */\r\n        table[class="responsive-table"]{\r\n          width:100%!important;\r\n        }\r\n\r\n        /* UTILITY CLASSES FOR ADJUSTING PADDING ON MOBILE */\r\n        td[class="padding"]{\r\n          padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        td[class="padding-copy"]{\r\n          padding: 10px 5% 10px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="padding-meta"]{\r\n          padding: 30px 5% 0px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="no-pad"]{\r\n          padding: 0 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="no-padding"]{\r\n          padding: 0 !important;\r\n        }\r\n\r\n        td[class="section-padding"]{\r\n          padding: 50px 15px 50px 15px !important;\r\n        }\r\n\r\n        td[class="section-padding-bottom-image"]{\r\n          padding: 50px 15px 0 15px !important;\r\n        }\r\n\r\n        /* ADJUST BUTTONS ON MOBILE */\r\n        td[class="mobile-wrapper"]{\r\n            padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        table[class="mobile-button-container"]{\r\n            margin:0 auto;\r\n            width:100% !important;\r\n        }\r\n\r\n        a[class="mobile-button"]{\r\n            width:80% !important;\r\n            padding: 15px !important;\r\n            border: 0 !important;\r\n            font-size: 16px !important;\r\n        }\r\n\r\n    }\r\n</style>\r\n</head>\r\n<body style="margin: 0; padding: 0;">\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center" style="padding: 7px 15px 70px 15px;" class="section-padding">\r\n            <table border="0" cellpadding="0" cellspacing="0" width="500" class="responsive-table">\r\n                <tr>\r\n                    <td>\r\n                        <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                            <tr>\r\n                                <td>\r\n                                    <!-- COPY -->\r\n                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                                        <tr>\r\n                                            <td align="center" style="font-size: 25px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">Comunidad {var_site_name}.</td>\r\n                                        </tr>\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 20px 0 0 0; font-size: 16px; line-height: 25px; font-family: Helvetica, Arial, sans-serif; color: #666666;" class="padding-copy">Recientemente solicitaste la recuperacion de tu clave. Te hemos enviado una nueva:</td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                            <tr>\r\n                                <td>\r\n\r\n <table width="100%" border="0" cellspacing="0" cellpadding="0" class="mobile-button-container">\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 25px 0 0 0;" class="padding-copy">\r\n                                                <table border="0" cellspacing="0" cellpadding="0" class="responsive-table">\r\n                                                    <tr>\r\n                                                        <td align="center"><a style="font-size: 16px; font-family: Helvetica, Arial, sans-serif; font-weight: normal; color: #ffffff; text-decoration: none; background-color: #5D9CEC; border-top: 15px solid #5D9CEC; border-bottom: 15px solid #5D9CEC; border-left: 25px solid #5D9CEC; border-right: 25px solid #5D9CEC; border-radius: 3px; -webkit-border-radius: 3px; -moz-border-radius: 3px; display: inline-block;" class="mobile-button">Clave:{var_user_pass}</a></td>\r\n                                                    </tr>\r\n                                                </table>\r\n                                            </td>\r\n                                        </tr>\r\n										                                        <tr>\r\n                                            <td align="center" style="padding: 20px 0 0 0; font-size: 16px; line-height: 25px; font-family: Helvetica, Arial, sans-serif; color: #666666;" class="padding-copy">Te recomendamos que una ves iniciada la sesion con esta nueva clave la cambies por una escogida por ti.</td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center">\r\n            <table width="100%" border="0" cellspacing="0" cellpadding="0" align="center">\r\n                <tr>\r\n                    <td style="padding: 20px 0px 20px 0px;">\r\n\r\n                        <table width="500" border="0" cellspacing="0" cellpadding="0" align="center" class="responsive-table">\r\n                            <tr>\r\n                                <td align="center" valign="middle" style="font-size: 12px; line-height: 18px; font-family: Helvetica, Arial, sans-serif; color:#666666;">\r\n                                    <span class="appleFooter" style="color:#666666;"><strong>Powered By {var_site_name} @2020</strong></span>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n</body>\r\n</html>'),
(1, 'register', '<body style="margin: 0; padding: 0;">\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center" style="padding: 7px 15px 70px 15px;" class="section-padding">\r\n            <table border="0" cellpadding="0" cellspacing="0" width="500" class="responsive-table">\r\n                <tr>\r\n                    <td>\r\n                        <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                            <tr>\r\n                                <td>\r\n                                    <!-- COPY -->\r\n                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                                        <tr>\r\n                                            <td align="center" style="font-size: 25px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">Comunidad {var_site_name}.</td>\r\n                                        </tr>\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 20px 0 0 0; font-size: 16px; line-height: 25px; font-family: Helvetica, Arial, sans-serif; color: #666666;" class="padding-copy">Te has registrado recientemente en la comunidad {var_site_name}, y hemos enviado este email para que verifiques tu cuenta.</td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                            <tr>\r\n                                <td>\r\n\r\n <table width="100%" border="0" cellspacing="0" cellpadding="0" class="mobile-button-container">\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 25px 0 0 0;" class="padding-copy">\r\n                                                <table border="0" cellspacing="0" cellpadding="0" class="responsive-table">\r\n                                                    <tr>\r\n                                                        <td align="center"><a href="{var_varification_link}" target="_blank" style="font-size: 16px; font-family: Helvetica, Arial, sans-serif; font-weight: normal; color: #ffffff; text-decoration: none; background-color: #5D9CEC; border-top: 15px solid #5D9CEC; border-bottom: 15px solid #5D9CEC; border-left: 25px solid #5D9CEC; border-right: 25px solid #5D9CEC; border-radius: 3px; -webkit-border-radius: 3px; -moz-border-radius: 3px; display: inline-block;" class="mobile-button">Verificar Cuenta &rarr;</a></td>\r\n                                                    </tr>\r\n                                                </table>\r\n                                            </td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center">\r\n            <table width="100%" border="0" cellspacing="0" cellpadding="0" align="center">\r\n                <tr>\r\n                    <td style="padding: 20px 0px 20px 0px;">\r\n\r\n                        <table width="500" border="0" cellspacing="0" cellpadding="0" align="center" class="responsive-table">\r\n                            <tr>\r\n                                <td align="center" valign="middle" style="font-size: 12px; line-height: 18px; font-family: Helvetica, Arial, sans-serif; color:#666666;">\r\n                                    <span class="appleFooter" style="color:#666666;">Powered By {var_site_name} @2020</span>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n</body>\r\n\r\n'),
(4, 'notification', '<meta name="viewport" content="width=device-width">\r\n<style type="text/css">\r\n    /* CLIENT-SPECIFIC STYLES */\r\n    #outlook a{padding:0;} /* Force Outlook to provide a "view in browser" message */\r\n    .ReadMsgBody{width:100%;} .ExternalClass{width:100%;} /* Force Hotmail to display emails at full width */\r\n    .ExternalClass, .ExternalClass p, .ExternalClass span, .ExternalClass font, .ExternalClass td, .ExternalClass div {line-height: 100%;} /* Force Hotmail to display normal line spacing */\r\n    body, table, td, a{-webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;} /* Prevent WebKit and Windows mobile changing default text sizes */\r\n    table, td{mso-table-lspace:0pt; mso-table-rspace:0pt;} /* Remove spacing between tables in Outlook 2007 and up */\r\n    img{-ms-interpolation-mode:bicubic;} /* Allow smoother rendering of resized image in Internet Explorer */\r\n\r\n    /* RESET STYLES */\r\n    body{margin:0; padding:0;}\r\n    img{border:0; height:auto; line-height:100%; outline:none; text-decoration:none;}\r\n    table{border-collapse:collapse !important;}\r\n    body{height:100% !important; margin:0; padding:0; width:100% !important;}\r\n\r\n    /* iOS BLUE LINKS */\r\n    .appleBody a {color:#68440a; text-decoration: none;}\r\n    .appleFooter a {color:#999999; text-decoration: none;}\r\n\r\n    /* MOBILE STYLES */\r\n    @media screen and (max-width: 525px) {\r\n\r\n        /* ALLOWS FOR FLUID TABLES */\r\n        table[class="wrapper"]{\r\n          width:100% !important;\r\n        }\r\n\r\n        /* ADJUSTS LAYOUT OF LOGO IMAGE */\r\n        td[class="logo"]{\r\n          text-align: left;\r\n          padding: 20px 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="logo"] img{\r\n          margin:0 auto!important;\r\n        }\r\n\r\n        /* USE THESE CLASSES TO HIDE CONTENT ON MOBILE */\r\n        td[class="mobile-hide"]{\r\n          display:none;}\r\n\r\n        img[class="mobile-hide"]{\r\n          display: none !important;\r\n        }\r\n\r\n        img[class="img-max"]{\r\n          max-width: 100% !important;\r\n          height:auto !important;\r\n        }\r\n\r\n        /* FULL-WIDTH TABLES */\r\n        table[class="responsive-table"]{\r\n          width:100%!important;\r\n        }\r\n\r\n        /* UTILITY CLASSES FOR ADJUSTING PADDING ON MOBILE */\r\n        td[class="padding"]{\r\n          padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        td[class="padding-copy"]{\r\n          padding: 10px 5% 10px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="padding-meta"]{\r\n          padding: 30px 5% 0px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="no-pad"]{\r\n          padding: 0 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="no-padding"]{\r\n          padding: 0 !important;\r\n        }\r\n\r\n        td[class="section-padding"]{\r\n          padding: 50px 15px 50px 15px !important;\r\n        }\r\n\r\n        td[class="section-padding-bottom-image"]{\r\n          padding: 50px 15px 0 15px !important;\r\n        }\r\n\r\n        /* ADJUST BUTTONS ON MOBILE */\r\n        td[class="mobile-wrapper"]{\r\n            padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        table[class="mobile-button-container"]{\r\n            margin:0 auto;\r\n            width:100% !important;\r\n        }\r\n\r\n        a[class="mobile-button"]{\r\n            width:80% !important;\r\n            padding: 15px !important;\r\n            border: 0 !important;\r\n            font-size: 16px !important;\r\n        }\r\n\r\n    }\r\n</style>\r\n</head>\r\n<body style="margin: 0; padding: 0;">\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center" style="padding: 7px 15px 70px 15px;" class="section-padding">\r\n            <table border="0" cellpadding="0" cellspacing="0" width="500" class="responsive-table">\r\n                <tr>\r\n                    <td>\r\n                        <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                            <tr>\r\n                                <td>\r\n                                    <!-- COPY -->\r\n                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                                        <tr>\r\n                                            <td align="center" style="font-size: 25px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">Comunidad CyberOne.</td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                            <tr>\r\n                                <td>\r\n\r\n <table width="100%" border="0" cellspacing="0" cellpadding="0" class="mobile-button-container">\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 25px 0 0 0;" class="padding-copy">\r\n                                                <table border="0" cellspacing="0" cellpadding="0" class="responsive-table">\r\n                                                    <tr>\r\n                                                        <td align="center"><a style="font-size: 16px; font-family: Helvetica, Arial, sans-serif; font-weight: normal; color: #ffffff; text-decoration: none; background-color: #5D9CEC; border-top: 15px solid #5D9CEC; border-bottom: 15px solid #5D9CEC; border-left: 25px solid #5D9CEC; border-right: 25px solid #5D9CEC; border-radius: 3px; -webkit-border-radius: 3px; -moz-border-radius: 3px; display: inline-block;" class="mobile-button">{var_user_sms}</a></td>\r\n                                                    </tr>\r\n                                                </table>\r\n                                            </td>\r\n                                        </tr>\r\n										                                        \r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center">\r\n            <table width="100%" border="0" cellspacing="0" cellpadding="0" align="center">\r\n                <tr>\r\n                    <td style="padding: 20px 0px 20px 0px;">\r\n\r\n                        <table width="500" border="0" cellspacing="0" cellpadding="0" align="center" class="responsive-table">\r\n                            <tr>\r\n                                <td align="center" valign="middle" style="font-size: 12px; line-height: 18px; font-family: Helvetica, Arial, sans-serif; color:#666666;">\r\n                                    <span class="appleFooter" style="color:#666666;"><strong>Powered By CyberOne @2020</strong></span>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n</body>\r\n</html>'),
(3, 'recover_pass_link', '<meta name="viewport" content="width=device-width">\r\n<style type="text/css">\r\n    /* CLIENT-SPECIFIC STYLES */\r\n    #outlook a{padding:0;} /* Force Outlook to provide a "view in browser" message */\r\n    .ReadMsgBody{width:100%;} .ExternalClass{width:100%;} /* Force Hotmail to display emails at full width */\r\n    .ExternalClass, .ExternalClass p, .ExternalClass span, .ExternalClass font, .ExternalClass td, .ExternalClass div {line-height: 100%;} /* Force Hotmail to display normal line spacing */\r\n    body, table, td, a{-webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;} /* Prevent WebKit and Windows mobile changing default text sizes */\r\n    table, td{mso-table-lspace:0pt; mso-table-rspace:0pt;} /* Remove spacing between tables in Outlook 2007 and up */\r\n    img{-ms-interpolation-mode:bicubic;} /* Allow smoother rendering of resized image in Internet Explorer */\r\n\r\n    /* RESET STYLES */\r\n    body{margin:0; padding:0;}\r\n    img{border:0; height:auto; line-height:100%; outline:none; text-decoration:none;}\r\n    table{border-collapse:collapse !important;}\r\n    body{height:100% !important; margin:0; padding:0; width:100% !important;}\r\n\r\n    /* iOS BLUE LINKS */\r\n    .appleBody a {color:#68440a; text-decoration: none;}\r\n    .appleFooter a {color:#999999; text-decoration: none;}\r\n\r\n    /* MOBILE STYLES */\r\n    @media screen and (max-width: 525px) {\r\n\r\n        /* ALLOWS FOR FLUID TABLES */\r\n        table[class="wrapper"]{\r\n          width:100% !important;\r\n        }\r\n\r\n        /* ADJUSTS LAYOUT OF LOGO IMAGE */\r\n        td[class="logo"]{\r\n          text-align: left;\r\n          padding: 20px 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="logo"] img{\r\n          margin:0 auto!important;\r\n        }\r\n\r\n        /* USE THESE CLASSES TO HIDE CONTENT ON MOBILE */\r\n        td[class="mobile-hide"]{\r\n          display:none;}\r\n\r\n        img[class="mobile-hide"]{\r\n          display: none !important;\r\n        }\r\n\r\n        img[class="img-max"]{\r\n          max-width: 100% !important;\r\n          height:auto !important;\r\n        }\r\n\r\n        /* FULL-WIDTH TABLES */\r\n        table[class="responsive-table"]{\r\n          width:100%!important;\r\n        }\r\n\r\n        /* UTILITY CLASSES FOR ADJUSTING PADDING ON MOBILE */\r\n        td[class="padding"]{\r\n          padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        td[class="padding-copy"]{\r\n          padding: 10px 5% 10px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="padding-meta"]{\r\n          padding: 30px 5% 0px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="no-pad"]{\r\n          padding: 0 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="no-padding"]{\r\n          padding: 0 !important;\r\n        }\r\n\r\n        td[class="section-padding"]{\r\n          padding: 50px 15px 50px 15px !important;\r\n        }\r\n\r\n        td[class="section-padding-bottom-image"]{\r\n          padding: 50px 15px 0 15px !important;\r\n        }\r\n\r\n        /* ADJUST BUTTONS ON MOBILE */\r\n        td[class="mobile-wrapper"]{\r\n            padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        table[class="mobile-button-container"]{\r\n            margin:0 auto;\r\n            width:100% !important;\r\n        }\r\n\r\n        a[class="mobile-button"]{\r\n            width:80% !important;\r\n            padding: 15px !important;\r\n            border: 0 !important;\r\n            font-size: 16px !important;\r\n        }\r\n\r\n    }\r\n</style>\r\n</head>\r\n<body style="margin: 0; padding: 0;">\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center" style="padding: 7px 15px 70px 15px;" class="section-padding">\r\n            <table border="0" cellpadding="0" cellspacing="0" width="500" class="responsive-table">\r\n                <tr>\r\n                    <td>\r\n                        <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                            \r\n                                <td>\r\n                                    <!-- COPY -->\r\n                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                                        <tr>\r\n                                            <td align="center" style="font-size: 25px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">Comunidad {var_site_name}.</td>\r\n                                        </tr>\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 20px 0 0 0; font-size: 16px; line-height: 25px; font-family: Helvetica, Arial, sans-serif; color: #666666;" class="padding-copy">Nos preocupa tu seguridad, por eso te hemos enviado este correo para que confirmes que deseas cambiar tu clave.</td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                            <tr>\r\n                                <td>\r\n\r\n <table width="100%" border="0" cellspacing="0" cellpadding="0" class="mobile-button-container">\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 25px 0 0 0;" class="padding-copy">\r\n                                                <table border="0" cellspacing="0" cellpadding="0" class="responsive-table">\r\n                                                    <tr>\r\n                                                        <td align="center"><a href="{var_confirm_link}" target="_blank" style="font-size: 16px; font-family: Helvetica, Arial, sans-serif; font-weight: normal; color: #ffffff; text-decoration: none; background-color: #5D9CEC; border-top: 15px solid #5D9CEC; border-bottom: 15px solid #5D9CEC; border-left: 25px solid #5D9CEC; border-right: 25px solid #5D9CEC; border-radius: 3px; -webkit-border-radius: 3px; -moz-border-radius: 3px; display: inline-block;" class="mobile-button">Confirmar &rarr;</a></td>\r\n                                                    </tr>\r\n                                                </table>\r\n                                            </td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center">\r\n            <table width="100%" border="0" cellspacing="0" cellpadding="0" align="center">\r\n                <tr>\r\n                    <td style="padding: 20px 0px 20px 0px;">\r\n\r\n                        <table width="500" border="0" cellspacing="0" cellpadding="0" align="center" class="responsive-table">\r\n                            <tr>\r\n                                <td align="center" valign="middle" style="font-size: 12px; line-height: 18px; font-family: Helvetica, Arial, sans-serif; color:#666666;">\r\n                                    <span class="appleFooter" style="color:#666666;">Powered By {var_site_name} @2020</span>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n</body>\r\n</html>'),
(5, 'chk_email', '<meta name="viewport" content="width=device-width">\r\n<style type="text/css">\r\n    /* CLIENT-SPECIFIC STYLES */\r\n    #outlook a{padding:0;} /* Force Outlook to provide a "view in browser" message */\r\n    .ReadMsgBody{width:100%;} .ExternalClass{width:100%;} /* Force Hotmail to display emails at full width */\r\n    .ExternalClass, .ExternalClass p, .ExternalClass span, .ExternalClass font, .ExternalClass td, .ExternalClass div {line-height: 100%;} /* Force Hotmail to display normal line spacing */\r\n    body, table, td, a{-webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;} /* Prevent WebKit and Windows mobile changing default text sizes */\r\n    table, td{mso-table-lspace:0pt; mso-table-rspace:0pt;} /* Remove spacing between tables in Outlook 2007 and up */\r\n    img{-ms-interpolation-mode:bicubic;} /* Allow smoother rendering of resized image in Internet Explorer */\r\n\r\n    /* RESET STYLES */\r\n    body{margin:0; padding:0;}\r\n    img{border:0; height:auto; line-height:100%; outline:none; text-decoration:none;}\r\n    table{border-collapse:collapse !important;}\r\n    body{height:100% !important; margin:0; padding:0; width:100% !important;}\r\n\r\n    /* iOS BLUE LINKS */\r\n    .appleBody a {color:#68440a; text-decoration: none;}\r\n    .appleFooter a {color:#999999; text-decoration: none;}\r\n\r\n    /* MOBILE STYLES */\r\n    @media screen and (max-width: 525px) {\r\n\r\n        /* ALLOWS FOR FLUID TABLES */\r\n        table[class="wrapper"]{\r\n          width:100% !important;\r\n        }\r\n\r\n        /* ADJUSTS LAYOUT OF LOGO IMAGE */\r\n        td[class="logo"]{\r\n          text-align: left;\r\n          padding: 20px 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="logo"] img{\r\n          margin:0 auto!important;\r\n        }\r\n\r\n        /* USE THESE CLASSES TO HIDE CONTENT ON MOBILE */\r\n        td[class="mobile-hide"]{\r\n          display:none;}\r\n\r\n        img[class="mobile-hide"]{\r\n          display: none !important;\r\n        }\r\n\r\n        img[class="img-max"]{\r\n          max-width: 100% !important;\r\n          height:auto !important;\r\n        }\r\n\r\n        /* FULL-WIDTH TABLES */\r\n        table[class="responsive-table"]{\r\n          width:100%!important;\r\n        }\r\n\r\n        /* UTILITY CLASSES FOR ADJUSTING PADDING ON MOBILE */\r\n        td[class="padding"]{\r\n          padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        td[class="padding-copy"]{\r\n          padding: 10px 5% 10px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="padding-meta"]{\r\n          padding: 30px 5% 0px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="no-pad"]{\r\n          padding: 0 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="no-padding"]{\r\n          padding: 0 !important;\r\n        }\r\n\r\n        td[class="section-padding"]{\r\n          padding: 50px 15px 50px 15px !important;\r\n        }\r\n\r\n        td[class="section-padding-bottom-image"]{\r\n          padding: 50px 15px 0 15px !important;\r\n        }\r\n\r\n        /* ADJUST BUTTONS ON MOBILE */\r\n        td[class="mobile-wrapper"]{\r\n            padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        table[class="mobile-button-container"]{\r\n            margin:0 auto;\r\n            width:100% !important;\r\n        }\r\n\r\n        a[class="mobile-button"]{\r\n            width:80% !important;\r\n            padding: 15px !important;\r\n            border: 0 !important;\r\n            font-size: 16px !important;\r\n        }\r\n\r\n    }\r\n</style>\r\n</head>\r\n<body style="margin: 0; padding: 0;">\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center" style="padding: 7px 15px 70px 15px;" class="section-padding">\r\n            <table border="0" cellpadding="0" cellspacing="0" width="500" class="responsive-table">\r\n                <tr>\r\n                    <td>\r\n                        <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                            \r\n                                <td>\r\n                                    <!-- COPY -->\r\n                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                                        <tr>\r\n                                            <td align="center" style="font-size: 25px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">Comunidad {var_site_name}.</td>\r\n                                        </tr>\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 20px 0 0 0; font-size: 16px; line-height: 25px; font-family: Helvetica, Arial, sans-serif; color: #666666;" class="padding-copy">Hola {var_user}, nos preocupa tu seguridad, por eso te hemos enviado este correo para que confirmes que deseas cambiar tu correo de registro.</td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                            <tr>\r\n                                <td>\r\n\r\n <table width="100%" border="0" cellspacing="0" cellpadding="0" class="mobile-button-container">\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 25px 0 0 0;" class="padding-copy">\r\n                                                <table border="0" cellspacing="0" cellpadding="0" class="responsive-table">\r\n                                                    <tr>\r\n                                                        <td align="center"><a href="{var_chk_link}" target="_blank" style="font-size: 16px; font-family: Helvetica, Arial, sans-serif; font-weight: normal; color: #ffffff; text-decoration: none; background-color: #5D9CEC; border-top: 15px solid #5D9CEC; border-bottom: 15px solid #5D9CEC; border-left: 25px solid #5D9CEC; border-right: 25px solid #5D9CEC; border-radius: 3px; -webkit-border-radius: 3px; -moz-border-radius: 3px; display: inline-block;" class="mobile-button">Confirmar &rarr;</a></td>\r\n                                                    </tr>\r\n                                                </table>\r\n                                            </td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center">\r\n            <table width="100%" border="0" cellspacing="0" cellpadding="0" align="center">\r\n                <tr>\r\n                    <td style="padding: 20px 0px 20px 0px;">\r\n\r\n                        <table width="500" border="0" cellspacing="0" cellpadding="0" align="center" class="responsive-table">\r\n                            <tr>\r\n                                <td align="center" valign="middle" style="font-size: 12px; line-height: 18px; font-family: Helvetica, Arial, sans-serif; color:#666666;">\r\n                                    <span class="appleFooter" style="color:#666666;">Powered By {var_site_name} @2020</span>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n</body>\r\n</html>');

ALTER TABLE `mail_templates`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `mail_templates`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;