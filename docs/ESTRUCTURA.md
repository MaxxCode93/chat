# Estructura del proyecto

**Estado:** aplicada · todas las fases de reorganización completadas
**Sin Composer** · **6 carpetas** · **portable a cualquier subcarpeta**

---

## 1. Árbol

```
chat/
├── index.php              ← ÚNICO php en la raíz: front controller + router
├── .htaccess              ← una regla de reescritura (antes: 43)
│
├── app/                   ← código (no accesible por URL)
│   ├── bootstrap.php      ← arranque: rutas base, autoload, seguridad
│   ├── lib/
│   │   ├── Router.php     ← rutas amigables
│   │   ├── Security.php   ← hardening, rutas seguras
│   │   ├── Password.php   ← hash moderno + MD5 legacy
│   │   ├── GeoIP.php
│   │   ├── ImageResizer.php
│   │   ├── helpers.php    ← xc_view(), crear_newpass(), xc_flag()
│   │   └── Mailer/        ← PHPMailer (tal cual)
│   ├── controllers/
│   │   ├── Home.php            ← portada (antes home.php + func.inc.php)
│   │   ├── ChatGateway.php     ← el chat (antes xc_clases/server.php)
│   │   ├── AuthActivate.php    ← antes xc_signup/activation.php
│   │   ├── AuthRecover.php     ← antes xc_signup/rpass.php
│   │   ├── AuthEmailChange.php ← antes xc_signup/chk_email.php
│   │   ├── AvatarUpload.php    ← antes xc_clases/upload.php
│   │   ├── AvatarServe.php     ← antes xc_clases/service.php
│   │   ├── FileUpload.php      ← antes xc_clases/file.php
│   │   ├── FileDownload.php    ← antes downfile.php
│   │   ├── VoiceUpload.php     ← antes xc_clases/save_voice.php
│   │   ├── VoiceDownload.php   ← antes xc_clases/downvoice.php
│   │   ├── Admin.php           ← antes admin.php (se rehace en la fase 6)
│   │   └── Install.php         ← puerta del instalador
│   ├── views/             ← antes xc_static/skin/*.tpl
│   │   ├── home.php
│   │   ├── welcome.php
│   │   ├── offline.php
│   │   └── errors/404.php
│   └── config/
│       ├── config.php          ← configuración (sin credenciales)
│       ├── config.local.php    ← credenciales (ignorado por git)
│       ├── config.example.php
│       ├── settings.php        ← nombre del sitio, token admin
│       └── database.php        ← conexión PDO secundaria
│
├── assets/                ← antes xc_static/ + xc_web/
│   ├── css/  js/  img/  fonts/  sound/
│   ├── plugins/  vendor/       ← bootstrap, jquery, icofont…
│   └── brand/                  ← logotipos y favicons
│
├── storage/               ← TODO el almacenamiento, en un solo sitio
│   ├── public/            ← lo único que se sirve al navegador
│   │   ├── avatars/44/    ← miniaturas 44×42   (antes thumbs/0)
│   │   ├── avatars/200/   ← miniaturas 200×200 (antes thumbs/1)
│   │   ├── avatars/450/   ← miniaturas 450     (antes thumbs/2)
│   │   ├── files/         ← archivos compartidos
│   │   ├── voice/         ← notas de voz
│   │   ├── banners/
│   │   └── geoip/
│   ├── logs/              ← antes xc_error/
│   ├── cache/
│   ├── sessions/
│   ├── temp/              ← temporales de subida
│   ├── INSTALL_YES        ← estado del sitio
│   ├── ONLINE_YES
│   └── .htaccess          ← bloquea todo salvo public/
│
├── install/
│   ├── index.php          ← asistente (antes install.php)
│   ├── check.php          ← comprobador de entorno
│   ├── schema.sql         ← antes xc_install/data/sql.initial.$.sql
│   ├── migrations/
│   └── css/  js/
│
├── docs/
└── tests/
```

---

## 2. Rutas amigables

Todo pasa por `index.php`. La tabla de rutas está en `index.php` (visible de un vistazo):

| Ruta | Antes |
|---|---|
| `/` | `home.php` |
| `POST /gateway` | `xc_clases/server.php` |
| `/activar/{code}` | `xc_signup/activation.php?code=` |
| `/recuperar/{id}` | `xc_signup/rpass.php?id=` |
| `/verificar-correo/{id}` | `xc_signup/chk_email.php?id=` |
| `/descargar/archivo/{u}/{f}` | `downfile.php?u=&f=` |
| `/descargar/audio/{f}` | `xc_clases/downvoice.php?f=` |
| `/avatar/{src}/{thumb}` | `xc_clases/service.php?src=&thumb=` |
| `POST /subir/avatar` | `xc_clases/upload.php` |
| `POST /subir/archivo` | `xc_clases/file.php` |
| `POST /subir/audio` | `xc_clases/save_voice.php` |
| `/panel/{seccion}` | `admin.php` (y las 28 rutas del `.htaccess`) |
| `/instalar` | `install.php` |

---

## 3. Portabilidad

El proyecto funciona igual en:

```
http://localhost/                ->  XC_BASE = ''
http://localhost/chat/           ->  XC_BASE = '/chat'
http://localhost/cualquiernombre/ ->  XC_BASE = '/cualquiernombre'
http://localhost/a/b/c/          ->  XC_BASE = '/a/b/c'
```

**Cómo funciona:** `app/bootstrap.php` deriva la base de `$_SERVER['SCRIPT_NAME']`.
Todo lo demás usa tres funciones:

```php
xc_url('gateway')            // /chat/gateway
xc_asset('js/main.js')       // /chat/assets/js/main.js?v=123456
xc_public('avatars/44/x.png')// /chat/storage/public/avatars/44/x.png
xc_path('logs/app.log')      // ruta absoluta en disco
```

En las vistas y el HTML:

```html
<link rel="stylesheet" href="<?= xc_asset('css/style.css') ?>">
<img src="<?= xc_public('avatars/44/' . $thumb) ?>">
```

En JavaScript, `index.php` inyecta la base y el resto usa `XC.url()`:

```javascript
url: XC.url('gateway')                   // POST del chat
XC.url('storage/public/avatars/44/x.png')
```

**Comprobado con tests:** `tests/portability_test.php` (8 casos) y
`tests/router_test.php` (13 casos).

> En producción, la forma limpia es un *VirtualHost* con
> `DocumentRoot` en la raíz del proyecto. El `.htaccess` ya funciona sin
> tocar nada en XAMPP.

---

## 4. Seguridad del almacenamiento

`storage/` está separado en dos mitades:

- **`storage/public/`** → lo que el navegador puede pedir (avatares, archivos, voz).
  Tiene su propio `.htaccess` con el motor PHP apagado.
- **Todo lo demás** (`logs`, `cache`, `sessions`, `temp`) → bloqueado por
  `storage/.htaccess` y por la regla `RedirectMatch 403 ^/storage/(?!public/).*$`.

Los logs ya no se pueden pedir por URL, y las credenciales
(`app/config/config.local.php`) tampoco.

---

## 5. Lo que NO ha cambiado

El sistema del chat se ha movido de archivo, no se ha reescrito:

- **Rangos** `user_group` 1-16 (Registrado → Webmaster)
- **Privilegios** `user_priv` bitmask 1/2/4/8/16/128/255
- **Estrellas** `user_start`
- Salas, mensajes, amigos, bloqueos, moderación, avatares, voz, YouTube, banners
- El protocolo `data=act=...` entre el cliente y el gateway

Las tablas de base de datos conservan sus nombres a propósito.

---

## 6. Verificación

```bash
php install/check.php          # 18 comprobaciones de entorno
php tests/router_test.php      # 13 rutas
php tests/portability_test.php # 8 casos de subcarpeta
php tests/dispatch_test.php    # whitelist del gateway
php tests/passwords_paths_test.php  # hashing y path traversal
```

Todas en verde. Los 34 archivos PHP compilan sin errores en PHP 8.
