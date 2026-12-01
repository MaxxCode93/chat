#!/usr/bin/env python3
"""Instalación + chat por HTTP contra MySQL real, en una copia temporal.

Opcional: define XC_INSTALL_TEST_HOST, XC_INSTALL_TEST_USER y
XC_INSTALL_TEST_PASS para una cuenta de PRUEBAS con CREATE/DROP DATABASE.
El test sólo elimina la base aleatoria que él mismo crea. Requiere Python 3,
PHP CLI con mysqli, y no necesita dependencias de Python ni Composer.
Si PHP no está en el PATH, indica su ruta en XC_PHP_BIN.
"""

import copy
import hashlib
import http.cookiejar
import json
import os
import re
import secrets
import shutil
import socket
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
HOST = os.environ.get('XC_INSTALL_TEST_HOST', '')
if not HOST:
    print('OMIT prueba HTTP real: define XC_INSTALL_TEST_HOST/USER/PASS.')
    sys.exit(0)

PHP = os.environ.get('XC_PHP_BIN', 'php')
DB_NAME = 'xc_e2e_test_' + secrets.token_hex(8)
ENV = os.environ.copy()
ENV['XC_E2E_DB'] = DB_NAME
ENV.setdefault('XC_INSTALL_TEST_USER', 'root')
ENV.setdefault('XC_INSTALL_TEST_PASS', '')
# La copia temporal define sus propias credenciales, no las del sitio.
for name in ('XC_DB_HOST', 'XC_DB_USER', 'XC_DB_PASS', 'XC_DB_NAME'):
    ENV.pop(name, None)

MYSQL_HELPER = r'''
mysqli_report(MYSQLI_REPORT_OFF);
$db = @mysqli_connect(getenv('XC_INSTALL_TEST_HOST'), getenv('XC_INSTALL_TEST_USER'), getenv('XC_INSTALL_TEST_PASS'));
if (!$db) { fwrite(STDERR, "No se pudo conectar a MySQL de pruebas: " . mysqli_connect_error()); exit(1); }
$name = getenv('XC_E2E_DB');
if (!preg_match('/^xc_e2e_test_[0-9a-f]{16}$/', $name)) exit(2);
$action = $argv[1] ?? '';
if ($action === 'create') {
    if (!$db->query("CREATE DATABASE `$name` CHARACTER SET latin1")) { fwrite(STDERR, $db->error); exit(1); }
} elseif ($action === 'drop') {
    if (!$db->query("DROP DATABASE `$name`")) { fwrite(STDERR, $db->error); exit(1); }
} elseif ($action === 'legacy' || $action === 'verify' || $action === 'ban') {
    if (!$db->select_db($name)) exit(3);
    $raw = getenv('XC_E2E_LEGACY_PASS');
    if ($action === 'ban') {
        if (!$db->query("INSERT INTO ip_ban (ip,user,oper,motivo,fecha) VALUES ('7f000001','tercero','admin','test',NOW())")) exit(7);
    } elseif ($action === 'legacy') {
        $escaped = $db->real_escape_string($raw);
        $hash = password_hash($escaped, PASSWORD_BCRYPT, ['cost' => 4]);
        $s = $db->prepare("UPDATE users SET user_passw=? WHERE user_nick='prueba123'");
        $s->bind_param('s', $hash);
        if (!$s->execute() || $s->affected_rows !== 1) exit(4);
    } else {
        $q = $db->query("SELECT user_passw FROM users WHERE user_nick='prueba123'");
        $r = $q ? $q->fetch_assoc() : null;
        if (!$r || !password_verify($raw, $r['user_passw'])) exit(5);
    }
} else { exit(6); }
$db->close();
'''


def mysql(action, env=ENV):
    result = subprocess.run([PHP, '-r', MYSQL_HELPER, '--', action], env=env,
                            text=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=40)
    if result.returncode:
        raise RuntimeError('MySQL test ' + action + ': ' + result.stderr.strip())


def check(condition, label, detail=''):
    if not condition:
        raise AssertionError(label + (': ' + detail[:250] if detail else ''))
    print('  OK   ' + label, flush=True)


def php_literal(value):
    return "'" + value.replace('\\', '\\\\').replace("'", "\\'") + "'"


def browser():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))


def session_cookie(opener):
    jar = next(handler.cookiejar for handler in opener.handlers
               if isinstance(handler, urllib.request.HTTPCookieProcessor))
    return next(cookie for cookie in jar if cookie.name == 'PHPSESSID')


def request(opener, url, params=None):
    data = None if params is None else urllib.parse.urlencode(params).encode()
    req = urllib.request.Request(url, data=data, headers={'User-Agent': 'Mozilla/5.0 Chrome/100.0'})
    try:
        with opener.open(req, timeout=15) as response:
            return response.status, response.read().decode('utf-8'), response.headers
    except urllib.error.HTTPError as error:
        return error.code, error.read().decode('utf-8'), error.headers


def token_from_home(opener, base):
    status, html, _ = request(opener, base)
    match = re.search(r'window\.XC\.csrf\s*=\s*"([a-f0-9]{64})"', html)
    check(status == 200 and bool(match), 'portada inicia sesión y expone CSRF')
    check(bool(re.search(r'/assets/js/ajax\.js\?v=[0-9]+', html)), 'portada carga protocolo AJAX actualizado')
    return match.group(1)


def gateway(opener, base, token, commands, codec=True, svr=0, extra_post=None):
    # Igual que encodeURIComponent en el cliente (no codifica ! ' ( ) * ~).
    safe = "~()*!.'-"
    payload = '\r\n'.join('&'.join(
        urllib.parse.quote(str(k), safe=safe) + '=' + urllib.parse.quote(str(v), safe=safe)
        for k, v in command.items()) for command in commands)
    post = {'sess': 'test', 'svr': svr, 'data': payload, 'mx': len(commands), 'csrf': token, 'lp': 0}
    if codec:
        post['codec'] = 2
    if extra_post:
        post.update(extra_post)
    status, body, _ = request(opener, base + 'gateway', post)
    try:
        decoded = json.loads(body)
        # PHP codifica el array de respuesta vacío como [], no como {}.
        return status, decoded if isinstance(decoded, dict) else {}, body
    except json.JSONDecodeError:
        return status, {}, body


def exe(result):
    return result.get('exe', []) if isinstance(result, dict) else []


def js_escape(value):
    """Equivalente a escape() del navegador, también para pares UTF-16."""
    utf16 = value.encode('utf-16-be', errors='surrogatepass')
    output = []
    for i in range(0, len(utf16), 2):
        code = int.from_bytes(utf16[i:i + 2], 'big')
        c = chr(code)
        if code < 128 and (c.isalnum() or c in '@*_+-./'):
            output.append(c)
        elif code < 256:
            output.append('%%%02X' % code)
        else:
            output.append('%%u%04X' % code)
    return ''.join(output)


def start_server(webroot, log):
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        port = sock.getsockname()[1]
    proc = subprocess.Popen([PHP, '-d', 'output_buffering=0', '-S', f'127.0.0.1:{port}',
                             '-t', str(webroot), str(webroot / 'router.php')],
                            stdout=log, stderr=subprocess.STDOUT, env=ENV)
    deadline = time.monotonic() + 30
    base = f'http://127.0.0.1:{port}/chat_new/'
    while time.monotonic() < deadline:
        if proc.poll() is not None:
            raise RuntimeError('El servidor PHP terminó al arrancar')
        try:
            # Un GET real es más fiable que sólo conectar al puerto, que en
            # algunos runtimes se abre antes de que el servidor esté listo.
            with urllib.request.urlopen(base + 'install/', timeout=2):
                return proc, base
        except urllib.error.HTTPError:
            return proc, base  # Un 403 del marcador también indica que responde.
        except (OSError, urllib.error.URLError):
            time.sleep(0.1)
    proc.terminate()
    raise RuntimeError('El servidor PHP no abrió su puerto')


def stop_server(proc):
    if proc is None:
        return
    proc.terminate()
    try:
        proc.wait(timeout=8)
    except subprocess.TimeoutExpired:
        proc.kill()
        proc.wait(timeout=8)


def main():
    print('CyberOne — instalación y chat HTTP con MySQL real', flush=True)
    created = False
    proc = None
    log_path = None
    try:
        mysql('create')
        created = True
        with tempfile.TemporaryDirectory(prefix='cyberone-e2e-') as temp:
            webroot = Path(temp)
            site = webroot / 'chat_new'
            site.mkdir()
            for directory in ('app', 'install', 'assets'):
                shutil.copytree(ROOT / directory, site / directory,
                                ignore=shutil.ignore_patterns('config.local.php', '__pycache__'))
            # Nunca copiar sesiones, logs ni archivos subidos de una instalación
            # real: la copia de prueba sólo necesita directorios y marcadores.
            for directory in ('logs', 'sessions', 'cache', 'temp', 'public/files'):
                (site / 'storage' / directory).mkdir(parents=True, exist_ok=True)
            (site / 'storage/INSTALL_YES').touch()
            (site / 'storage/ONLINE_YES').touch()
            for name in ('index.php', '.htaccess', 'diagnostico.php'):
                shutil.copy2(ROOT / name, site / name)
            config = site / 'app/config/config.local.php'
            config.write_text('<?php\n' + '\n'.join([
                '$server = ' + php_literal(HOST) + ';',
                '$username = ' + php_literal(ENV['XC_INSTALL_TEST_USER']) + ';',
                '$password = ' + php_literal(ENV['XC_INSTALL_TEST_PASS']) + ';',
                '$database = ' + php_literal(DB_NAME) + ';',
            ]) + '\n', encoding='utf-8')
            original_config = hashlib.sha256(config.read_bytes()).hexdigest()
            (webroot / 'router.php').write_text(r'''<?php
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (is_file(__DIR__ . $uri) || is_dir(__DIR__ . $uri)) return false;
if (str_starts_with($uri, '/chat_new/')) {
    $_SERVER['SCRIPT_NAME'] = '/chat_new/index.php';
    require __DIR__ . '/chat_new/index.php';
    return true;
}
return false;
''', encoding='utf-8')
            log_path = webroot / 'server.log'
            with log_path.open('w+') as log:
                proc, base = start_server(webroot, log)
                op = browser()
                status, html, _ = request(op, base + 'install/')
                check(status == 403 and 'instalador está bloqueado' in html, '/install/ no esquiva el marcador')
                status, html, _ = request(op, base + 'instalar')
                check(status == 403 and 'INSTALL_YES' in html, '/instalar informa del bloqueo')
                # Reiniciar el servidor después de quitar el archivo: también
                # funciona con runtimes que cachean la vista del filesystem.
                stop_server(proc)
                proc = None
                (site / 'storage/INSTALL_YES').unlink()
                proc, base = start_server(webroot, log)
                op = browser()

                status, html, _ = request(op, base + 'diagnostico.php')
                check(status == 200 and 'faltan tablas del chat' in html, 'diagnóstico reconoce la base vacía')
                status, html, _ = request(op, base + 'instalar')
                match = re.search(r'name="csrf" value="([a-f0-9]{64})"', html)
                check(status == 200 and DB_NAME in html and bool(match), 'formulario usa config.local.php y tiene CSRF')
                csrf = match.group(1)
                password = "Secreto'&+%=\\2026"
                status, html, _ = request(op, base + 'instalar', {'admin_email': 'admin@example.com', 'admin_password': password})
                check(status == 403 and not (site / 'storage/INSTALL_YES').exists(), 'instalación sin CSRF no escribe marcador')
                status, html, _ = request(op, base + 'instalar', {'csrf': csrf, 'admin_email': 'incorrecto', 'admin_password': password})
                check(status == 200 and 'correo válido' in html, 'errores de validación visibles, sin HTTP 500')
                status, html, _ = request(op, base + 'instalar', {'csrf': csrf, 'admin_email': 'admin@example.com', 'admin_password': password})
                check(status == 200 and 'Instalación completada' in html and password not in html,
                      'instalación completa sin mostrar contraseña', html)
                check((site / 'storage/INSTALL_YES').is_file(), 'la instalación crea el marcador')
                check(hashlib.sha256(config.read_bytes()).hexdigest() == original_config, 'no modifica config.local.php')
                status, _, _ = request(op, base + 'instalar')
                check(status == 403, 'el instalador queda bloqueado')
                status, html, _ = request(op, base + 'diagnostico.php')
                check(status == 200 and 'existen las tablas principales' in html, 'diagnóstico reconoce las tablas instaladas')

                token = token_from_home(op, base)
                for codec in (True, False):
                    status, result, body = gateway(op, base, token, [{'act': 'start'}, {'act': 'bwords'}], codec)
                    check(status == 200 and 'start_complete' in exe(result) and bool(result.get('act', {}).get('bwords')),
                          'gateway procesa varias acciones CRLF (' + ('cliente nuevo' if codec else 'cliente anterior') + ')', body)
                # El cliente anterior aplicaba encodeURI a toda la cadena y
                # enviaba los separadores como %0D%0A, sin el campo codec.
                status, result, body = gateway(op, base, token, [], codec=False,
                                               extra_post={'data': 'act=start%0D%0Aact=bwords'})
                check(status == 200 and 'start_complete' in exe(result) and bool(result.get('act', {}).get('bwords')),
                      'gateway acepta separadores codificados del cliente anterior', body)
                status, result, body = gateway(op, base, token, [{'act': 'login', 'user_nick': 'admin', 'user_passw': password}])
                check(status == 200 and any(x.startswith('signin|') for x in exe(result)), 'admin entra con contraseña especial', body)
                status, html, _ = request(op, base + 'panel/sistema')
                match = re.search(r'name="csrf" value="([a-f0-9]{64})"', html)
                check(status == 200 and 'Panel de administración' in html and bool(match), 'panel usa la sesión real de admin')
                status, _, _ = request(op, base + 'panel/sistema', {'accion': 'sistema', 'item': 'site_name', 'valor': 'Sin permiso'})
                status2, html2, _ = request(op, base + 'panel/sistema')
                check(status == 200 and status2 == 200 and 'value="Sin permiso"' not in html2, 'panel rechaza POST sin CSRF')
                status, html, _ = request(op, base + 'panel/sistema', {'csrf': match.group(1), 'accion': 'sistema', 'item': 'site_name', 'valor': 'Prueba HTTP'})
                status2, html2, _ = request(op, base + 'panel/sistema')
                check(status == 200 and 'Cambio guardado' in html and status2 == 200 and 'value="Prueba HTTP"' in html2,
                      'POST al panel con CSRF persiste el cambio')
                status, result, body = gateway(op, base, token, [{'act': 'start'}])
                stats = result.get('act', {}).get('stats', {})
                check(status == 200 and stats.get('site_name') == 'Prueba HTTP'
                      and stats.get('landing_rating', [{}])[0].get('nick') == 'admin'
                      and isinstance(stats.get('landing_rating', [{}])[0].get('count'), int),
                      'la portada recibe la marca y el ranking reales en JSON', body)

                # Cerrar la sesión rota su id, elimina la identidad y conserva
                # el CSRF de la pestaña para permitir entrar sin recargar.
                old_cookie = copy.copy(session_cookie(op))
                old_browser = browser()
                old_jar = next(h.cookiejar for h in old_browser.handlers
                               if isinstance(h, urllib.request.HTTPCookieProcessor))
                old_jar.set_cookie(old_cookie)
                status, result, body = gateway(op, base, token, [
                    {'act': 'bye', 'motivo': 2},
                    {'act': 'message', 'from': 0, 'msg': 'no debe enviarse',
                     'ap': 'afterlogout', 'format': '000#000000'},
                ])
                check(status == 200 and any(x.startswith('bye|') for x in exe(result))
                      and 'apr|afterlogout' not in exe(result),
                      'una acción privada posterior a bye se rechaza en la misma petición', body)
                check(session_cookie(op).value != old_cookie.value, 'al salir se rota el id de sesión')
                status, old_panel, _ = request(old_browser, base + 'panel')
                check(status == 200 and 'id="xc-landing"' in old_panel and 'class="adm-wrap"' not in old_panel,
                      'la cookie autenticada anterior deja de servir tras salir')
                status, new_panel, _ = request(op, base + 'panel')
                check(status == 200 and 'id="xc-landing"' in new_panel and 'class="adm-wrap"' not in new_panel,
                      'la nueva sesión no conserva acceso al panel')
                status, result, body = gateway(op, base, token, [{'act': 'login', 'user_nick': 'admin', 'user_passw': password}])
                check(status == 200 and any(x.startswith('signin|') for x in exe(result)),
                      'se puede volver a entrar con el CSRF de la pestaña', body)
                status, panel_again, _ = request(op, base + 'panel')
                check(status == 200 and 'class="adm-wrap"' in panel_again, 'el panel vuelve a exigir una sesión autenticada')
                status, result, body = gateway(op, base, token, [
                    {'act': 'bye', 'motivo': 2}, {'act': 'login', 'user_nick': 'admin', 'user_passw': password},
                ])
                check(status == 200 and any(x.startswith('bye|') for x in exe(result))
                      and any(x.startswith('signin|') for x in exe(result)),
                      'bye y un login inmediato pueden compartir la misma cola', body)

                new_password = "Otra'&+%=\\789"
                status, result, body = gateway(op, base, token, [{'act': 'chgpassw', 'changePass1': password, 'changePass2': new_password}])
                check(status == 200 and 'chgpassw' in exe(result), 'cambio de contraseña especial', body)
                fresh = browser()
                fresh_token = token_from_home(fresh, base)
                status, result, body = gateway(fresh, base, fresh_token, [{'act': 'login', 'user_nick': 'admin', 'user_passw': new_password}])
                check(status == 200 and any(x.startswith('signin|') for x in exe(result)), 'login con nueva contraseña', body)

                guest = browser()
                guest_token = token_from_home(guest, base)
                user_password = "Amigo'&+%=\\abc"
                registration = {'act': 'signup', 'user_nick': 'prueba123', 'user_email': 'prueba@example.com',
                                'user_passw': user_password, 'user_passw_reper': user_password, 'user_sexo': 'm', 'user_age': '23'}
                status, result, body = gateway(guest, base, guest_token, [registration])
                check(status == 200 and 'signup|0' in exe(result), 'registro con MySQL estricto', body)
                status, result, body = gateway(guest, base, guest_token, [{'act': 'login', 'user_nick': 'prueba123', 'user_passw': user_password}])
                check(status == 200 and any(x.startswith('signin|') for x in exe(result)), 'usuario registrado inicia sesión', body)
                status, guest_panel, _ = request(guest, base + 'panel')
                check(status == 403 and 'no tiene permisos' in guest_panel, 'usuario sin privilegios recibe 403 en el panel')
                guest_svr = result.get('svr', 0)
                check(isinstance(guest_svr, int) and guest_svr > 0, 'login del receptor indica su posición en el chat')

                # main.js usa escape(msg) antes del codec del gateway. Se
                # reproduce para comprobar el envío y la recepción reales.
                plain_message = "Hola &+%=\r\nsegundo renglón"
                js_escaped = js_escape(plain_message)
                status, result, body = gateway(op, base, token, [{'act': 'message', 'from': 0, 'msg': js_escaped,
                                                                'ap': 'test123', 'format': '000#000000'}])
                check(status == 200 and 'apr|test123' in exe(result) and not result.get('errors'),
                      'enviar mensaje público con símbolos y CRLF', body)
                status, result, body = gateway(guest, base, guest_token, [], svr=guest_svr)
                received = next((x for x in exe(result) if x.startswith('write_msg|1|0|msg|')), '')
                check(status == 200 and js_escaped in received and urllib.parse.unquote(js_escaped, encoding='latin1') == plain_message,
                      'otro usuario recibe el texto intacto', body)
                guest_svr = result.get('svr', guest_svr)

                status, result, body = gateway(op, base, token, [{'act': 'message', 'from': 0, 'msg': '/chiste',
                                                                'ap': 'test124', 'format': '000#000000'}])
                check(status == 200 and not result.get('errors'), 'comando /chiste se ejecuta', body)
                status, result, body = gateway(guest, base, guest_token, [], svr=guest_svr)
                check(status == 200 and any('|chiste|' in x for x in exe(result)), 'comando /chiste llega al chat', body)
                guest_svr = result.get('svr', guest_svr)
                status, result, body = gateway(op, base, token, [{'act': 'message', 'from': 0, 'msg': '/bot',
                                                                'ap': 'test125', 'format': '000#000000'}])
                check(status == 200 and any('|bot|' in x for x in exe(result)), 'comando /bot responde', body)
                status, result, body = gateway(op, base, token, [{'act': 'topic', 'text': 'Tema%20de%20prueba'}])
                check(status == 200 and 'savetopic|1' in exe(result), 'cambio de tema usa el registro compartido', body)

                command = js_escape("/sms prueba123 O'Brien + café 😀")
                status, result, body = gateway(op, base, token, [{'act': 'message', 'from': 0, 'msg': command,
                                                                'ap': 'test126', 'format': '000#000000'}])
                check(status == 200 and any('Mensaje enviado correctamente' in x for x in exe(result)),
                      '/sms acepta comillas y Unicode sin romper SQL', body)
                status, result, body = gateway(guest, base, guest_token, [{'act': 'viewsms'}])
                inbox = result.get('act', {}).get('mensaje', {}).get('user', [])
                check(status == 200 and any("O'Brien + café 😀" in row.get('message', '') for row in inbox),
                      'el buzón conserva comillas, +, acentos y emoji', body)
                injection = js_escape("/sms nadie'/**/OR/**/1=1# texto")
                status, result, body = gateway(guest, base, guest_token, [{'act': 'message', 'from': 0, 'msg': injection,
                                                                          'ap': 'test127', 'format': '000#000000'}])
                check(status == 200 and any('No existe el usuario' in x for x in exe(result)),
                      'los argumentos de comandos no se interpretan como SQL', body)
                kick_injection = js_escape("/kick nadie'/**/OR/**/1=1# motivo")
                status, result, body = gateway(op, base, token, [{'act': 'message', 'from': 0, 'msg': kick_injection,
                                                                'ap': 'test127b', 'format': '000#000000'}])
                check(status == 200 and any('incorrecto' in x for x in exe(result)),
                      '/kick rechaza un destinatario inexistente incluso con caracteres SQL', body)
                status, result, body = gateway(op, base, token, [{'act': 'message', 'from': 0,
                                                                'msg': js_escape('/banner inexistente'),
                                                                'ap': 'test127c', 'format': '000#000000'}])
                check(status == 200 and not result.get('errors'), '/banner inexistente no rompe el chat', body)

                status, result, body = gateway(op, base, token, [{'act': 'message', 'from': 0, 'msg': js_escape('/mudo 1'),
                                                                'ap': 'test128', 'format': '000#000000'}])
                check(status == 200 and not result.get('errors'), 'comando /mudo se ejecuta', body)
                status, result, body = gateway(guest, base, guest_token, [{'act': 'message', 'from': 0, 'msg': 'prueba',
                                                                          'ap': 'test129', 'format': '000#000000'}])
                check(status == 200 and any('muteada' in x for x in exe(result)), 'sala muda impide mensajes', body)
                status, result, body = gateway(op, base, token, [{'act': 'message', 'from': 0, 'msg': js_escape('/mudo 0'),
                                                                'ap': 'test130', 'format': '000#000000'}])
                check(status == 200 and not result.get('errors'), 'comando /mudo 0 reactiva la sala', body)
                announcement = "Anuncio O'Brien + café"
                status, result, body = gateway(op, base, token, [{'act': 'message', 'from': 0,
                                                                'msg': js_escape('/anuncio ' + announcement),
                                                                'ap': 'test131', 'format': '000#000000'}])
                check(status == 200 and not result.get('errors'), '/anuncio se guarda sin romper SQL', body)
                status, result, body = gateway(guest, base, guest_token, [], svr=guest_svr)
                check(status == 200 and any(announcement in x for x in exe(result)),
                      'el anuncio llega sin perder caracteres', body)

                legacy_env = ENV.copy()
                legacy_env['XC_E2E_LEGACY_PASS'] = "Legacy'\\password"
                mysql('legacy', legacy_env)
                legacy = browser()
                legacy_token = token_from_home(legacy, base)
                status, result, body = gateway(legacy, base, legacy_token, [
                    {'act': 'login', 'user_nick': 'prueba123', 'user_passw': legacy_env['XC_E2E_LEGACY_PASS']}])
                check(status == 200 and any(x.startswith('signin|') for x in exe(result)), 'contraseña antigua escapada conserva el acceso', body)
                mysql('verify', legacy_env)
                check(True, 'contraseña antigua se migra al valor original')

                # También hay cuentas antiguas con claves de menos de 6 bytes.
                legacy_env['XC_E2E_LEGACY_PASS'] = 'abc'
                mysql('legacy', legacy_env)
                short = browser()
                short_token = token_from_home(short, base)
                status, result, body = gateway(short, base, short_token, [
                    {'act': 'login', 'user_nick': 'prueba123', 'user_passw': 'abc'}], codec=False)
                check(status == 200 and any(x.startswith('signin|') for x in exe(result)),
                      'cliente anterior entra con clave corta antigua', body)
                status, result, body = gateway(short, base, short_token, [
                    {'act': 'chgpassw', 'changePass1': 'abc', 'changePass2': 'clave-nueva'}])
                check(status == 200 and 'chgpassw' in exe(result), 'clave corta antigua se puede cambiar', body)

                mysql('ban')
                banned = browser()
                banned_token = token_from_home(banned, base)
                status, result, body = gateway(banned, base, banned_token, [
                    {'act': 'login', 'user_nick': 'prueba123', 'user_passw': 'clave-nueva'}],
                    extra_post={'remote_ip[0]': '08080808'})
                check(status == 200 and 'log_error|2' in exe(result),
                      'un remote_ip enviado por el cliente no esquiva el baneo', body)
                php_log = site / 'storage/logs/php-error.log'
                log_text = php_log.read_text(encoding='utf-8', errors='replace') if php_log.exists() else ''
                problems = [line for line in log_text.splitlines()
                            if re.search(r'PHP (Warning|Fatal error|Notice|Deprecated|Parse error)', line)]
                check(not problems, 'flujo HTTP sin warnings ni errores fatales', '\n'.join(problems))
                stop_server(proc)
                proc = None
    finally:
        stop_server(proc)
        if created:
            mysql('drop')


if __name__ == '__main__':
    try:
        main()
        print('\nRESULTADO: TODO CORRECTO')
    except Exception as exc:
        print('\nFAIL ' + str(exc), file=sys.stderr)
        sys.exit(1)
