# Propuesta de nueva estructura del proyecto

**Fecha:** 30 de noviembre de 2026
**Estado:** pendiente de aprobación — no se ha modificado nada

---

## 1. Diagnóstico de la estructura actual

```
chat/
├── admin.php            ← controlador suelto en la raíz
├── downfile.php         ← idem
├── home.php             ← idem
├── index.php            ← idem
├── install.php          ← 405 líneas mezclando lógica y HTML
├── .htaccess            ← 43 reglas de reescritura
├── xc_clases/           ← "clases" (en realidad controladores y un monolito)
├── xc_error/            ← logs dentro del docroot
├── xc_include/          ← config + 677 KB de GeoIP + funciones
├── xc_install/          ← datos del instalador accesibles por web
├── xc_signup/           ← activación, recuperación, cambio de email
├── xc_static/           ← 14 MB de assets (3 Bootstrap, 2 jQuery)
├── xc_uploads/          ← archivos de usuarios dentro del docroot
└── xc_web/              ← 7,4 MB de assets que solo usa el welcome
```

### Problemas concretos

| Problema | Consecuencia |
|---|---|
| Todo mezclado: lógica, vistas, config y assets en el mismo nivel | Cualquiera puede pedir `/xc_include/config.php` si el `.htaccess` falla |
| Logs y datos del instalador dentro del docroot | Fuga de rutas internas y del esquema SQL |
| Prefijo `xc_` en todo | 253 referencias que hay que mantener; el prefijo no aporta nada |
| 43 `RewriteRule` a mano | Cada URL nueva = tocar el `.htaccess` y arriesgar conflictos |
| Controladores en la raíz (`home.php`, `admin.php`…) | Imposible distinguir qué es punto de entrada y qué es librería |
| `xc_clases/server.php` con 60 métodos | Un solo archivo de 1.448 líneas con toda la lógica del chat |
| Assets duplicados | ~15 MB de Bootstrap y jQuery repetidos, versiones distintas |
| Sin separación dev/producción | Dependencias, caches y tests mezclados con el código |

---

## 2. Estructura propuesta

```
chat/
│
├── public/                        ← ÚNICO directorio expuesto por el servidor
│   ├── index.php                  ← front controller (todo pasa por aquí)
│   ├── .htaccess                  ← 3 reglas, no 43
│   ├── assets/
│   │   ├── css/app.css            ← compilado
│   │   ├── js/app.js              ← compilado
│   │   └── img/                   ← logotipos, favicons
│   └── uploads/                   ← archivos de usuarios
│       ├── avatars/
│       ├── files/
│       ├── voice/
│       └── .htaccess              ← sin ejecución de PHP
│
├── app/                           ← código, FUERA del docroot
│   ├── Http/
│   │   ├── Kernel.php             ← arranque: config, sesión, errores
│   │   ├── Router.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── Middleware/
│   │   │   ├── AuthMiddleware.php
│   │   │   ├── CsrfMiddleware.php
│   │   │   └── RateLimitMiddleware.php
│   │   └── Controllers/
│   │       ├── HomeController.php
│   │       ├── GatewayController.php   ← el antiguo server.php
│   │       └── AccountController.php
│   │
│   ├── Modules/                   ← una carpeta por dominio
│   │   ├── Auth/
│   │   │   ├── AuthController.php
│   │   │   ├── AuthService.php
│   │   │   ├── PasswordHasher.php
│   │   │   └── UserRepository.php
│   │   ├── Chat/
│   │   │   ├── ChatController.php
│   │   │   ├── MessageService.php
│   │   │   ├── MessageRepository.php
│   │   │   └── CommandQueue.php
│   │   ├── Contacts/              ← amigos y bloqueos
│   │   ├── Presence/              ← usuarios online
│   │   ├── Media/                 ← subidas, avatares, notas de voz
│   │   ├── Moderation/            ← bans, mute, palabras prohibidas
│   │   └── Admin/                 ← se construye al final
│   │
│   ├── Support/
│   │   ├── Database/
│   │   │   ├── Connection.php
│   │   │   └── QueryBuilder.php
│   │   ├── Security/
│   │   │   ├── Csrf.php
│   │   │   ├── Session.php
│   │   │   └── PathGuard.php
│   │   ├── Validation/
│   │   └── Logging/
│   │
│   └── Views/                     ← plantillas PHP
│       ├── layouts/
│       ├── pages/
│       ├── partials/
│       └── errors/
│
├── config/
│   ├── app.php
│   ├── database.php
│   ├── chat.php                   ← intervalo de polling, límites
│   └── local.php.example          ← credenciales (ignorado por git)
│
├── database/
│   ├── schema.sql
│   ├── migrations/
│   │   ├── 001_create_users.sql
│   │   └── ...
│   └── seeds/
│
├── resources/                      ← fuentes de frontend (sin compilar)
│   ├── css/
│   │   └── app.css
│   ├── js/
│   │   ├── app.js
│   │   ├── modules/
│   │   │   ├── chat.js
│   │   │   ├── presence.js
│   │   │   └── uploader.js
│   │   └── vendors.js
│   └── views/                      ← si se adopta un motor de plantillas
│
├── storage/                        ← FUERA del docroot, nunca accesible por web
│   ├── logs/
│   │   ├── app.log
│   │   └── php-error.log
│   ├── cache/
│   └── sessions/
│
├── tests/
│   ├── Unit/
│   └── Feature/
│
├── vendor/                         ← Composer (ignorado por git)
├── .env.example
├── .gitignore
├── composer.json
├── package.json                    ← Vite para assets
├── phpunit.xml
├── README.md
└── ROADMAP.md
```

---

## 3. Equivalencias: de dónde viene cada cosa

| Hoy | Después |
|---|---|
| `index.php`, `home.php` | `public/index.php` + `app/Http/Controllers/HomeController.php` |
| `admin.php` | `app/Modules/Admin/` (al final) |
| `install.php` | `app/Http/Controllers/InstallController.php` + `app/Views/install/` |
| `downfile.php`, `downvoice.php` | `MediaController::download()` (un solo método) |
| `xc_clases/server.php` | `GatewayController` → se reparte entre `Modules/*` |
| `xc_clases/upload.php`, `file.php`, `resize.php` | `app/Modules/Media/` |
| `xc_clases/smtp/` | Composer: `phpmailer/phpmailer` |
| `xc_include/config.php` | `config/local.php` + `.env` |
| `xc_include/func.inc.php` | `app/Support/` |
| `xc_include/ip.php` + `GeoIP.dat` | `maxmind-db/reader` con `.mmdb` (actualizado y más ligero) |
| `xc_include/settings.php` | `config/app.php` |
| `xc_signup/*` | `Modules/Auth/` |
| `xc_static/*`, `xc_web/*` | `resources/` (fuente) → `public/assets/` (compilado) |
| `xc_uploads/*` | `public/uploads/` |
| `xc_error/*.log` | `storage/logs/` |
| `xc_install/data/*.sql` | `database/` |
| 43 `RewriteRule` | 1 front controller + rutas en `app/Http/Router.php` |
| `?page=users` | `/usuarios` (URLs limpias, definidas en un solo sitio) |

**Resultado:** de 8 carpetas con prefijo, 4 `.php` sueltos en la raíz y 43 reglas
de servidor → **1 directorio público, 7 módulos, 1 router**.

---

## 4. Cómo migrar sin romper nada

Dos pasos deliberadamente **separados**. Hacerlos a la vez es la forma más fiable
de no saber qué falló.

### Paso A — Reorganización mecánica (sin tocar la lógica)

1. Crear la estructura nueva.
2. Mover archivos y **reescribir las 253 referencias** a rutas (script automático + revisión).
3. Un solo `public/index.php` que despacha a los controladores actuales.
4. Eliminar las 43 reglas del `.htaccess` sustituyéndolas por el router.
5. Comprobar: cada pantalla y cada acción responden igual que antes.

**Riesgo:** bajo. No cambia ni una línea de lógica de negocio.
**Verificable:** sí, con una lista de comprobación de todas las acciones.

### Paso B — Refactor del código dentro de la estructura nueva

1. Extraer `server.php` a los módulos.
2. SQL preparado, CSRF, validación.
3. Tests.

Aquí se aplica el patrón *strangler*: los módulos nuevos van sustituyendo
funciones del monolito una por una, y lo que falte se atiende desde un
`LegacyBridge` hasta que no quede nada.

---

## 5. Decisiones que hay que tomar

### 5.1 Dónde vive el código (docroot)

Hay tres formas de tener `public/` como única carpeta expuesta:

| Opción | Cómo | Ventaja | Inconveniente |
|---|---|---|---|
| **A. Virtual host** | `DocumentRoot .../public` | Correcto y limpio | Hay que configurar Apache una vez |
| **B. `.htaccess` raíz** | Todo redirige a `public/` | Funciona en XAMPP sin tocar nada | El código sigue técnicamente accesible |
| **C. Sin `public/`** | Mantener raíz como docroot | Cero configuración | Pierdes la mitad del beneficio |

Mi recomendación: **A** para el proyecto real, con **B** como red de seguridad
para quien clone el repo y lo abra en XAMPP sin configurar nada.

### 5.2 Idioma de los nombres

Hoy está mezclado: `xc_clases/server.php` tiene funciones `signup`, `message`,
`enviar_mensaje`, `del_foto`, `viewban`. La propuesta es **inglés para código y
rutas** (`Modules/Chat/MessageService.php`) y **español solo en lo que ve el
usuario** (textos de la interfaz, mensajes de error). Es lo estándar y evita
que medio proyecto hable un idioma y medio otro.

### 5.3 Nombres de tablas

`users`, `cmds`, `mess`, `bwords`, `blokings`, `visitas`, `admins`… Renombrarlas
(`messages`, `blocked_users`, `visits`, `banned_words`) es coherente, pero
implica tocar las 148 consultas del monolito **a la vez** que la estructura.

Recomendación: **dejar las tablas como están en el Paso A**, y renombrarlas
dentro del Paso B, cuando el código que las usa ya esté troceado por módulos.
Así cada renombrado se puede probar por separado.

### 5.4 Qué pasa con el panel de administración

Se construye al final (como pediste) sobre `app/Modules/Admin/`, con las mismas
piezas que el resto. Mientras tanto, las 28 rutas del `.htaccess` que apuntan a
`xc_PnHjZR_admin/` simplemente no existirán — hoy ya dan 404.

---

## 6. Qué se gana, en concreto

| Antes | Después |
|---|---|
| 8 carpetas con prefijo `xc_` | 0 prefijos |
| 4 `.php` sueltos en la raíz | 1 (`public/index.php`) |
| 43 reglas de rewrite a mano | 1 router con rutas nombradas |
| 1 archivo de 1.448 líneas | 7 módulos con responsabilidad única |
| Logs y config accesibles por web | Fuera del docroot, imposible por diseño |
| 21 MB de assets duplicados | 1 pipeline (Vite), versiones fijadas |
| Instalación manual en XAMPP | `docker compose up` |
| Sin tests | Suite ejecutable |

---

## 7. Orden de trabajo propuesto

```
0. Fase 0 — Seguridad y PHP 8                        ✅ hecha
1. Reorganización de estructura (esta propuesta)      ← siguiente
2. Base de datos: utf8mb4, InnoDB, índices, migraciones
3. Refactor de código por módulos + SQL preparado + CSRF
4. Long-polling optimizado
5. Rediseño de UI
6. Panel de administración
7. Docker, CI, tests, documentación
```

Las fases 2, 3 y 4 se benefician enormemente de tener ya la estructura nueva:
cada cambio queda aislado en su módulo en vez de en un archivo de 1.448 líneas.
