# Propuesta de estructura — ajustada a tus condiciones

**Estado:** pendiente de aprobación · no se ha modificado nada de código

---

## Tres condiciones que manda tu mensaje

| Condición | Cómo se cumple |
|---|---|
| **Sin Composer** | Autoload propio con `spl_autoload_register` (ya lo usas en `server.php`). Las dependencias (PHPMailer, GeoIP) viven en el repo, en `app/lib/`. |
| **Pocas carpetas** | De 8 carpetas con prefijo → **6 carpetas planas**. Sin `Http/`, sin `Modules/`, sin `Support/`, sin `resources/`. |
| **El chat sigue siendo el mismo** | **Rangos, privilegios, estrellas y todo lo demás no se tocan.** Se mueven de sitio, no se reescriben. Detalle en la sección 3. |

---

## 1. La estructura

```
chat/
│
├── index.php              ← ÚNICO php en la raíz: front controller + router
├── .htaccess              ← 3 reglas en vez de 43
│
├── app/                   ← el código. Todo lo que no es accesible por URL.
│   ├── bootstrap.php      ← arranque: config, autoload, seguridad, sesión
│   ├── routes.php         ← todas las URLs del sitio en un solo archivo
│   ├── Controller.php     ← clase base (render, json, redirect)
│   │
│   ├── controllers/       ← reciben la petición y llaman al módulo
│   │   ├── HomeController.php
│   │   ├── AuthController.php
│   │   ├── GatewayController.php    ← el antiguo xc_clases/server.php
│   │   ├── AccountController.php
│   │   ├── MediaController.php      ← subidas y descargas (antes 4 archivos)
│   │   └── InstallController.php
│   │
│   ├── modules/           ← la lógica del chat, un archivo por dominio
│   │   ├── auth.php       ← registro, login, activación, recuperar clave
│   │   ├── chat.php       ← mensajes, salas, topic
│   │   ├── ranks.php      ← RANGOS, PRIVILEGIOS, ESTRELLAS  ⚠️ intacto
│   │   ├── contacts.php   ← amigos, bloqueos, solicitudes
│   │   ├── presence.php   ← online, ausentes, last seen
│   │   ├── media.php      ← avatares, archivos, notas de voz
│   │   ├── moderation.php ← kick, ban, mute, palabras prohibidas
│   │   └── admin.php      ← se escribe al final, desde cero
│   │
│   ├── lib/               ← piezas reutilizables, sin lógica de negocio
│   │   ├── Database.php   ← una sola conexión (hoy hay mysqli + PDO a la vez)
│   │   ├── Password.php   ← ya hecho en Fase 0
│   │   ├── Security.php   ← ya hecho en Fase 0
│   │   ├── Session.php
│   │   ├── Csrf.php
│   │   ├── Validator.php
│   │   ├── GeoIP.php
│   │   └── Mailer/        ← PHPMailer, tal y como está
│   │
│   ├── views/             ← plantillas
│   │   ├── layout.php
│   │   ├── home.php
│   │   ├── install.php
│   │   └── errors/
│   │
│   └── config/
│       ├── config.php          ← ya no tiene credenciales (Fase 0)
│       ├── config.local.php    ← credenciales (fuera de git)
│       └── settings.php        ← nombre del sitio, token admin
│
├── assets/                ← fusión de xc_static + xc_web
│   ├── css/  js/  img/  fonts/  sound/
│   ├── vendor/            ← bootstrap, jquery, icofont, alertify, aos…
│   ├── plugins/
│   └── skin/              ← home.tpl, welcome.tpl, offline.tpl
│
├── uploads/               ← archivos de usuarios
│   ├── files/  thumbs/  voice/  banners/  temp/
│   └── .htaccess          ← sin ejecución de PHP
│
├── install/               ← instalador y su SQL
│   ├── index.php
│   └── schema.sql
│
├── storage/               ← logs, cache, sesiones (nada de esto por URL)
│   └── logs/
│
└── docs/                  ← los .md que ya tienes
    ├── ROADMAP.md
    ├── FASE-0-SEGURIDAD.md
    └── ESTRUCTURA-PROPUESTA.md
```

**6 carpetas.** Ninguna anidada más de dos niveles. Nada de `app/Http/Controllers/Auth/`.

### Qué pasa con las URLs

Un solo archivo `routes.php`, todas las rutas juntas:

```php
// app/routes.php
return [
    '/'              => ['HomeController', 'index'],
    '/server'        => ['GatewayController', 'handle'],   // el chat (AJAX)
    '/login'         => ['AuthController', 'login'],
    '/activation'    => ['AuthController', 'activation'],
    '/recover'       => ['AuthController', 'recover'],
    '/chk_email'     => ['AuthController', 'changeEmail'],
    '/down_file'     => ['MediaController', 'downloadFile'],
    '/down_voice'    => ['MediaController', 'downloadVoice'],
    '/fotoup'        => ['MediaController', 'uploadAvatar'],
    '/save_voice'    => ['MediaController', 'saveVoice'],
    '/admin'         => ['AdminController', 'index'],      // fase 6
];
```

Se acaban las 43 `RewriteRule` a mano y los conflictos de regex.
El cliente JS **no cambia ni una línea**: sigue llamando a `/server` con el mismo protocolo.

---

## 2. De dónde viene cada cosa

| Hoy | Después | Se toca la lógica? |
|---|---|---|
| `index.php`, `home.php` | `index.php` + `controllers/HomeController.php` | No |
| `admin.php` | `controllers/AdminController.php` (fase 6) | No |
| `install.php` | `install/index.php` + `InstallController` | No |
| `downfile.php`, `downvoice.php`, `service.php`, `upload.php`, `file.php` | `controllers/MediaController.php` + `modules/media.php` | Solo se unifican |
| `xc_clases/server.php` | `GatewayController` → reparte a `modules/*` | **Sí, pero por partes** |
| `xc_clases/resize.php` | `lib/Image.php` | No |
| `xc_clases/smtp/` | `lib/Mailer/` | No |
| `xc_include/config.php` | `app/config/config.php` | No |
| `xc_include/settings.php` | `app/config/settings.php` | No |
| `xc_include/ip.php` + `GeoIP.dat` | `lib/GeoIP.php` + `assets/geoip/GeoIP.dat` | No |
| `xc_include/func.inc.php` | `app/bootstrap.php` + `lib/` | Mínimo |
| `xc_signup/*.php` | `controllers/AuthController.php` + `modules/auth.php` | No |
| `xc_static/*` + `xc_web/*` | `assets/*` | No (solo rutas) |
| `xc_uploads/*` | `uploads/*` | No |
| `xc_error/*.log` | `storage/logs/` | No |
| `xc_install/data/*.sql` | `install/schema.sql` | No |
| 43 reglas `.htaccess` | `app/routes.php` | — |

---

## 3. Lo que se queda exactamente igual (importante)

Esto **no se reescribe**, solo cambia de archivo. La lógica es la misma línea por línea:

### Sistema de rangos — `user_group` (1 a 16)
```
1 Registrado · 2 Nivel 1 · 3 Nivel 2 · 4 Estrella · 5 Prince · 6 Princess
7 Destacado · 8 Chico VIP · 9 Chica VIP · 10 Reina · 11 Asistente
12 Operador · 13 Supervisor · 14 Sub-Admin · 15 Admin · 16 Webmaster
```
Se mueve a `modules/ranks.php`. Los IDs no cambian: hay usuarios y código que dependen de ellos.

### Privilegios — `user_priv` (bitmask)
```
1 = ver IP       2 = kick        4 = ban         8 = ver mensajes
16 = silenciar   128 = inmune   255 = administrador
```
Mismo bitmask, mismas comprobaciones (`if (($priv & 2) != 2)`).

### Estrellas — `user_start`
Sistema de puntuación visual del usuario. Intacto.

### Todo lo demás del chat
Salas públicas y privados · mensajes y historial · amigos y solicitudes ·
bloqueos · archivos y avatares · notas de voz · YouTube · banners · ranking ·
kick/ban/mute · palabras prohibidas · país por GeoIP · temas · contador de visitas.

**Regla que aplicaré en todo el proceso:** si una función del chat deja de
comportarse exactamente igual, es un bug. No hay "mejoras" de comportamiento no
pedidas dentro del sistema de rangos.

---

## 4. Cómo se hace (4 pasos, cada uno verificable)

### Paso 1 — Esqueleto y router *(sin mover nada todavía)*
- Crear `app/`, `assets/`, `uploads/`, `install/`, `storage/`, `docs/`.
- `index.php` + `routes.php` + `bootstrap.php` + autoload.
- **Prueba:** la página principal responde igual que ahora. Nada más se ha tocado.

### Paso 2 — Mover archivos y reescribir rutas
- Mover las 8 carpetas y los 4 `.php` de la raíz (script + revisión manual).
- Reescribir las **253 referencias** a rutas.
- Fusionar `xc_static` + `xc_web` en `assets/` (resolviendo los 2 nombres que chocan: `css/style.css` y `js/main.js`).
- **Prueba:** recorrido completo de todas las pantallas y las 46 acciones del chat.

### Paso 3 — Trocear `server.php` por módulos
- `ranks.php` primero, con sus pruebas (es lo más sensible).
- Después `chat`, `contacts`, `presence`, `media`, `moderation`.
- El `GatewayController` mantiene el mismo protocolo `data=act=...` → el cliente no se entera.
- **Prueba:** cada acción responde con el mismo formato que antes.

### Paso 4 — Mejoras sobre la estructura nueva
- SQL preparado, CSRF, validación, una sola conexión.
- **Aquí, y solo aquí**, los cambios de comportamiento que ya acordamos.

---

## 5. Qué se gana

| Antes | Después |
|---|---|
| 8 carpetas con prefijo `xc_` | 6 carpetas sin prefijo |
| 4 `.php` sueltos en la raíz | 1 (`index.php`) |
| 43 reglas de rewrite | 1 archivo de rutas |
| 1 archivo de 1.448 líneas con 60 métodos | 6 controladores + 8 módulos |
| 2 conexiones a la base de datos a la vez | 1 |
| Logs y config expuestos por URL | Bloqueados + fuera de la vista |
| 21 MB de assets duplicados | 1 carpeta `assets/` |
| Sin estructura clara | Rutas, controladores, módulos, librería: sabes dónde va cada cosa |

---

## 6. Nota honesta sobre lo que NO resuelve esto

Reorganizar carpetas **no arregla la seguridad por sí solo**. El SQL injection
sigue ahí hasta el Paso 4. Lo que consigue la estructura es que, cuando llegue
ese momento, cada arreglo quede aislado en su módulo en vez de en un archivo de
1.448 líneas donde todo se rompe junto.

Orden realista: **estructura → base de datos → SQL preparado → polling → UI → admin**.
