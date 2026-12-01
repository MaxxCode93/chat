#!/usr/bin/env python3
"""Activación y recuperación con MySQL y un SMTP local que no envía correos.

Necesita las mismas variables XC_INSTALL_TEST_HOST/USER/PASS y XC_PHP_BIN que
install_e2e_test.py. Crea y elimina una base y una instalación temporales.
"""
import email
import email.policy
import hashlib
import html
import os
import queue
import re
import secrets
import shutil
import socketserver
import subprocess
import sys
import tempfile
import threading
import time
import urllib.parse
import urllib.request
from pathlib import Path

import install_e2e_test as e2e


class SMTPHandler(socketserver.StreamRequestHandler):
    def send(self, line):
        self.wfile.write((line + '\r\n').encode('ascii'))
        self.wfile.flush()

    def handle(self):
        self.connection.settimeout(15)
        self.send('220 local-test ESMTP')
        recipients = []
        while True:
            raw = self.rfile.readline(65536)
            if not raw:
                return
            line = raw.decode('utf-8', 'replace').rstrip('\r\n')
            upper = line.upper()
            if upper.startswith('EHLO '):
                self.wfile.write(b'250-local-test\r\n250-AUTH LOGIN\r\n250 OK\r\n')
                self.wfile.flush()
            elif upper.startswith('HELO '):
                self.send('250 local-test')
            elif upper == 'AUTH LOGIN':
                self.send('334 VXNlcm5hbWU6')
                self.rfile.readline(4096)
                self.send('334 UGFzc3dvcmQ6')
                self.rfile.readline(4096)
                self.send('235 authentication accepted')
            elif upper.startswith('MAIL FROM:'):
                recipients = []
                self.send('550 rejected for test' if self.server.reject else '250 OK')
            elif upper.startswith('RCPT TO:'):
                recipients.append(line)
                self.send('250 OK')
            elif upper == 'DATA':
                self.send('354 end with dot')
                chunks = []
                while True:
                    chunk = self.rfile.readline(65536)
                    if not chunk or chunk in (b'.\r\n', b'.\n'):
                        break
                    chunks.append(chunk[1:] if chunk.startswith(b'..') else chunk)
                self.server.messages.put((recipients, b''.join(chunks)))
                self.send('250 stored locally')
            elif upper == 'QUIT':
                self.send('221 goodbye')
                return
            else:
                self.send('250 OK')


class FakeSMTP(socketserver.ThreadingTCPServer):
    allow_reuse_address = True
    daemon_threads = True

    def __init__(self):
        super().__init__(('127.0.0.1', 0), SMTPHandler)
        self.messages = queue.Queue()
        self.reject = False
        self.thread = threading.Thread(target=self.serve_forever, daemon=True)
        self.thread.start()

    def close(self):
        self.shutdown()
        self.server_close()
        self.thread.join(timeout=5)

    def link(self, route, recipient):
        recipients, raw = self.messages.get(timeout=15)
        e2e.check(any(recipient.lower() in value.lower() for value in recipients), 'correo dirigido a la cuenta de prueba')
        message = email.message_from_bytes(raw, policy=email.policy.default)
        bodies = []
        for part in message.walk():
            if part.get_content_type() == 'text/html':
                bodies.append(part.get_content())
        match = re.search(r'href=["\']([^"\']*/index\.php/' + route + r'/[0-9a-f]+)["\']', '\n'.join(bodies), re.I)
        e2e.check(bool(match), 'el correo contiene un enlace absoluto de ' + route)
        return html.unescape(match.group(1))


DB_HELPER = r'''
mysqli_report(MYSQLI_REPORT_OFF);
$db = mysqli_connect(getenv('XC_INSTALL_TEST_HOST'), getenv('XC_INSTALL_TEST_USER'), getenv('XC_INSTALL_TEST_PASS'), getenv('XC_E2E_DB'));
if (!$db || !preg_match('/^xc_e2e_test_[0-9a-f]{16}$/', getenv('XC_E2E_DB'))) exit(2);
$action = $argv[1];
if ($action === 'setup') {
    $port = (int) getenv('XC_TEST_SMTP_PORT');
    if ($port < 1 || $port > 65535) exit(3);
    $s = $db->prepare("UPDATE config SET reg_mail=1, smtp_host='127.0.0.1', smtp_user='test@example.invalid', smtp_pass='test', smtp_port=?, smtp_secure=''");
    $s->bind_param('i', $port); if (!$s->execute()) exit(4);
} elseif ($action === 'noverify') {
    if (!$db->query('UPDATE config SET reg_mail=0')) exit(5);
} elseif ($action === 'code' || $action === 'set_code' || $action === 'legacy_status') {
    $nick = getenv('XC_TEST_NICK');
    if ($action === 'code') {
        $s = $db->prepare('SELECT code FROM users WHERE user_nick=?');
        $s->bind_param('s', $nick); $s->execute(); $row=$s->get_result()->fetch_assoc();
        if (!$row) exit(6); echo $row['code'];
    } elseif ($action === 'set_code') {
        $code = getenv('XC_TEST_CODE');
        $s = $db->prepare('UPDATE users SET code=? WHERE user_nick=?');
        $s->bind_param('ss', $code, $nick); if (!$s->execute()) exit(7);
    } else {
        $s = $db->prepare('UPDATE users SET estatus=0 WHERE user_nick=?');
        $s->bind_param('s', $nick); if (!$s->execute()) exit(8);
    }
} else exit(9);
$db->close();
'''


def db(action, **values):
    env = e2e.ENV.copy()
    env.update({k: str(v) for k, v in values.items()})
    result = subprocess.run([e2e.PHP, '-r', DB_HELPER, '--', action], env=env,
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True, timeout=30)
    if result.returncode:
        raise RuntimeError('MySQL de prueba: ' + result.stderr)
    return result.stdout


def signup(op, base, token, nick, password):
    return e2e.gateway(op, base, token, [{'act': 'signup', 'user_nick': nick,
        'user_email': nick + '@example.invalid', 'user_passw': password,
        'user_passw_reper': password, 'user_sexo': 'm', 'user_age': 25}])


def csrf_from_form(page):
    found = re.search(r'name="csrf" value="([a-f0-9]{64})"', page)
    e2e.check(bool(found), 'el formulario lleva CSRF')
    return found.group(1)


def main():
    print('CyberOne — cuentas por HTTP con MySQL y SMTP simulado', flush=True)
    created = False
    proc = None
    smtp = None
    try:
        e2e.mysql('create')
        created = True
        smtp = FakeSMTP()
        with tempfile.TemporaryDirectory(prefix='cyberone-mail-e2e-') as temp:
            webroot = Path(temp)
            site = webroot / 'chat_new'
            site.mkdir()
            for directory in ('app', 'install', 'assets'):
                shutil.copytree(e2e.ROOT / directory, site / directory,
                                ignore=shutil.ignore_patterns('config.local.php', '__pycache__'))
            for directory in ('logs', 'sessions', 'cache', 'temp', 'public/files'):
                (site / 'storage' / directory).mkdir(parents=True, exist_ok=True)
            (site / 'storage/ONLINE_YES').touch()
            for name in ('index.php', '.htaccess'):
                shutil.copy2(e2e.ROOT / name, site / name)
            config = site / 'app/config/config.local.php'
            config.write_text('<?php\n' + '\n'.join([
                '$server = ' + e2e.php_literal(e2e.HOST) + ';',
                '$username = ' + e2e.php_literal(e2e.ENV['XC_INSTALL_TEST_USER']) + ';',
                '$password = ' + e2e.php_literal(e2e.ENV['XC_INSTALL_TEST_PASS']) + ';',
                '$database = ' + e2e.php_literal(e2e.DB_NAME) + ';',
            ]) + '\n', encoding='utf-8')
            (webroot / 'router.php').write_text('''<?php
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (is_file(__DIR__ . $uri) || is_dir(__DIR__ . $uri)) return false;
if (str_starts_with($uri, '/chat_new/')) {
    $_SERVER['SCRIPT_NAME'] = '/chat_new/index.php';
    require __DIR__ . '/chat_new/index.php'; return true;
}
return false;
''', encoding='utf-8')
            with (webroot / 'server.log').open('w+') as log:
                proc, base = e2e.start_server(webroot, log)
                op = e2e.browser()
                status, page, _ = e2e.request(op, base + 'instalar')
                csrf = csrf_from_form(page)
                status, page, _ = e2e.request(op, base + 'instalar', {
                    'csrf': csrf, 'admin_email': 'admin@example.invalid', 'admin_password': 'AdminPrueba2026'})
                e2e.check(status == 200 and 'Instalación completada' in page, 'instalación aislada')
                db('setup', XC_TEST_SMTP_PORT=smtp.server_address[1])
                guest = e2e.browser()
                guest_csrf = e2e.token_from_home(guest, base)
                oldpass = "Original'&+%=2026"
                nick = 'correo1'
                address = nick + '@example.invalid'
                status, result, body = signup(guest, base, guest_csrf, nick, oldpass)
                e2e.check(status == 200 and 'signup|4' in e2e.exe(result), 'registro solicita activación por correo', body)
                activation = smtp.link('activar', address)
                e2e.check(activation.startswith(base + 'index.php/activar/'), 'enlace usa origen y subcarpeta correctos')
                status, result, body = e2e.gateway(guest, base, guest_csrf, [{'act': 'login', 'user_nick': nick, 'user_passw': oldpass}])
                e2e.check('log_error|3' in e2e.exe(result), 'cuenta pendiente no inicia sesión')
                mail_browser = e2e.browser()
                status, page, _ = e2e.request(mail_browser, activation)
                e2e.check(status == 200 and 'Tu cuenta ha sido activada' in page, 'activación funciona con el enlace enviado', page)
                status, page, _ = e2e.request(mail_browser, activation)
                e2e.check('ya fue utilizado' in page, 'código de activación no se reutiliza')
                logged = e2e.browser()
                logged_csrf = e2e.token_from_home(logged, base)
                status, result, body = e2e.gateway(logged, base, logged_csrf, [{'act': 'login', 'user_nick': nick, 'user_passw': oldpass}])
                e2e.check(any(x.startswith('signin|') for x in e2e.exe(result)), 'cuenta activada inicia sesión', body)

                status, result, body = e2e.gateway(guest, base, guest_csrf, [{'act': 'rpass', 'email_us': address}])
                e2e.check('signup|2' in e2e.exe(result), 'solicitud de recuperación envía correo', body)
                recovery = smtp.link('recuperar', address)
                e2e.check(recovery.startswith(base + 'index.php/recuperar/'), 'enlace de recuperación usa origen correcto')
                raw_token = recovery.rsplit('/', 1)[1]
                saved = db('code', XC_TEST_NICK=nick)
                e2e.check(len(raw_token) == 58 and len(saved) == 64 and raw_token not in saved, 'sólo se guarda un hash del token')
                status, page, _ = e2e.request(mail_browser, recovery)
                form_csrf = csrf_from_form(page)
                e2e.check('Nueva contraseña' in page, 'GET muestra el formulario de recuperación')
                before = e2e.browser()
                before_csrf = e2e.token_from_home(before, base)
                status, result, body = e2e.gateway(before, base, before_csrf, [{'act': 'login', 'user_nick': nick, 'user_passw': oldpass}])
                e2e.check(any(x.startswith('signin|') for x in e2e.exe(result)), 'abrir el enlace no cambia la contraseña', body)
                smtp.reject = True
                status, result, body = e2e.gateway(guest, base, guest_csrf, [{'act': 'rpass', 'email_us': address}])
                smtp.reject = False
                e2e.check('rpass_error|2' in e2e.exe(result) and db('code', XC_TEST_NICK=nick) == saved,
                          'un fallo SMTP informa y conserva el enlace anterior', body)
                spoof = urllib.request.Request(base + 'gateway', data=urllib.parse.urlencode({
                    'sess': 'test', 'svr': 0, 'data': 'act=rpass&email_us=' + urllib.parse.quote(address),
                    'mx': 1, 'csrf': guest_csrf, 'codec': 2}).encode(), headers={'Host': 'evil.example'})
                with guest.open(spoof, timeout=15) as response:
                    spoof_body = response.read().decode('utf-8')
                e2e.check('rpass_error|2' in spoof_body and db('code', XC_TEST_NICK=nick) == saved,
                          'un Host no confiable no cambia el destino del correo')
                status, page, _ = e2e.request(mail_browser, recovery, {'password': 'NuevaClave2026', 'password_repeat': 'NuevaClave2026'})
                e2e.check(status == 403, 'POST sin CSRF no cambia la clave')
                status, page, _ = e2e.request(mail_browser, recovery, {'csrf': form_csrf, 'password': 'NuevaClave2026', 'password_repeat': 'distinta'})
                e2e.check(status == 400 and 'no coinciden' in page, 'confirmación valida las dos contraseñas')
                newpass = "Nueva'&+%=2026"
                status, page, _ = e2e.request(mail_browser, recovery, {'csrf': form_csrf, 'password': newpass, 'password_repeat': newpass})
                e2e.check(status == 200 and 'contraseña se ha actualizado' in page, 'confirmación cambia la clave', page)
                status, page, _ = e2e.request(mail_browser, recovery)
                e2e.check('ya fue utilizado' in page, 'token de recuperación es de un solo uso')
                status, page, _ = e2e.request(mail_browser, base + 'recuperar/1')
                e2e.check('no es válido' in page, 'el antiguo enlace predecible por ID no funciona')
                fresh = e2e.browser()
                fresh_csrf = e2e.token_from_home(fresh, base)
                status, result, body = e2e.gateway(fresh, base, fresh_csrf, [{'act': 'login', 'user_nick': nick, 'user_passw': newpass}])
                e2e.check(any(x.startswith('signin|') for x in e2e.exe(result)), 'acceso con la nueva contraseña', body)
                outdated = e2e.browser()
                outdated_csrf = e2e.token_from_home(outdated, base)
                status, result, body = e2e.gateway(outdated, base, outdated_csrf, [{'act': 'login', 'user_nick': nick, 'user_passw': oldpass}])
                e2e.check('log_error|1' in e2e.exe(result), 'la contraseña anterior deja de funcionar', body)
                status, result, body = e2e.gateway(logged, base, logged_csrf, [{'act': 'chgpassw', 'changePass1': oldpass, 'changePass2': 'Intrusa2026'}])
                e2e.check(any('no coincide' in x for x in e2e.exe(result)), 'una sesión antigua no puede restaurar la clave anterior', body)

                status, result, body = e2e.gateway(guest, base, guest_csrf, [{'act': 'rpass', 'email_us': address}])
                recovery2 = smtp.link('recuperar', address)
                expired = format(int(time.time()) - 1, '010x') + secrets.token_hex(24)
                expired_record = 'r' + expired[:10] + hashlib.sha256(expired.encode()).hexdigest()[:53]
                db('set_code', XC_TEST_NICK=nick, XC_TEST_CODE=expired_record)
                status, page, _ = e2e.request(mail_browser, recovery2.rsplit('/', 1)[0] + '/' + expired)
                e2e.check('ha caducado' in page, 'token caducado se rechaza')

                nick2 = 'correo2'
                status, result, body = signup(guest, base, guest_csrf, nick2, oldpass)
                e2e.check('signup|4' in e2e.exe(result), 'segundo registro pendiente', body)
                first_link = smtp.link('activar', nick2 + '@example.invalid')
                status, result, body = e2e.gateway(guest, base, guest_csrf, [{'act': 'rcode', 'email_us': nick2 + '@example.invalid'}])
                e2e.check('signup|3' in e2e.exe(result), 'reenvío de activación funciona', body)
                resent = smtp.link('activar', nick2 + '@example.invalid')
                e2e.check(resent != first_link, 'reenvío rota el código')
                status, page, _ = e2e.request(mail_browser, first_link)
                e2e.check('ya fue utilizado' in page, 'código anterior al reenvío deja de funcionar')
                status, page, _ = e2e.request(mail_browser, resent)
                e2e.check('Tu cuenta ha sido activada' in page, 'nuevo código activa la cuenta')

                smtp.reject = True
                status, result, body = signup(guest, base, guest_csrf, 'fallosmtp', oldpass)
                smtp.reject = False
                e2e.check(any('Cuenta creada, pero no se pudo enviar' in x for x in e2e.exe(result)),
                          'fallo SMTP de registro no anuncia éxito falso', body)
                status, result, body = e2e.gateway(guest, base, guest_csrf, [{'act': 'rcode', 'email_us': 'fallosmtp@example.invalid'}])
                e2e.check('signup|3' in e2e.exe(result), 'se puede reenviar tras un fallo SMTP', body)
                status, page, _ = e2e.request(mail_browser, smtp.link('activar', 'fallosmtp@example.invalid'))
                e2e.check('Tu cuenta ha sido activada' in page, 'cuenta pendiente se activa tras reintentar')

                db('noverify')
                status, result, body = signup(guest, base, guest_csrf, 'legacymail', oldpass)
                e2e.check('signup|0' in e2e.exe(result), 'registro sin activación por correo sigue funcionando', body)
                db('legacy_status', XC_TEST_NICK='legacymail')
                status, result, body = e2e.gateway(guest, base, guest_csrf, [{'act': 'rpass', 'email_us': 'legacymail@example.invalid'}])
                e2e.check('signup|2' in e2e.exe(result), 'cuenta antigua de registro sin correo puede recuperarse', body)
                legacy_link = smtp.link('recuperar', 'legacymail@example.invalid')
                status, page, _ = e2e.request(mail_browser, legacy_link)
                e2e.check('Nueva contraseña' in page, 'enlace de cuenta antigua abre el formulario')
                php_log = site / 'storage/logs/php-error.log'
                log_text = php_log.read_text(encoding='utf-8', errors='replace') if php_log.exists() else ''
                problems = [line for line in log_text.splitlines() if re.search(r'PHP (Warning|Fatal error|Notice|Deprecated|Parse error)', line)]
                e2e.check(not problems, 'sin warnings ni errores fatales', '\n'.join(problems))
                e2e.stop_server(proc)
                proc = None
    finally:
        e2e.stop_server(proc)
        if smtp is not None:
            smtp.close()
        if created:
            e2e.mysql('drop')


if __name__ == '__main__':
    try:
        main()
        print('\nRESULTADO: TODO CORRECTO')
    except Exception as exc:
        print('\nFAIL ' + str(exc), file=sys.stderr)
        sys.exit(1)
