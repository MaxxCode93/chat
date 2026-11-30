# Fase 0 — Seguridad y compatibilidad con PHP 8

**Fecha:** 30 de noviembre de 2026
**Objetivo:** que el chat funcione en PHP 8 sin romperse y cerrar los agujeros de seguridad críticos, sin cambiar la experiencia de los usuarios.

---

## 1. Resumen

| # | Problema | Impacto antes | Estado |
|---|---|---|---|
| 1 | `each()` en PHPMailer/SMTP | **Fatal error** al enviar cualquier correo (registro, recuperación de clave) en PHP 8 | ✅ corregido |
| 2 | `utf8_encode()` | Aviso de deprecación en cada guardado de perfil/firma | ✅ corregido |
| 3 | Errores MySQL como excepción | Un error SQL devolvía **pantalla en blanco / 500** y mataba el long-polling | ✅ corregido |
| 4 | `md5()` para contraseñas | Contraseñas reversibles con rainbow tables | ✅ `password_hash` + migración transparente |
| 5 | Columna `user_passw varchar(50)` | Los hashes nuevos se **truncaban** → nadie podía iniciar sesión | ✅ `varchar(255)` + migración |
| 6 | `install.php` sin guardia | Cualquiera podía **borrar la base de datos** reinstalando | ✅ bloqueado con 403 |
| 7 | Path traversal en 3 archivos | Lectura arbitraria de archivos del servidor | ✅ corregido |
| 8 | `method_exists` sin lista blanca | Cualquiera podía invocar **cualquier método** de la clase | ✅ lista blanca + sesión |
| 9 | Credenciales en el repositorio | `root/usbw` y SMTP expuestos | ✅ fuera de git + `.gitignore` |
| 10 | Ejecución de PHP en `xc_uploads` | Subida de webshell | ✅ `.htaccess` con motor apagado |
| 11 | Sesión débil | Session fixation, cookie accesible por JS | ✅ `use_strict_mode` + `regenerate_id` + `HttpOnly`/`SameSite` |
| 12 | Errores mostrados al usuario | Fuga de rutas y esquema de BD | ✅ solo al log |

**Verificación:** 30/30 archivos PHP lintan limpio en PHP 8.5 · 19/19 pruebas de hashing y rutas · 13/13 pruebas de despacho.

---

## 2. Cómo aplicar los cambios

### 2.1 Código

Los cambios ya están en la rama. Solo hay que desplegar y **rotar credenciales**:

1. Copiar `xc_include/config.example.php` a `xc_include/config.local.php` con las credenciales reales.
2. Borrar `xc_include/config.php` del servidor (ya no hace falta: `config.local.php` manda).
3. Cambiar la contraseña de MySQL y las de SMTP (estuvieron en el repositorio).
4. Cambiar `$adm_token` en `xc_include/settings.php` → **y a la vez** el nombre de la carpeta `xc_<token>_admin` y las 28 rutas del `.htaccess`.
5. Ejecutar la migración de base de datos:

```bash
mysql -u usuario -p nombre_bd < xc_install/migrations/2026_11_30_fase0_seguridad.sql
```

6. Comprobar el entorno:

```bash
php xc_install/check.php
```

Salida esperada: `0 fallos`.

### 2.2 Qué pasa con las contraseñas actuales

Nada. Los usuarios siguen entrando con su contraseña de siempre:

- El sistema detecta que el hash guardado es MD5 (32 caracteres hex).
- Lo verifica correctamente.
- **En ese mismo instante** lo sustituye por un hash bcrypt/argon2id.
- A partir de ahí la cuenta ya está protegida.

No se pide nada al usuario y no se pierde ninguna cuenta. El MD5 va desapareciendo conforme la gente inicia sesión.

---

## 3. Archivos tocados

### Nuevos

| Archivo | Función |
|---|---|
| `xc_include/security.php` | Errores, sesión endurecida, cabeceras, helpers de rutas seguras |
| `xc_include/passwords.php` | Hashing moderno + verificación de hashes legacy MD5 |
| `xc_include/config.example.php` | Plantilla de credenciales |
| `xc_uploads/.htaccess` | Bloquea ejecución de código en las subidas |
| `xc_install/migrations/2026_11_30_fase0_seguridad.sql` | Ampliar `user_passw` |
| `xc_install/check.php` | Comprobador de entorno (CLI) |
| `.gitignore` | Credenciales, logs, subidas, binarios |
| `FASE-0-SEGURIDAD.md` | Este documento |

### Modificados

| Archivo | Cambio |
|---|---|
| `xc_clases/server.php` | Lista blanca de acciones, sesión obligatoria, `xc_verify`/`xc_hash`, rehash en login, `session_regenerate_id`, sin `utf8_encode`, guardas en el bucle principal |
| `xc_include/config.php` | Credenciales externas, `utf8mb4`, errores al log, 503 en vez de error en blanco |
| `xc_include/database.php` | PDO con `utf8mb4`, sin fuga de mensajes de error |
| `install.php` | Bloqueo si ya está instalado, `password_hash` para el admin, `config.local.php` |
| `admin.php` | Comprueba sesión de administrador y existencia del panel |
| `downfile.php` | Path traversal cerrado |
| `xc_clases/downvoice.php` | Path traversal cerrado |
| `xc_clases/service.php` | Path traversal + validación de índice |
| `xc_clases/smtp/class.smtp.php` | `each()` → `foreach` |
| `xc_clases/smtp/class.phpmailer.php` | `each()` → `foreach` |
| `xc_signup/rpass.php` | Nueva clave con `password_hash` |
| `xc_install/data/sql.initial.$.sql` | `user_passw varchar(255)` |
| `.htaccess` | Bloqueo de `.log/.dat/.sql`, `xc_error`, `xc_install/data` |

### Eliminados del índice de git (siguen en el servidor)

`xc_include/config.php`, `xc_include/GeoIP.dat`, logs de `xc_error/` y los archivos subidos por usuarios (`xc_uploads/`).

---

## 4. Pruebas ejecutadas

```
PHP 8.5.13
  Sintaxis ............ 30/30 archivos OK
  Hashes .............. 11/11  (moderno, MD5 legacy, casos borde)
  Path traversal ......  8/8   (../, ..\, byte nulo, rutas absolutas)
  Despacho de acciones. 13/13  (whitelist, internos bloqueados, anónimos)
  check.php ........... 17 OK / 0 fallos
```

Reproducibles con `php xc_install/check.php`.

---

## 5. Lo que **no** se ha tocado todavía

Para que no haya sorpresas:

- **SQL injection**: sigue habiendo consultas construidas por concatenación. Cerrada la puerta del despacho, pero la Fase 2 las migra a consultas preparadas.
- **CSRF**: no hay tokens todavía.
- **Panel de administración**: no está en el repositorio (28 rutas del `.htaccess` apuntan a `xc_PnHjZR_admin/`).
- **Tablas MyISAM** y charset mixto `latin1/utf8/utf8mb4`.
- **Long-polling cada 5 s** sin optimizar.
- **UI**: intacta. Es la Fase 4.
