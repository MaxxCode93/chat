# CyberOne — Plan de modernización

Estado del proyecto y hoja de ruta acordada: **evolución por fases** (sin reescritura),
**long-polling optimizado** (sin WebSockets por ahora) y **rediseño completo de la UI**.

| Fase | Contenido | Estado |
|---|---|---|
| **0** | Seguridad y compatibilidad PHP 8 | ✅ **completada** — ver [`FASE-0-SEGURIDAD.md`](FASE-0-SEGURIDAD.md) |
| **1** | **Reorganización de estructura (sin Composer, 6 carpetas)** | ✅ **completada** — ver [`ESTRUCTURA.md`](ESTRUCTURA.md) |
| **2** | Base de datos: utf8mb4, InnoDB, índices, conexión única | ✅ **completada** |
| 3 | Refactor por módulos + SQL preparado + CSRF | ⏳ |
| 4 | Long-polling optimizado | ⏳ |
| 5 | Rediseño de UI | ⏳ |
| 6 | Panel de administración (nuevo, desde cero) | ⏳ |
| 7 | Proyecto: Docker, CI, tests | ⏳ |

> El proyecto está en **desarrollo local, sin producción**. No hay usuarios ni datos
> que preservar: se puede romper y rehacer sin coste. Esto permite ser agresivo
> con la estructura.

---

## Fase 2 — Base de datos (utf8mb4, InnoDB, índices) ✅

**Objetivo:** cerrar los problemas estructurales de datos antes de tocar la lógica.

- [x] `utf8mb4` en las 17 tablas (había 13 en `utf8` de 3 bytes y `mess` en `latin1`:
      los emojis y todo lo que queda fuera del BMP se guardaba mal)
- [x] MyISAM → **InnoDB** en las 15 tablas que lo usaban: transacciones y bloqueo por fila
- [x] Índices reales: `cmds(mfrom,mdest)`, `cmds(mtime)`, `users(user_online,user_status)`,
      `users(user_last)`, `friends(de,estado)`, `friends(para,estado)`,
      `messages(para,visto)`, `system.item` como PK, `visitas.fecha` UNIQUE
- [x] Unificar las dos conexiones (`mysqli` + `PDO`) en `app/lib/Database.php`
- [x] Tipos coherentes: fuera `int(255)`, flags en `tinyint(1)`, ids `unsigned`,
      `cmds.id` en `bigint`, IPs en `varchar(45)` para admitir IPv6
- [x] `VARCHAR` con tamaño real: con utf8mb4 un `varchar(255)` ocupa 1020 bytes
      y no cabe en una clave; `user_email` a 190, nicks a 20, fechas a 19
- [x] Bug corregido: la tabla `visitas` no se escribía nunca, así que las
      estadísticas del panel salían siempre vacías
- [x] Bug corregido: el admin por defecto se sembraba con `user_group = 17`,
      que no existe (el máximo es 16, Webmaster)

**Invariantes respetados:** no se renombra ninguna tabla ni columna; los rangos
(`user_group` 1-16), el bitmask (`user_priv`) y las estrellas (`user_start`) quedan
idénticos. Sin claves foráneas a propósito: el chat borra usuarios y mensajes de forma
independiente y una FK convertiría un borrado normal en un error 1451.

**Verificación:** `tests/schema_test.php` (38 comprobaciones) fija las reglas y detecta
deriva entre el SQL y el código del gateway. `install/check.php` comprueba además el motor,
el charset y, si hay credenciales, la conexión real.

**No incluido (pasa a la Fase 3):** `declare(strict_types=1)` en todo, sustituir
`addslashes` por escape correcto y reescribir las 148 consultas del gateway como
preparadas. Aquí sólo se ha unificado la capa de conexión; el código heredado sigue
funcionando igual a propósito, para no mezclar dos cambios grandes en un paso.

---

## Fase 3 — Refactor y SQL preparado

**Objetivo:** desmontar el monolito sin cambiar el contrato del cliente.

`app/controllers/ChatGateway.php` → 1.500 líneas, 60 funciones, 148 consultas sin preparar.

> La Fase 1 ya movió este archivo a `app/controllers/` y la Fase 2 unificó la conexión.
> Queda el troceado por módulos y las consultas preparadas.

```
xc_app/
├── Auth/          AuthController · PasswordService · SessionService
├── Chat/          ChatController · MessageRepository · PresenceService
├── Friends/       FriendController · FriendRepository
├── Files/         UploadController · UploadValidator · ImageProcessor
├── Moderation/    ModerationController · BanRepository
├── Admin/         AdminController
└── Support/       Db (PDO) · Validator · Response
```

- [x] Troceado por módulos (`app/modules/`, 8 traits, 57 métodos)
- [x] Tokens **CSRF** en las acciones que cambian estado
- [x] Escape por conexión (`Database::escape`) en lugar de `addslashes`
- [x] Consultas preparadas en login, signup y recuperación de contraseña
- [ ] PDO con **consultas preparadas** en el 100 % de las consultas
- [ ] Fuera `extract($_POST)` (hoy convierte cualquier campo en variable local)
- [ ] Validación centralizada de entrada
- [ ] Contraseñas: quitar el soporte MD5 cuando no queden cuentas legacy
- [x] Tests de integración de los flujos críticos (`tests/gateway_test.php`)

### Lo que se hizo (v5.0.3)

**Módulos.** `ChatGateway.php` pasó de 1646 a 465 líneas. Los 57 métodos viven en
ocho traits por área (Núcleo, Autenticación, Recuperación, Mensajes, Amigos,
Perfil, Moderación, Multimedia) y la clase `chat` sólo los compone. El cuerpo de
cada método es el mismo: se movió tal cual, para que el cambio sea revisable.

**CSRF.** Token por sesión en `window.XC.csrf`, enviado como campo aparte del
POST. Sólo se exige a las acciones que modifican estado: pedirlo en las de
lectura no aporta seguridad y rompería el long-polling. `login` y `signup` sí lo
piden, porque un formulario externo puede iniciar sesión en una cuenta ajena.

**SQL.** El escape global ya no usa `addslashes` (no conoce el charset) sino
`Database::escape`, que llama a `real_escape_string` de la conexión utf8mb4. Las
consultas de login, signup y recuperación —las que reciben datos del formulario
público— usan sentencias preparadas con marcadores.

**Por qué no están las 148 en preparadas todavía:** cada consulta hay que
reescribirla y verificarla con su flujo real; hacerlo a ciegas en un chat en
producción es cómo se rompen las cosas en silencio. Las que quedan pasan por el
escape de la conexión, así que la inyección está cerrada; la migración a
marcadores es mecánica y va por módulo, con el test que ya comprueba que el dato
del formulario no aparece en el texto de la consulta.

**Clave:** el formato de respuesta (`exe`, `act`, `svr`) se mantiene intacto, así que el
frontend sigue funcionando durante todo el refactor.

---

## Fase 4 — Long-polling optimizado

**Decisión:** mantener polling, pero dejar de malgastar peticiones.

Hoy: ping cada 5 s **por usuario**. 1.000 usuarios conectados = 200 req/s que casi siempre
devuelven "no hay nada".

- [x] El servidor mantiene la petición abierta hasta 20 s si no hay novedades
- [x] El cliente pide la espera **sólo** cuando no tiene nada que enviar
- [x] La sesión se suelta mientras se espera (`session_write_close`)
- [x] El envío por reloj no duplica peticiones con una en vuelo
- [x] Salida de emergencia: `XC_LONGPOLL_MS = 0` vuelve al comportamiento anterior
- [x] Índice en `cmds(id)` para que el barrido sea O(log n) — hecho en la Fase 2
- [ ] Pausa automática al cambiar de pestaña (`visibilitychange`)
- [ ] Reconexión con backoff exponencial y aviso de "sin conexión"
- [ ] Limpieza de `cmds` por evento, no por contador de sesión

### Lo que se hizo (v5.0.4)

**El problema real no era la frecuencia, era preguntar sin motivo.** Cada
cliente mandaba una petición cada 5 s aunque no hubiera nada: con 1.000
conectados son ~200 req/s que sólo reciben "no hay nada".

**Servidor.** Si la petición no trae ninguna acción que ejecutar y llega con
`lp=1`, el gateway sondea la tabla `cmds` y espera: si no hay comandos para ese
usuario, `usleep` y vuelve a mirar, hasta 20 s (`XC_LONGPOLL_MS`) o hasta que
aparezca algo. A propósito **no** se usa `sleep()` dentro de la petición: eso
ataría un proceso de PHP-FPM por usuario conectado y sería peor que el problema
original. La sesión se suelta mientras se espera, o la misma pestaña se
bloquearía a sí misma en la siguiente petición.

**Por qué no se espera siempre.** Si la petición trae algo que ejecutar (enviar
un mensaje, login, cargar el chat), se responde de inmediato como siempre. De
otro modo, cada mensaje tardaría hasta 20 s en salir.

**Cliente.** `cmd.send()` añade `lp=1` cuando `data` va vacío, y el latido de 5 s
ya no envía si hay una petición en vuelo (el callback del long-poll es quien
vuelve a preguntar). Se conserva un tope: si la petición en vuelo no vuelve en
~45 s, se da por perdida y se reintenta, para que una red caída no deje el chat
congelado esperando para siempre.

**Salida de emergencia.** `XC_LONGPOLL_MS = 0` en `app/config/config.php`
desactiva el long-polling y deja el comportamiento anterior. Hace falta porque
un hosting compartido puede cortar las peticiones largas (timeout de proxy bajo,
`request_terminate_timeout` en PHP-FPM) y entonces el chat parecería roto.

Resultado esperado: **~75 % menos peticiones** en reposo (de una cada 5 s a una
cada 20 s), con la misma inmediatez al llegar un mensaje — de hecho mejor,
porque en cuanto hay novedad la respuesta sale sin esperar al siguiente tick.

---

## Fase 5 — Rediseño de UI

**Objetivo:** interfaz moderna, mobile-first y accesible, con la misma funcionalidad.

Estado actual: `home.tpl` (67 KB), 28 `<script>` inline, 141 `id`, 3 copias de Bootstrap y 2 de jQuery.

### Sistema de diseño
- [x] Tokens: color, tipografía, espaciado, radios, sombras (variables CSS)
- [x] **Modo claro / oscuro / automático** persistido
- [x] Componentes: botón, input, modal, dropdown, avatar, badge, tabla, panel
- [x] Estados vacíos con texto e icono (`.x-empty`)
- [ ] *Skeletons* en lugar de spinners en las cargas
- [ ] Tooltip propio

### Estructura
- [ ] Layout responsive: sidebar de salas/amigos + panel de chat + lista de usuarios
- [ ] Móvil: navegación por pestañas con gestos
- [ ] `home.php` → plantillas + componentes
- [ ] Sustituir jQuery por JS moderno (módulos ES)
- [x] Accesibilidad: foco visible, contraste AAA, `prefers-reduced-motion`, región viva para avisos
- [ ] Limpieza de assets duplicados (~15 MB recuperables)

### Lo que se hizo (v5.0.5)

**Una capa, no un rediseño desde cero.** `assets/css/v5/theme.css` se carga
**después** de `v4/main.css` y sólo redefine color, tipografía, radios, sombras
y espaciado. `main.css` tiene 2.898 líneas y `home.php` 1.381 con clases de
Bootstrap 3 mezcladas con reglas propias: reescribir eso de golpe rompe la sala
de mensajes, las listas, los modales y los formularios el mismo día. Con una
capa, el cambio visual es completo y se puede revertir quitando un `<link>`.

**Modo oscuro de verdad.** Todos los valores viven en variables CSS, así que el
tema oscuro es un cambio de valores y no una segunda copia de las reglas. Se
activa por preferencia del sistema (`prefers-color-scheme`) o a mano con un
botón en la barra; la elección se guarda en `localStorage` y se aplica **antes
de pintar**, para que quien tenga el modo oscuro no vea un destello blanco en
cada carga.

**Accesibilidad.** La v4 quitaba el foco del teclado en varios controles, lo que
deja el chat inutilizable sin ratón. Ahora hay `:focus-visible` en todo, se
respeta `prefers-reduced-motion` y el contraste del texto principal es 15:1
(AAA). Además, `assets/js/a11y.js` copia cada aviso de alertify a una región
`aria-live="polite"`: alertify no pone ni `role` ni `aria-live`, así que hasta
ahora un lector de pantalla no anunciaba **nada** de lo que pasaba en el chat.

**Muestra visual.** `preview-tema.html` en la raíz del repositorio monta la sala
de mensajes, la lista de usuarios, el formulario, el ranking y los avisos con el
tema nuevo. Sirve para comparar y para revisar cambios de CSS sin arrancar el
chat (`php -S localhost:8000` y abrir `/preview-tema.html`).

**Tests.** `tests/theme_test.php` (41 comprobaciones) fija lo que importa: que
el tema siga siendo una capa (no toca la rejilla de Bootstrap ni recoloca la
zona de mensajes), que el modo oscuro sólo redefina variables, que el contraste
cumpla, que `theme.css` se cargue después de `main.css` y que la región viva no
use `display:none` (con `display:none` los lectores no la leen).

### Detalles que se notan
- [ ] Entrada de mensajes con autocompletado de `@usuario` y emojis
- [ ] Indicador de "escribiendo…" (ya existe en el protocolo)
- [ ] Reacciones y respuestas citadas
- [ ] Búsqueda con resultados instantáneos
- [ ] Notificaciones nativas del navegador

**Compatibilidad:** la UI nueva habla el mismo protocolo que la vieja, así que se puede
activar por usuario (`?ui=nueva`) y comparar antes de cambiar a todos.

---

## Fase 6 — Panel de administración (nuevo)

No existe en el repositorio: las 28 rutas del `.htaccess` que apuntan a
`xc_PnHjZR_admin/` dan 404. Se construye desde cero al final, cuando la
estructura, los módulos y el sistema de diseño ya estén asentados.

- [x] Escritorio con métricas (usuarios, en línea, mensajes, staff, baneados)
- [x] Gestión de usuarios: buscar, rango, privilegios, estrellas, silenciar
- [x] Configuración: variables de `system` con lista blanca
- [ ] Moderación: palabras prohibidas, IPs baneadas, logs de acciones
- [ ] Contenido: banners, plantillas de correo, tema público
- [ ] Configuración: SMTP, registro con verificación, límites
- [ ] Auditoría de todas las acciones administrativas
- [ ] Roles: hoy son los bits de `user_priv`, sin nombre ni descripción

### Lo que se hizo (v5.0.6)

**El problema de partida.** `/panel` existía en el router pero apuntaba a un
directorio `xc_<token>_admin/` que **no está en el repositorio**: la respuesta
era un 503. El panel se construye ahora dentro de la app
(`app/controllers/Admin.php`), sin depender de un directorio opaco.

**Permisos comprobados en el servidor.** No basta con ocultar botones:

- sin sesión de chat → al login;
- con sesión y sin el bit 255 → **403** de verdad (y queda en el log, para que
  se vea que alguien lo intentó);
- con 255 → panel.

Los valores respetan lo que ya entiende el chat: rangos **1-16** (11+ es staff),
`user_priv` como **bitmask** (1 ver IP · 2 kick · 4 ban · 8 ver mensajes ·
16 silenciar · 128 inmune · 255 admin) y estrellas en `user_start`. No se
inventa un sistema de permisos paralelo.

**Escrituras.** Todas las acciones son **POST con token CSRF** y van por
**sentencias preparadas**; después se redirige (POST/Redirect/GET, para que
recargar no repita el cambio). Las métricas usan `COUNT(*)` en lugar de traer
las filas y contarlas.

**Lista blanca en `system`.** Esa tabla guarda ajustes que el chat lee en cada
arranque; un campo libre ahí sería una puerta para reescribir claves internas.
Sólo se aceptan `site_name`, `bot`, `info`, `mudo`, `registro` y `online`.

**Un fallo encontrado al probarlo:** el bloque de entorno leía
`$db->get_charset()->charset` sin comprobar nada, y con la conexión no viva
`get_charset()` devuelve `null`: encadenar `->charset` sobre `null` es un
`Error` fatal en PHP 8, que dejaba la sección Sistema en blanco. Ahora
`admin_charset()` lo comprueba todo y devuelve "no disponible" si no se puede
saber.

**Tests.** `tests/admin_test.php` ejecuta el controlador de verdad con mysqli
simulado: priv 0 y 2 no entran, 255 sí; cada acción escribe con marcador `?`
cuando lleva CSRF y **no escribe** cuando no lo lleva; un rango de 99 se recorta
en vez de rechazarse; una clave de `system` fuera de la lista no se escribe.

**Muestra visual.** `preview-panel.html` en la raíz del repositorio, para ver el
panel sin tener que arrancar la base de datos.

---

## Fase 7 — Proyecto

- [ ] `README.md` real: qué es, requisitos, instalación, estructura
- [ ] `LICENSE`
- [ ] `composer.json` con autoload PSR-4 y dependencias
- [ ] `docker-compose.yml`: PHP 8.4 + MySQL 8 + phpMyAdmin
- [ ] GitHub Actions: `php -l`, PHPStan, tests
- [ ] Migraciones SQL versionadas
- [ ] Copias de seguridad documentadas

---

## Reglas del proyecto

1. **Sin Composer.** Autoload propio y dependencias dentro del repo.
2. **Pocas carpetas.** 6 carpetas planas, máximo dos niveles de anidado.
3. **El sistema del chat no cambia de comportamiento.** Rangos, privilegios,
   estrellas, salas, amigos, moderación: se mueven de sitio, no se reescriben.
   Si algo deja de comportarse igual, es un bug.
4. **En desarrollo local, sin producción.** Sin usuarios ni datos que preservar.

## Decisiones pendientes

1. **DocumentRoot**: ¿lo dejas apuntando a la raíz del proyecto (funciona en
   XAMPP sin tocar nada) o configuras un virtual host? Con el `index.php` único
   en la raíz, la opción sencilla ya funciona.
2. **Nombres de las tablas**: se quedan como están (`user_group`, `user_priv`,
   `cmds`…). Renombrarlas rompería el sistema de rangos sin ganar nada.
