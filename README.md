# CyberOne v5.0.1

Chat y comunidad en PHP 8 + MySQL. Evolución del CyberOne 4.1.1 Beta (antes
XenCuba): mismo sistema de rangos, privilegios y estrellas, con el código
reorganizado, asegurado y compatible con PHP 8.

---

## Requisitos

| Componente | Versión |
|---|---|
| PHP | **8.0 mínimo** · recomendado 8.4 |
| Extensiones | `mysqli`, `pdo_mysql`, `mbstring`, `gd`, `openssl` |
| MySQL / MariaDB | 5.7+ / 10.3+ |
| Apache | 2.4 con `mod_rewrite` (o el servidor equivalente con un front controller) |

Sin Composer. Sin dependencias externas: todo lo necesario está en el repositorio.

---

## Instalación

### 1. Colocar el proyecto

Funciona en cualquier ruta: `/`, `/chat`, `/cualquiernombre`. No hay que configurar
nada especial, la base pública se detecta sola.

### 2. Credenciales de base de datos

```bash
cp app/config/config.example.php app/config/config.local.php
```

Edita `app/config/config.local.php` con tus datos:

```php
$server   = 'localhost';
$username = 'usuario_mysql';
$password = 'tu_clave';
$database = 'chat';
```

> Este archivo está en `.gitignore`: las credenciales nunca se suben al repositorio.
> También puedes usar las variables de entorno `XC_DB_HOST`, `XC_DB_USER`,
> `XC_DB_PASS`, `XC_DB_NAME`.

### 3. Instalar

Crea primero en MySQL o phpMyAdmin una **base de datos vacía** y apunta la
configuración a ella. Si ya existe `config.local.php`, el asistente lo usará
sin modificarlo; también admite las variables de entorno anteriores. Si no hay
configuración, podrás introducirla en el asistente.

El repositorio incluye `storage/INSTALL_YES` para proteger instalaciones
existentes. **Solo para una instalación nueva**, después de comprobar que no hay
datos que conservar, elimina ese archivo localmente para desbloquear el
asistente. No lo elimines en una instalación en uso.

Abre `http://localhost/tu-carpeta/instalar` (no la carpeta `Install`) y elige
el correo y la contraseña del usuario `admin` (entre 6 y 72 bytes). Al terminar:

- se generan y comprueban las tablas desde `install/schema.sql`,
- se crea el administrador con contraseña hasheada,
- se crea `storage/INSTALL_YES` y el instalador vuelve a quedar bloqueado.

El asistente rechaza bases con tablas o vistas y **nunca las borra**. Si falla
la importación, pueden quedar tablas parciales: revisa el error y usa una base
vacía antes de reintentar. No importes el SQL directamente sin configurar el
administrador: contiene marcadores que el asistente sustituye.

En servidores públicos, limita el acceso al instalador mientras está
desbloqueado. Borra `diagnostico.php` del servidor después de utilizarlo.

### 4. Comprobar

```bash
php install/check.php
```

Debe terminar con `0 fallos`.

### 5. Correo de activación y recuperación

Configura el SMTP en el panel y, para una instalación pública, define la URL
completa del sitio en `app/config/config.local.php` (incluida su subcarpeta):

```php
define('XC_PUBLIC_URL', 'https://ejemplo.com/chat');
```

También se puede usar la variable de entorno `XC_PUBLIC_URL`. En `localhost`,
`127.0.0.1` o `[::1]` se detecta automáticamente. Para otros hosts es obligatoria:
el servidor no utiliza la cabecera `Host` recibida para construir enlaces de
cuenta. Los enlaces usan `index.php/…` y requieren soporte de `PATH_INFO`.

La recuperación envía un enlace de un solo uso, válido una hora, que permite
elegir una nueva contraseña. Los antiguos enlaces de recuperación por ID ya no
son válidos: hay que solicitar uno nuevo. Las cuentas pendientes con códigos de
activación antiguos que no sean de 32 caracteres hexadecimales deben pedir el
reenvío. Cambiar la contraseña no cierra automáticamente otras sesiones ya
abiertas.

---

## Estructura

```
chat/
├── index.php          front controller y router
├── app/               código: controllers, lib, views, config
├── assets/            css, js, img, fonts, vendor
├── storage/           almacenamiento (solo public/ es accesible por URL)
├── install/           instalador, esquema y migraciones
├── docs/              documentación
└── tests/             pruebas sin dependencias
```

Detalle completo en [`docs/ESTRUCTURA.md`](docs/ESTRUCTURA.md).

---

## Rutas

| Ruta | Qué hace |
|---|---|
| `/` | Portada / chat |
| `POST /gateway` | Endpoint del chat (AJAX del cliente) |
| `/activar/{code}` | Activación de cuenta |
| `GET/POST /recuperar/{token}` | Elegir una nueva contraseña |
| `/verificar-correo/{id}` | Confirmar cambio de email |
| `/descargar/archivo/{u}/{f}` | Descargar archivo compartido |
| `/descargar/audio/{f}` | Descargar nota de voz |
| `/avatar/{src}/{thumb}` | Servir miniatura de avatar |
| `POST /subir/avatar` · `/subir/archivo` · `/subir/audio` | Subidas |
| `/panel/{seccion}` | Administración |
| `/instalar` | Asistente de instalación |

---

## Comportamiento del sistema

Se conserva **sin cambios** respecto a la versión anterior:

- **Rangos** (`user_group`, 1-16): Registrado, Nivel 1-2, Estrella, Prince, Princess,
  Destacado, Chico/Chica VIP, Reina, Asistente, Operador, Supervisor, Sub-Admin,
  Admin, Webmaster.
- **Privilegios** (`user_priv`, bitmask): 1 ver IP · 2 kick · 4 ban · 8 ver mensajes ·
  16 silenciar · 128 inmune · 255 administrador.
- **Estrellas** (`user_start`).
- Salas públicas y privados, amigos, bloqueos, avatares, archivos, notas de voz,
  YouTube, banners, moderación, palabras prohibidas, ranking, visitas.

Las tablas de la base de datos mantienen sus nombres originales.

---

## Apariencia

El botón de la barra alterna entre tema automático, claro y oscuro. En modo
automático se sigue la preferencia del sistema; la selección se guarda en el
navegador y también se aplica al panel de administración. El botón del panel
permite cambiarla sin volver al chat.

La portada de invitados muestra una instantánea de los datos de `start()`:
cuentas registradas, usuarios marcados en línea, ranking por `user_mess` y
staff conectado (`user_group >= 11`). El contador del ranking puede incluir
transferencias de mensajes. No son datos en tiempo real: el botón «Actualizar»
consulta de nuevo y, si falla, se conserva la última instantánea disponible.

Los colores personalizados de los mensajes se conservan al enviarlos. Para
pintarlos, el cliente aclara u oscurece sólo los que no tienen suficiente
contraste con el fondo; el negro predeterminado usa el texto normal del tema.
No se cambian los mensajes guardados ni el formato del protocolo.

---

## Pruebas

```bash
php tests/router_test.php          # rutas
php tests/portability_test.php     # subcarpetas
php tests/dispatch_test.php        # lista blanca de acciones del gateway
php tests/passwords_paths_test.php # hashing y path traversal
php tests/js_syntax_test.php       # sintaxis JS (usa node --check)
php tests/htaccess_test.php        # comprobación estática de reglas y rutas
php tests/schema_test.php          # invariantes del esquema
php tests/gateway_test.php         # gateway con mysqli simulado
php tests/admin_test.php           # permisos y acciones del panel
php tests/auth_network_test.php    # IP, GeoIP opcional y comandos
php tests/installer_test.php       # pruebas locales del instalador
php tests/theme_test.php           # paletas, contraste y cobertura del tema
php tests/landing_start_test.php   # datos reales y vacíos de la portada
php tests/account_links_test.php    # enlaces de cuenta y tokens seguros
node tests/ajax_protocol_test.js   # serialización y cola del cliente
node tests/message_colors_test.js  # contraste de colores personalizados
```

Para probar la instalación y el chat con MySQL real, define
`XC_INSTALL_TEST_HOST`, `XC_INSTALL_TEST_USER` y `XC_INSTALL_TEST_PASS` para
una **cuenta de pruebas** con permiso de crear y eliminar bases, y ejecuta:

```bash
php tests/installer_test.php
python3 tests/install_e2e_test.py
python3 tests/account_mail_e2e_test.py
```

Las pruebas crean y eliminan únicamente sus propias bases de nombre aleatorio;
no utilizan la base configurada para el sitio. Las pruebas HTTP necesitan PHP
CLI con `mysqli` y Python 3, y admiten `XC_PHP_BIN` si `php` no está en el PATH.
La de correo utiliza un SMTP local simulado y no envía mensajes reales.

### Pruebas opcionales en navegador

`tests/theme_browser_test.js` y `tests/login_browser_test.js` requieren Node.js,
`playwright-core` y Chromium. Define `XC_UI_URL` (URL de la instalación
terminada en `/`), `XC_UI_USER` y `XC_UI_PASS` para una **cuenta administradora
de prueba**. Si Chromium no está en la ruta habitual de Playwright, indica su
ejecutable con `XC_BROWSER_EXECUTABLE`.

```bash
node tests/theme_browser_test.js
node tests/login_browser_test.js
```

Úsalas **sólo en una instalación de pruebas**, no en la sala de producción: la
primera inicia sesión, envía mensajes públicos y abre el panel; la segunda crea
un usuario persistente y requiere que el registro de prueba no exija activación
por correo (`reg_mail=0`). Comprueban temas, portada, datos y estados de error,
registro, acceso, salida, el error de recuperación para un correo inexistente,
avisos y tamaños de escritorio y móvil (con interacción táctil emulada). Estas
dependencias son sólo para pruebas, no para el sitio.

---

## Si las rutas dan 404 en Apache

Un `POST /chat_new/gateway 404 (Not Found)` puede indicar que Apache no está
aplicando el `.htaccess`. Comprueba `AllowOverride` y `mod_rewrite` en la
configuración de tu servidor. En USBWebserver, utiliza su configuración de
Apache y su propio `DocumentRoot`; no son necesariamente los de XAMPP.

Por ejemplo, **solo para XAMPP**, edita `C:/xampp/apache/conf/httpd.conf`, busca
el bloque de su `DocumentRoot` y, si es necesario, cámbialo:

```apache
<Directory "C:/xampp/htdocs">
    # AllowOverride None   <-- antes
    AllowOverride All      # <-- ahora
</Directory>
```

Reinicia Apache. Comprueba que `mod_rewrite` también está activo: en el mismo
archivo debe haber una línea `LoadModule rewrite_module modules/mod_rewrite.so`
sin `#` delante.

Como alternativa, `ajax.js` detecta un 404 en `/gateway`, cambia a
`index.php/gateway` y reintenta. Esa variante depende de que el servidor acepte
`PATH_INFO`.

El `.htaccess` **no usa `RewriteBase` ni `ErrorDocument` con rutas absolutas**
a propósito: ambos se resuelven contra el `DocumentRoot` y romperían la
portabilidad en subcarpeta. `php tests/htaccess_test.php` lo verifica.

---

## Estado del proyecto

| Fase | Contenido | Estado |
|---|---|---|
| 0 | Seguridad y compatibilidad PHP 8 | ✅ |
| 1 | Estructura, rutas amigables, almacenamiento unificado | ✅ |
| 2 | Base de datos: utf8mb4, InnoDB, índices, conexión única | ✅ |
| 3 | Refactor por módulos + SQL preparado + CSRF | ✅ |
| 4 | Long-polling optimizado | ✅ |
| 5 | Rediseño de UI | ✅ |
| 6 | Panel de administración (nuevo) | ✅ |
| 7 | Docker, CI | ⏳ |

Hoja de ruta completa en [`docs/ROADMAP.md`](docs/ROADMAP.md).
Cambios de seguridad en [`docs/FASE-0-SEGURIDAD.md`](docs/FASE-0-SEGURIDAD.md).

---

## Licencia y autoría

Proyecto original de Maxwell (`carlosmaxwell93@gmail.com`). Esta versión es una
modernización del mismo código.
