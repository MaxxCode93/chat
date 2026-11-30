-- +------------------------------------------------------------------------+
-- | CyberOne — esquema de la base de datos (Fase 2)
-- +------------------------------------------------------------------------+
-- | Instalación limpia. Este archivo es idempotente: crea las tablas con
-- | DROP TABLE IF EXISTS, así que se puede reejecutar sin residuos.
-- |
-- | Requisitos: MySQL 8.0+ / MariaDB 10.5+ con InnoDB.
-- |
-- | Decisiones de la Fase 2:
-- |   - InnoDB en todas las tablas (antes había MyISAM mezclado, sin
-- |     transacciones ni claves foráneas, y con bloqueo de tabla completa
-- |     en cada INSERT del chat).
-- |   - utf8mb4 / utf8mb4_unicode_ci en todo (había utf8 de 3 bytes y una
-- |     tabla en latin1: emojis y caracteres fuera del BMP se corrompían).
-- |   - Los IDs de rango (user_group 1-16), el bitmask de privilegios
-- |     (user_priv) y las estrellas (user_start) se mantienen IDÉNTICOS.
-- |     No se renombra ninguna tabla ni columna.
-- |   - Índices en las columnas que el gateway filtra en cada petición.
-- |   - VARCHAR ajustados a un tamaño razonable: con utf8mb4 un varchar(255)
-- |     ocupa hasta 1020 bytes de índice y no cabe en una clave.
-- +------------------------------------------------------------------------+

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;
SET sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION';

DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_us` int unsigned NOT NULL,
  `user_nick` varchar(20) NOT NULL,
  `user_priv` int unsigned NOT NULL,
  `user_acp_priv` int unsigned NOT NULL,
  `user_group` int unsigned NOT NULL,
  `user_start` int unsigned NOT NULL,
  `tpl_name` varchar(64) NOT NULL DEFAULT 'style-light.css',
  `tpl_color` varchar(64) NOT NULL DEFAULT 'defecto.css',
  `transfer_filter` tinyint(1) NOT NULL DEFAULT '0',
  `online` tinyint(1) NOT NULL DEFAULT '0',
  `zona` varchar(64) NOT NULL,
  `fecha` varchar(19) NOT NULL DEFAULT '00:00:00 00:00',
  `rem_token` varchar(64) NOT NULL DEFAULT '',
  `expire_token` varchar(64) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `id_us` (`id_us`),
  KEY `rem_token` (`rem_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admins` (`id`, `id_us`, `user_nick`, `user_priv`, `user_acp_priv`, `user_group`, `user_start`, `tpl_name`, `tpl_color`, `transfer_filter`, `online`, `zona`, `fecha`, `rem_token`, `expire_token`) VALUES
(1,	1,	'admin',	255,	3,	16,	12,	'style-light.css',	'defecto.css',	0,	1,	'Usuarios',	'2020-05-27 12:00:00',	'',	'');

DROP TABLE IF EXISTS `bwords`;
CREATE TABLE `bwords` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `word` varchar(64) NOT NULL,
  `oper` varchar(20) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `word` (`word`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(128) NOT NULL,
  `name_real` varchar(128) NOT NULL,
  `info` varchar(128) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `blokings`;
CREATE TABLE `blokings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user` varchar(20) NOT NULL,
  `bloking` varchar(20) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_bloking` (`user`, `bloking`),
  KEY `user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `chistes`;
CREATE TABLE `chistes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `chiste` varchar(1000) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `chistes` (`id`, `chiste`) VALUES
(1, '¿Que hace un pato con una pata? Caerse.'),
(2, 'Me da un cafe con leche corto. Se me ha roto la maquina, cambio.');

DROP TABLE IF EXISTS `cmds`;
CREATE TABLE `cmds` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(16) NOT NULL,
  `mfrom` int unsigned NOT NULL,
  `mdest` int unsigned NOT NULL DEFAULT 0,
  `cmd` text NOT NULL,
  `mtime` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `mfrom_mdest` (`mfrom`, `mdest`),
  KEY `mtime` (`mtime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `config`;
CREATE TABLE `config` (
  `id` int unsigned NOT NULL,
  `reg_mail` varchar(50) NOT NULL DEFAULT '0',
  `mmto` smallint NOT NULL DEFAULT 0,
  `mmto_date` varchar(64) NOT NULL DEFAULT '',
  `smtp_host` varchar(255) NOT NULL DEFAULT '',
  `smtp_user` varchar(255) NOT NULL DEFAULT '',
  `smtp_pass` varchar(255) NOT NULL DEFAULT '',
  `smtp_port` smallint unsigned NOT NULL DEFAULT 25,
  `smtp_secure` varchar(16) NOT NULL DEFAULT '',
  `fotos` tinyint(1) NOT NULL DEFAULT 1,
  `audio` tinyint(1) NOT NULL DEFAULT 1,
  `ytb` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `config` (`id`, `reg_mail`, `mmto`, `mmto_date`, `smtp_host`, `smtp_user`, `smtp_pass`, `smtp_port`, `smtp_secure`, `fotos`, `audio`, `ytb`) VALUES
(1,	'0',	0,	'May 23, 2020 01:00:00',	'localhost',	'admin@xenzona.cu',	'1234567',	25,	'',	1,	1,	0);

DROP TABLE IF EXISTS `files`;
CREATE TABLE `files` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user` int unsigned NOT NULL,
  `file` varchar(128) NOT NULL,
  `dir` varchar(32) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `friends`;
CREATE TABLE `friends` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_f` int unsigned NOT NULL DEFAULT 0,
  `de` varchar(20) NOT NULL,
  `thumb_de` varchar(64) NOT NULL DEFAULT 'default.png',
  `para` varchar(20) NOT NULL,
  `thumb_para` varchar(64) NOT NULL DEFAULT 'default.png',
  `us_group` smallint NOT NULL DEFAULT 1,
  `date` varchar(19) NOT NULL DEFAULT '',
  `estado` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `de_estado` (`de`, `estado`),
  KEY `para_estado` (`para`, `estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ip_ban`;
CREATE TABLE `ip_ban` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL,
  `user` varchar(20) NOT NULL,
  `oper` varchar(20) NOT NULL,
  `motivo` varchar(400) NOT NULL,
  `fecha` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_ip` (`user`, `ip`),
  KEY `ip` (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET NAMES utf8mb4;

DROP TABLE IF EXISTS `messages`;
CREATE TABLE `messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `de` varchar(20) NOT NULL,
  `para` varchar(20) NOT NULL,
  `thumb` varchar(64) NOT NULL DEFAULT 'default.png',
  `us_group` smallint NOT NULL DEFAULT 1,
  `message` text NOT NULL,
  `date` varchar(19) NOT NULL DEFAULT '',
  `visto` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `para_visto` (`para`, `visto`),
  KEY `de` (`de`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `mess` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `de` varchar(20) NOT NULL,
  `para` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `fecha` varchar(19) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `de_para` (`de`, `para`),
  KEY `para` (`para`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `staff`;
CREATE TABLE `staff` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `op_id` int unsigned NOT NULL,
  `op_nick` varchar(20) NOT NULL,
  `op_thumb` varchar(64) NOT NULL DEFAULT 'default.png',
  `op_priv` int unsigned NOT NULL,
  `staff_id` int unsigned NOT NULL,
  `staff_nick` varchar(20) NOT NULL,
  `staff_thumb` varchar(64) NOT NULL DEFAULT 'default.png',
  `staff_rango` int unsigned NOT NULL,
  `date` varchar(19) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `staff_id` (`staff_id`),
  KEY `op_id` (`op_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `system`;
CREATE TABLE `system` (
  `item` varchar(40) NOT NULL,
  `content` varchar(600) NOT NULL DEFAULT '',
  PRIMARY KEY (`item`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `system` (`item`, `content`) VALUES
('topic',	'Sean bienvenidos a nuestro sitio web.'),
('bot',	'MaxBot'),
('site_name',	'CyberOne'),
('info',	'Tu Comunidad Favorita');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_nick` varchar(20) NOT NULL,
  `user_email` varchar(190) NOT NULL DEFAULT 'sin_email@cyberone.cu',
  `user_passw` varchar(255) NOT NULL, -- bcrypt=60, argon2id=97 (el prefijo indica el algoritmo)
  `user_sexo` char(1) NOT NULL DEFAULT '',
  `user_age` tinyint unsigned NOT NULL DEFAULT 0,
  `acp` tinyint(1) NOT NULL DEFAULT 0,
  `user_priv` int unsigned NOT NULL DEFAULT 0,
  `user_mess` int unsigned NOT NULL DEFAULT 0,
  `user_thumb` varchar(64) NOT NULL DEFAULT 'default.png',
  `user_group` tinyint unsigned NOT NULL DEFAULT 1,
  `firma` text NOT NULL,
  `mudo` tinyint(1) NOT NULL DEFAULT 0,
  `user_last` int unsigned NOT NULL DEFAULT 0,
  `user_ip` varchar(45) NOT NULL DEFAULT '',
  `ip_long` varchar(45) NOT NULL DEFAULT '',
  `user_status` tinyint unsigned NOT NULL DEFAULT 0,
  `user_online` tinyint(1) NOT NULL DEFAULT 0,
  `user_cou` varchar(64) NOT NULL DEFAULT '',
  `user_start` int unsigned NOT NULL DEFAULT 1,
  `user_register` varchar(19) NOT NULL DEFAULT '',
  `estatus` tinyint unsigned NOT NULL DEFAULT 0,
  `code` varchar(64) NOT NULL DEFAULT '',
  `user_friends` int unsigned NOT NULL DEFAULT 0,
  `new_email` varchar(190) NOT NULL DEFAULT '',
  `last_time` varchar(19) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_nick` (`user_nick`),
  UNIQUE KEY `user_email` (`user_email`),
  KEY `user_online_status` (`user_online`, `user_status`),
  KEY `user_group` (`user_group`),
  KEY `user_mess` (`user_mess`),
  KEY `user_last` (`user_last`),
  KEY `estatus` (`estatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `user_nick`, `user_email`, `user_passw`, `user_sexo`, `user_age`, `acp`, `user_priv`, `user_mess`, `user_thumb`, `user_group`, `firma`, `mudo`, `user_last`, `user_ip`, `ip_long`, `user_status`, `user_online`, `user_cou`, `user_start`, `user_register`, `estatus`, `code`) VALUES
(1,	'admin',	'{email_admin}',	'{admin_password}',	'm',	26,	1,	255,	3,	'default.png',	16,	'',	0,	1576286734,	'127.0.0.1',	'127.0.0.1',	1,	0,	'',	5,	'{admin_create_date}',	1,	'MaxCode20');

DROP TABLE IF EXISTS `visitas`;
CREATE TABLE `visitas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `act` varchar(16) NOT NULL DEFAULT '',
  `stats` varchar(16) NOT NULL DEFAULT '',
  `max` int unsigned NOT NULL DEFAULT 0,
  `total` int unsigned NOT NULL DEFAULT 0,
  `visitas` int unsigned NOT NULL DEFAULT 0,
  `fecha` date NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fecha` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `mail_templates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL,
  `code` mediumtext NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `mail_templates` (`id`, `name`, `code`) VALUES
(2, 'recover_pass', '<meta name="viewport" content="width=device-width">\r\n<style type="text/css">\r\n    /* CLIENT-SPECIFIC STYLES */\r\n    #outlook a{padding:0;} /* Force Outlook to provide a "view in browser" message */\r\n    .ReadMsgBody{width:100%;} .ExternalClass{width:100%;} /* Force Hotmail to display emails at full width */\r\n    .ExternalClass, .ExternalClass p, .ExternalClass span, .ExternalClass font, .ExternalClass td, .ExternalClass div {line-height: 100%;} /* Force Hotmail to display normal line spacing */\r\n    body, table, td, a{-webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;} /* Prevent WebKit and Windows mobile changing default text sizes */\r\n    table, td{mso-table-lspace:0pt; mso-table-rspace:0pt;} /* Remove spacing between tables in Outlook 2007 and up */\r\n    img{-ms-interpolation-mode:bicubic;} /* Allow smoother rendering of resized image in Internet Explorer */\r\n\r\n    /* RESET STYLES */\r\n    body{margin:0; padding:0;}\r\n    img{border:0; height:auto; line-height:100%; outline:none; text-decoration:none;}\r\n    table{border-collapse:collapse !important;}\r\n    body{height:100% !important; margin:0; padding:0; width:100% !important;}\r\n\r\n    /* iOS BLUE LINKS */\r\n    .appleBody a {color:#68440a; text-decoration: none;}\r\n    .appleFooter a {color:#999999; text-decoration: none;}\r\n\r\n    /* MOBILE STYLES */\r\n    @media screen and (max-width: 525px) {\r\n\r\n        /* ALLOWS FOR FLUID TABLES */\r\n        table[class="wrapper"]{\r\n          width:100% !important;\r\n        }\r\n\r\n        /* ADJUSTS LAYOUT OF LOGO IMAGE */\r\n        td[class="logo"]{\r\n          text-align: left;\r\n          padding: 20px 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="logo"] img{\r\n          margin:0 auto!important;\r\n        }\r\n\r\n        /* USE THESE CLASSES TO HIDE CONTENT ON MOBILE */\r\n        td[class="mobile-hide"]{\r\n          display:none;}\r\n\r\n        img[class="mobile-hide"]{\r\n          display: none !important;\r\n        }\r\n\r\n        img[class="img-max"]{\r\n          max-width: 100% !important;\r\n          height:auto !important;\r\n        }\r\n\r\n        /* FULL-WIDTH TABLES */\r\n        table[class="responsive-table"]{\r\n          width:100%!important;\r\n        }\r\n\r\n        /* UTILITY CLASSES FOR ADJUSTING PADDING ON MOBILE */\r\n        td[class="padding"]{\r\n          padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        td[class="padding-copy"]{\r\n          padding: 10px 5% 10px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="padding-meta"]{\r\n          padding: 30px 5% 0px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="no-pad"]{\r\n          padding: 0 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="no-padding"]{\r\n          padding: 0 !important;\r\n        }\r\n\r\n        td[class="section-padding"]{\r\n          padding: 50px 15px 50px 15px !important;\r\n        }\r\n\r\n        td[class="section-padding-bottom-image"]{\r\n          padding: 50px 15px 0 15px !important;\r\n        }\r\n\r\n        /* ADJUST BUTTONS ON MOBILE */\r\n        td[class="mobile-wrapper"]{\r\n            padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        table[class="mobile-button-container"]{\r\n            margin:0 auto;\r\n            width:100% !important;\r\n        }\r\n\r\n        a[class="mobile-button"]{\r\n            width:80% !important;\r\n            padding: 15px !important;\r\n            border: 0 !important;\r\n            font-size: 16px !important;\r\n        }\r\n\r\n    }\r\n</style>\r\n</head>\r\n<body style="margin: 0; padding: 0;">\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center" style="padding: 7px 15px 70px 15px;" class="section-padding">\r\n            <table border="0" cellpadding="0" cellspacing="0" width="500" class="responsive-table">\r\n                <tr>\r\n                    <td>\r\n                        <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                            <tr>\r\n                                <td>\r\n                                    <!-- COPY -->\r\n                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                                        <tr>\r\n                                            <td align="center" style="font-size: 25px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">Comunidad {var_site_name}.</td>\r\n                                        </tr>\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 20px 0 0 0; font-size: 16px; line-height: 25px; font-family: Helvetica, Arial, sans-serif; color: #666666;" class="padding-copy">Recientemente solicitaste la recuperacion de tu clave. Te hemos enviado una nueva:</td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                            <tr>\r\n                                <td>\r\n\r\n <table width="100%" border="0" cellspacing="0" cellpadding="0" class="mobile-button-container">\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 25px 0 0 0;" class="padding-copy">\r\n                                                <table border="0" cellspacing="0" cellpadding="0" class="responsive-table">\r\n                                                    <tr>\r\n                                                        <td align="center"><a style="font-size: 16px; font-family: Helvetica, Arial, sans-serif; font-weight: normal; color: #ffffff; text-decoration: none; background-color: #5D9CEC; border-top: 15px solid #5D9CEC; border-bottom: 15px solid #5D9CEC; border-left: 25px solid #5D9CEC; border-right: 25px solid #5D9CEC; border-radius: 3px; -webkit-border-radius: 3px; -moz-border-radius: 3px; display: inline-block;" class="mobile-button">Clave:{var_user_pass}</a></td>\r\n                                                    </tr>\r\n                                                </table>\r\n                                            </td>\r\n                                        </tr>\r\n										                                        <tr>\r\n                                            <td align="center" style="padding: 20px 0 0 0; font-size: 16px; line-height: 25px; font-family: Helvetica, Arial, sans-serif; color: #666666;" class="padding-copy">Te recomendamos que una ves iniciada la sesion con esta nueva clave la cambies por una escogida por ti.</td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center">\r\n            <table width="100%" border="0" cellspacing="0" cellpadding="0" align="center">\r\n                <tr>\r\n                    <td style="padding: 20px 0px 20px 0px;">\r\n\r\n                        <table width="500" border="0" cellspacing="0" cellpadding="0" align="center" class="responsive-table">\r\n                            <tr>\r\n                                <td align="center" valign="middle" style="font-size: 12px; line-height: 18px; font-family: Helvetica, Arial, sans-serif; color:#666666;">\r\n                                    <span class="appleFooter" style="color:#666666;"><strong>Powered By {var_site_name} @2020</strong></span>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n</body>\r\n</html>'),
(1, 'register', '<body style="margin: 0; padding: 0;">\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center" style="padding: 7px 15px 70px 15px;" class="section-padding">\r\n            <table border="0" cellpadding="0" cellspacing="0" width="500" class="responsive-table">\r\n                <tr>\r\n                    <td>\r\n                        <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                            <tr>\r\n                                <td>\r\n                                    <!-- COPY -->\r\n                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                                        <tr>\r\n                                            <td align="center" style="font-size: 25px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">Comunidad {var_site_name}.</td>\r\n                                        </tr>\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 20px 0 0 0; font-size: 16px; line-height: 25px; font-family: Helvetica, Arial, sans-serif; color: #666666;" class="padding-copy">Te has registrado recientemente en la comunidad {var_site_name}, y hemos enviado este email para que verifiques tu cuenta.</td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                            <tr>\r\n                                <td>\r\n\r\n <table width="100%" border="0" cellspacing="0" cellpadding="0" class="mobile-button-container">\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 25px 0 0 0;" class="padding-copy">\r\n                                                <table border="0" cellspacing="0" cellpadding="0" class="responsive-table">\r\n                                                    <tr>\r\n                                                        <td align="center"><a href="{var_varification_link}" target="_blank" style="font-size: 16px; font-family: Helvetica, Arial, sans-serif; font-weight: normal; color: #ffffff; text-decoration: none; background-color: #5D9CEC; border-top: 15px solid #5D9CEC; border-bottom: 15px solid #5D9CEC; border-left: 25px solid #5D9CEC; border-right: 25px solid #5D9CEC; border-radius: 3px; -webkit-border-radius: 3px; -moz-border-radius: 3px; display: inline-block;" class="mobile-button">Verificar Cuenta &rarr;</a></td>\r\n                                                    </tr>\r\n                                                </table>\r\n                                            </td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center">\r\n            <table width="100%" border="0" cellspacing="0" cellpadding="0" align="center">\r\n                <tr>\r\n                    <td style="padding: 20px 0px 20px 0px;">\r\n\r\n                        <table width="500" border="0" cellspacing="0" cellpadding="0" align="center" class="responsive-table">\r\n                            <tr>\r\n                                <td align="center" valign="middle" style="font-size: 12px; line-height: 18px; font-family: Helvetica, Arial, sans-serif; color:#666666;">\r\n                                    <span class="appleFooter" style="color:#666666;">Powered By {var_site_name} @2020</span>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n</body>\r\n\r\n'),
(4, 'notification', '<meta name="viewport" content="width=device-width">\r\n<style type="text/css">\r\n    /* CLIENT-SPECIFIC STYLES */\r\n    #outlook a{padding:0;} /* Force Outlook to provide a "view in browser" message */\r\n    .ReadMsgBody{width:100%;} .ExternalClass{width:100%;} /* Force Hotmail to display emails at full width */\r\n    .ExternalClass, .ExternalClass p, .ExternalClass span, .ExternalClass font, .ExternalClass td, .ExternalClass div {line-height: 100%;} /* Force Hotmail to display normal line spacing */\r\n    body, table, td, a{-webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;} /* Prevent WebKit and Windows mobile changing default text sizes */\r\n    table, td{mso-table-lspace:0pt; mso-table-rspace:0pt;} /* Remove spacing between tables in Outlook 2007 and up */\r\n    img{-ms-interpolation-mode:bicubic;} /* Allow smoother rendering of resized image in Internet Explorer */\r\n\r\n    /* RESET STYLES */\r\n    body{margin:0; padding:0;}\r\n    img{border:0; height:auto; line-height:100%; outline:none; text-decoration:none;}\r\n    table{border-collapse:collapse !important;}\r\n    body{height:100% !important; margin:0; padding:0; width:100% !important;}\r\n\r\n    /* iOS BLUE LINKS */\r\n    .appleBody a {color:#68440a; text-decoration: none;}\r\n    .appleFooter a {color:#999999; text-decoration: none;}\r\n\r\n    /* MOBILE STYLES */\r\n    @media screen and (max-width: 525px) {\r\n\r\n        /* ALLOWS FOR FLUID TABLES */\r\n        table[class="wrapper"]{\r\n          width:100% !important;\r\n        }\r\n\r\n        /* ADJUSTS LAYOUT OF LOGO IMAGE */\r\n        td[class="logo"]{\r\n          text-align: left;\r\n          padding: 20px 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="logo"] img{\r\n          margin:0 auto!important;\r\n        }\r\n\r\n        /* USE THESE CLASSES TO HIDE CONTENT ON MOBILE */\r\n        td[class="mobile-hide"]{\r\n          display:none;}\r\n\r\n        img[class="mobile-hide"]{\r\n          display: none !important;\r\n        }\r\n\r\n        img[class="img-max"]{\r\n          max-width: 100% !important;\r\n          height:auto !important;\r\n        }\r\n\r\n        /* FULL-WIDTH TABLES */\r\n        table[class="responsive-table"]{\r\n          width:100%!important;\r\n        }\r\n\r\n        /* UTILITY CLASSES FOR ADJUSTING PADDING ON MOBILE */\r\n        td[class="padding"]{\r\n          padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        td[class="padding-copy"]{\r\n          padding: 10px 5% 10px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="padding-meta"]{\r\n          padding: 30px 5% 0px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="no-pad"]{\r\n          padding: 0 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="no-padding"]{\r\n          padding: 0 !important;\r\n        }\r\n\r\n        td[class="section-padding"]{\r\n          padding: 50px 15px 50px 15px !important;\r\n        }\r\n\r\n        td[class="section-padding-bottom-image"]{\r\n          padding: 50px 15px 0 15px !important;\r\n        }\r\n\r\n        /* ADJUST BUTTONS ON MOBILE */\r\n        td[class="mobile-wrapper"]{\r\n            padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        table[class="mobile-button-container"]{\r\n            margin:0 auto;\r\n            width:100% !important;\r\n        }\r\n\r\n        a[class="mobile-button"]{\r\n            width:80% !important;\r\n            padding: 15px !important;\r\n            border: 0 !important;\r\n            font-size: 16px !important;\r\n        }\r\n\r\n    }\r\n</style>\r\n</head>\r\n<body style="margin: 0; padding: 0;">\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center" style="padding: 7px 15px 70px 15px;" class="section-padding">\r\n            <table border="0" cellpadding="0" cellspacing="0" width="500" class="responsive-table">\r\n                <tr>\r\n                    <td>\r\n                        <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                            <tr>\r\n                                <td>\r\n                                    <!-- COPY -->\r\n                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                                        <tr>\r\n                                            <td align="center" style="font-size: 25px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">Comunidad CyberOne.</td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                            <tr>\r\n                                <td>\r\n\r\n <table width="100%" border="0" cellspacing="0" cellpadding="0" class="mobile-button-container">\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 25px 0 0 0;" class="padding-copy">\r\n                                                <table border="0" cellspacing="0" cellpadding="0" class="responsive-table">\r\n                                                    <tr>\r\n                                                        <td align="center"><a style="font-size: 16px; font-family: Helvetica, Arial, sans-serif; font-weight: normal; color: #ffffff; text-decoration: none; background-color: #5D9CEC; border-top: 15px solid #5D9CEC; border-bottom: 15px solid #5D9CEC; border-left: 25px solid #5D9CEC; border-right: 25px solid #5D9CEC; border-radius: 3px; -webkit-border-radius: 3px; -moz-border-radius: 3px; display: inline-block;" class="mobile-button">{var_user_sms}</a></td>\r\n                                                    </tr>\r\n                                                </table>\r\n                                            </td>\r\n                                        </tr>\r\n										                                        \r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center">\r\n            <table width="100%" border="0" cellspacing="0" cellpadding="0" align="center">\r\n                <tr>\r\n                    <td style="padding: 20px 0px 20px 0px;">\r\n\r\n                        <table width="500" border="0" cellspacing="0" cellpadding="0" align="center" class="responsive-table">\r\n                            <tr>\r\n                                <td align="center" valign="middle" style="font-size: 12px; line-height: 18px; font-family: Helvetica, Arial, sans-serif; color:#666666;">\r\n                                    <span class="appleFooter" style="color:#666666;"><strong>Powered By CyberOne @2020</strong></span>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n</body>\r\n</html>'),
(3, 'recover_pass_link', '<meta name="viewport" content="width=device-width">\r\n<style type="text/css">\r\n    /* CLIENT-SPECIFIC STYLES */\r\n    #outlook a{padding:0;} /* Force Outlook to provide a "view in browser" message */\r\n    .ReadMsgBody{width:100%;} .ExternalClass{width:100%;} /* Force Hotmail to display emails at full width */\r\n    .ExternalClass, .ExternalClass p, .ExternalClass span, .ExternalClass font, .ExternalClass td, .ExternalClass div {line-height: 100%;} /* Force Hotmail to display normal line spacing */\r\n    body, table, td, a{-webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;} /* Prevent WebKit and Windows mobile changing default text sizes */\r\n    table, td{mso-table-lspace:0pt; mso-table-rspace:0pt;} /* Remove spacing between tables in Outlook 2007 and up */\r\n    img{-ms-interpolation-mode:bicubic;} /* Allow smoother rendering of resized image in Internet Explorer */\r\n\r\n    /* RESET STYLES */\r\n    body{margin:0; padding:0;}\r\n    img{border:0; height:auto; line-height:100%; outline:none; text-decoration:none;}\r\n    table{border-collapse:collapse !important;}\r\n    body{height:100% !important; margin:0; padding:0; width:100% !important;}\r\n\r\n    /* iOS BLUE LINKS */\r\n    .appleBody a {color:#68440a; text-decoration: none;}\r\n    .appleFooter a {color:#999999; text-decoration: none;}\r\n\r\n    /* MOBILE STYLES */\r\n    @media screen and (max-width: 525px) {\r\n\r\n        /* ALLOWS FOR FLUID TABLES */\r\n        table[class="wrapper"]{\r\n          width:100% !important;\r\n        }\r\n\r\n        /* ADJUSTS LAYOUT OF LOGO IMAGE */\r\n        td[class="logo"]{\r\n          text-align: left;\r\n          padding: 20px 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="logo"] img{\r\n          margin:0 auto!important;\r\n        }\r\n\r\n        /* USE THESE CLASSES TO HIDE CONTENT ON MOBILE */\r\n        td[class="mobile-hide"]{\r\n          display:none;}\r\n\r\n        img[class="mobile-hide"]{\r\n          display: none !important;\r\n        }\r\n\r\n        img[class="img-max"]{\r\n          max-width: 100% !important;\r\n          height:auto !important;\r\n        }\r\n\r\n        /* FULL-WIDTH TABLES */\r\n        table[class="responsive-table"]{\r\n          width:100%!important;\r\n        }\r\n\r\n        /* UTILITY CLASSES FOR ADJUSTING PADDING ON MOBILE */\r\n        td[class="padding"]{\r\n          padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        td[class="padding-copy"]{\r\n          padding: 10px 5% 10px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="padding-meta"]{\r\n          padding: 30px 5% 0px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="no-pad"]{\r\n          padding: 0 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="no-padding"]{\r\n          padding: 0 !important;\r\n        }\r\n\r\n        td[class="section-padding"]{\r\n          padding: 50px 15px 50px 15px !important;\r\n        }\r\n\r\n        td[class="section-padding-bottom-image"]{\r\n          padding: 50px 15px 0 15px !important;\r\n        }\r\n\r\n        /* ADJUST BUTTONS ON MOBILE */\r\n        td[class="mobile-wrapper"]{\r\n            padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        table[class="mobile-button-container"]{\r\n            margin:0 auto;\r\n            width:100% !important;\r\n        }\r\n\r\n        a[class="mobile-button"]{\r\n            width:80% !important;\r\n            padding: 15px !important;\r\n            border: 0 !important;\r\n            font-size: 16px !important;\r\n        }\r\n\r\n    }\r\n</style>\r\n</head>\r\n<body style="margin: 0; padding: 0;">\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center" style="padding: 7px 15px 70px 15px;" class="section-padding">\r\n            <table border="0" cellpadding="0" cellspacing="0" width="500" class="responsive-table">\r\n                <tr>\r\n                    <td>\r\n                        <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                            \r\n                                <td>\r\n                                    <!-- COPY -->\r\n                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                                        <tr>\r\n                                            <td align="center" style="font-size: 25px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">Comunidad {var_site_name}.</td>\r\n                                        </tr>\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 20px 0 0 0; font-size: 16px; line-height: 25px; font-family: Helvetica, Arial, sans-serif; color: #666666;" class="padding-copy">Nos preocupa tu seguridad, por eso te hemos enviado este correo para que confirmes que deseas cambiar tu clave.</td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                            <tr>\r\n                                <td>\r\n\r\n <table width="100%" border="0" cellspacing="0" cellpadding="0" class="mobile-button-container">\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 25px 0 0 0;" class="padding-copy">\r\n                                                <table border="0" cellspacing="0" cellpadding="0" class="responsive-table">\r\n                                                    <tr>\r\n                                                        <td align="center"><a href="{var_confirm_link}" target="_blank" style="font-size: 16px; font-family: Helvetica, Arial, sans-serif; font-weight: normal; color: #ffffff; text-decoration: none; background-color: #5D9CEC; border-top: 15px solid #5D9CEC; border-bottom: 15px solid #5D9CEC; border-left: 25px solid #5D9CEC; border-right: 25px solid #5D9CEC; border-radius: 3px; -webkit-border-radius: 3px; -moz-border-radius: 3px; display: inline-block;" class="mobile-button">Confirmar &rarr;</a></td>\r\n                                                    </tr>\r\n                                                </table>\r\n                                            </td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center">\r\n            <table width="100%" border="0" cellspacing="0" cellpadding="0" align="center">\r\n                <tr>\r\n                    <td style="padding: 20px 0px 20px 0px;">\r\n\r\n                        <table width="500" border="0" cellspacing="0" cellpadding="0" align="center" class="responsive-table">\r\n                            <tr>\r\n                                <td align="center" valign="middle" style="font-size: 12px; line-height: 18px; font-family: Helvetica, Arial, sans-serif; color:#666666;">\r\n                                    <span class="appleFooter" style="color:#666666;">Powered By {var_site_name} @2020</span>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n</body>\r\n</html>'),
(5, 'chk_email', '<meta name="viewport" content="width=device-width">\r\n<style type="text/css">\r\n    /* CLIENT-SPECIFIC STYLES */\r\n    #outlook a{padding:0;} /* Force Outlook to provide a "view in browser" message */\r\n    .ReadMsgBody{width:100%;} .ExternalClass{width:100%;} /* Force Hotmail to display emails at full width */\r\n    .ExternalClass, .ExternalClass p, .ExternalClass span, .ExternalClass font, .ExternalClass td, .ExternalClass div {line-height: 100%;} /* Force Hotmail to display normal line spacing */\r\n    body, table, td, a{-webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;} /* Prevent WebKit and Windows mobile changing default text sizes */\r\n    table, td{mso-table-lspace:0pt; mso-table-rspace:0pt;} /* Remove spacing between tables in Outlook 2007 and up */\r\n    img{-ms-interpolation-mode:bicubic;} /* Allow smoother rendering of resized image in Internet Explorer */\r\n\r\n    /* RESET STYLES */\r\n    body{margin:0; padding:0;}\r\n    img{border:0; height:auto; line-height:100%; outline:none; text-decoration:none;}\r\n    table{border-collapse:collapse !important;}\r\n    body{height:100% !important; margin:0; padding:0; width:100% !important;}\r\n\r\n    /* iOS BLUE LINKS */\r\n    .appleBody a {color:#68440a; text-decoration: none;}\r\n    .appleFooter a {color:#999999; text-decoration: none;}\r\n\r\n    /* MOBILE STYLES */\r\n    @media screen and (max-width: 525px) {\r\n\r\n        /* ALLOWS FOR FLUID TABLES */\r\n        table[class="wrapper"]{\r\n          width:100% !important;\r\n        }\r\n\r\n        /* ADJUSTS LAYOUT OF LOGO IMAGE */\r\n        td[class="logo"]{\r\n          text-align: left;\r\n          padding: 20px 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="logo"] img{\r\n          margin:0 auto!important;\r\n        }\r\n\r\n        /* USE THESE CLASSES TO HIDE CONTENT ON MOBILE */\r\n        td[class="mobile-hide"]{\r\n          display:none;}\r\n\r\n        img[class="mobile-hide"]{\r\n          display: none !important;\r\n        }\r\n\r\n        img[class="img-max"]{\r\n          max-width: 100% !important;\r\n          height:auto !important;\r\n        }\r\n\r\n        /* FULL-WIDTH TABLES */\r\n        table[class="responsive-table"]{\r\n          width:100%!important;\r\n        }\r\n\r\n        /* UTILITY CLASSES FOR ADJUSTING PADDING ON MOBILE */\r\n        td[class="padding"]{\r\n          padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        td[class="padding-copy"]{\r\n          padding: 10px 5% 10px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="padding-meta"]{\r\n          padding: 30px 5% 0px 5% !important;\r\n          text-align: center;\r\n        }\r\n\r\n        td[class="no-pad"]{\r\n          padding: 0 0 20px 0 !important;\r\n        }\r\n\r\n        td[class="no-padding"]{\r\n          padding: 0 !important;\r\n        }\r\n\r\n        td[class="section-padding"]{\r\n          padding: 50px 15px 50px 15px !important;\r\n        }\r\n\r\n        td[class="section-padding-bottom-image"]{\r\n          padding: 50px 15px 0 15px !important;\r\n        }\r\n\r\n        /* ADJUST BUTTONS ON MOBILE */\r\n        td[class="mobile-wrapper"]{\r\n            padding: 10px 5% 15px 5% !important;\r\n        }\r\n\r\n        table[class="mobile-button-container"]{\r\n            margin:0 auto;\r\n            width:100% !important;\r\n        }\r\n\r\n        a[class="mobile-button"]{\r\n            width:80% !important;\r\n            padding: 15px !important;\r\n            border: 0 !important;\r\n            font-size: 16px !important;\r\n        }\r\n\r\n    }\r\n</style>\r\n</head>\r\n<body style="margin: 0; padding: 0;">\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center" style="padding: 7px 15px 70px 15px;" class="section-padding">\r\n            <table border="0" cellpadding="0" cellspacing="0" width="500" class="responsive-table">\r\n                <tr>\r\n                    <td>\r\n                        <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                            \r\n                                <td>\r\n                                    <!-- COPY -->\r\n                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">\r\n                                        <tr>\r\n                                            <td align="center" style="font-size: 25px; font-family: Helvetica, Arial, sans-serif; color: #333333; padding-top: 30px;" class="padding-copy">Comunidad {var_site_name}.</td>\r\n                                        </tr>\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 20px 0 0 0; font-size: 16px; line-height: 25px; font-family: Helvetica, Arial, sans-serif; color: #666666;" class="padding-copy">Hola {var_user}, nos preocupa tu seguridad, por eso te hemos enviado este correo para que confirmes que deseas cambiar tu correo de registro.</td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                            <tr>\r\n                                <td>\r\n\r\n <table width="100%" border="0" cellspacing="0" cellpadding="0" class="mobile-button-container">\r\n                                        <tr>\r\n                                            <td align="center" style="padding: 25px 0 0 0;" class="padding-copy">\r\n                                                <table border="0" cellspacing="0" cellpadding="0" class="responsive-table">\r\n                                                    <tr>\r\n                                                        <td align="center"><a href="{var_chk_link}" target="_blank" style="font-size: 16px; font-family: Helvetica, Arial, sans-serif; font-weight: normal; color: #ffffff; text-decoration: none; background-color: #5D9CEC; border-top: 15px solid #5D9CEC; border-bottom: 15px solid #5D9CEC; border-left: 25px solid #5D9CEC; border-right: 25px solid #5D9CEC; border-radius: 3px; -webkit-border-radius: 3px; -moz-border-radius: 3px; display: inline-block;" class="mobile-button">Confirmar &rarr;</a></td>\r\n                                                    </tr>\r\n                                                </table>\r\n                                            </td>\r\n                                        </tr>\r\n                                    </table>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n<table border="0" cellpadding="0" cellspacing="0" width="100%">\r\n    <tr>\r\n        <td bgcolor="#ffffff" align="center">\r\n            <table width="100%" border="0" cellspacing="0" cellpadding="0" align="center">\r\n                <tr>\r\n                    <td style="padding: 20px 0px 20px 0px;">\r\n\r\n                        <table width="500" border="0" cellspacing="0" cellpadding="0" align="center" class="responsive-table">\r\n                            <tr>\r\n                                <td align="center" valign="middle" style="font-size: 12px; line-height: 18px; font-family: Helvetica, Arial, sans-serif; color:#666666;">\r\n                                    <span class="appleFooter" style="color:#666666;">Powered By {var_site_name} @2020</span>\r\n                                </td>\r\n                            </tr>\r\n                        </table>\r\n                    </td>\r\n                </tr>\r\n            </table>\r\n        </td>\r\n    </tr>\r\n</table>\r\n\r\n</body>\r\n</html>');

ALTER TABLE `mail_templates` AUTO_INCREMENT = 6;

SET foreign_key_checks = 1;

-- +------------------------------------------------------------------------+
-- | Notas de mantenimiento
-- +------------------------------------------------------------------------+
-- | `cmds` es la tabla del bus de mensajes del chat: el gateway hace
-- |   SELECT ... FROM cmds WHERE id > ? AND mfrom <> ? AND (mdest=0 OR mdest=?)
-- | y un DELETE de las entradas con más de 10 minutos cada 15 ciclos. De ahí
-- |   KEY mfrom_mdest y KEY mtime, y el id BIGINT (rotación alta).
-- |
-- | `mess` e `messages` se distinguen igual que antes:
-- |   mess      historial privado del chat (de/para)
-- |   messages  bandeja de mensajes offline, con visto
-- |
-- | No hay claves foráneas a propósito. El chat borra usuarios y mensajes
-- | de forma independiente y una FK convertiría un borrado normal en un
-- | error 1451. Los índices cubren las mismas consultas sin ese coste.
-- +------------------------------------------------------------------------+
