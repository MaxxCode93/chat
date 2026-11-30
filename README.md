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

Abre `http://localhost/tu-carpeta/instalar` y sigue el asistente. Al terminar:

- se crea `storage/INSTALL_YES` y el instalador queda bloqueado,
- se genera el esquema de base de datos desde `install/schema.sql`,
- se crea el usuario administrador con contraseña hasheada.

### 4. Comprobar

```bash
php install/check.php
```

Debe terminar con `0 fallos`.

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
| `/recuperar/{id}` | Recuperar contraseña |
| `/verificar-correo/{id}` | Confirmar cambio de email |
| `/descargar/archivo/{u}/{f}` | Descargar archivo compartido |
| `/descargar/audio/{f}` | Descargar nota de voz |
| `/avatar/{src}/{thumb}` | Servir miniatura de avatar |
| `POST /subir/avatar` · `/subir/archivo` · `/subir/audio` | Subidas |
| `/panel/{seccion}` | Administración (en desarrollo) |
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

## Pruebas

```bash
php tests/router_test.php          # 13 rutas
php tests/portability_test.php     # 8 casos de subcarpeta
php tests/dispatch_test.php        # lista blanca de acciones del gateway
php tests/passwords_paths_test.php # hashing y path traversal
php tests/js_syntax_test.php       # sintaxis JS, rutas y recursos (usa node --check)
php tests/htaccess_test.php        # portabilidad de Apache (sin rutas absolutas)
php tests/schema_test.php          # invariantes del esquema y deriva código/SQL
php tests/gateway_test.php         # ejecuta el gateway con mysqli simulado (38 casos)
```

---

## Si las rutas dan 404 en XAMPP

El síntoma es un `POST /chat_new/gateway 404 (Not Found)` en la consola al
cargar el chat. Significa que Apache no está aplicando el `.htaccess`.

**Causa 1 — `AllowOverride` en `None`** (lo más habitual en XAMPP).

Edita `C:/xampp/apache/conf/httpd.conf`, busca el bloque de tu `DocumentRoot`
y cámbialo:

```apache
<Directory "C:/xampp/htdocs">
    # AllowOverride None   <-- antes
    AllowOverride All      # <-- ahora
</Directory>
```

Reinicia Apache. Comprueba que `mod_rewrite` también está activo: en el mismo
archivo debe haber una línea `LoadModule rewrite_module modules/mod_rewrite.so`
sin `#` delante.

**Causa 2 — el cliente no puede esperar.** No hace falta: `ajax.js` detecta el
404 en `/gateway`, cambia a `index.php/gateway` y reintenta solo. Esa variante
funciona sin reescritura gracias a `PATH_INFO`. Sólo verás un 404 en la consola
del navegador la primera vez; después ya no.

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
| 3 | Refactor por módulos + SQL preparado + CSRF | ⏳ |
| 4 | Long-polling optimizado | ⏳ |
| 5 | Rediseño de UI | ⏳ |
| 6 | Panel de administración (nuevo) | ⏳ |
| 7 | Docker, CI | ⏳ |

Hoja de ruta completa en [`docs/ROADMAP.md`](docs/ROADMAP.md).
Cambios de seguridad en [`docs/FASE-0-SEGURIDAD.md`](docs/FASE-0-SEGURIDAD.md).

---

## Licencia y autoría

Proyecto original de Maxwell (`carlosmaxwell93@gmail.com`). Esta versión es una
modernización del mismo código.
