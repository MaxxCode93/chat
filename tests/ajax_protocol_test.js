'use strict';
// Comprueba el serializador real del navegador, sin instalar dependencias.
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const source = fs.readFileSync(path.join(__dirname, '../assets/js/ajax.js'), 'utf8');
const context = { window: { XC: { csrf: 'token', base: '/chat_new', url(p) { return this.base + '/' + p; } } }, sess: 'test' };
vm.createContext(context);
vm.runInContext(source, context);
let submitted;
context.ajax.submit = data => { submitted = data; return data; };

const password = "Clave'&+%=\\á";
const message = 'Primera línea\r\nSegunda & tercera = 100%';
context.cmd.add({ act: 'login', user_nick: 'admin', user_passw: password }, 0);
context.cmd.add({ act: 'message', msg: message }, 0);
context.cmd.send();

assert.strictEqual(submitted.codec, 2);
assert.strictEqual(submitted.csrf, 'token');
const commands = submitted.data.split('\r\n');
assert.strictEqual(commands.length, 2, 'los CRLF dentro de valores no separan acciones');
const first = new URLSearchParams(commands[0]);
const second = new URLSearchParams(commands[1]);
assert.strictEqual(first.get('user_passw'), password);
assert.strictEqual(second.get('msg'), message);
assert.strictEqual(first.get('act'), 'login');
assert.strictEqual(second.get('act'), 'message');

// Antes de autenticarse todavía no existe el latido del chat. Si el usuario
// envía el login mientras se consulta start(), no debe quedar en espera.
const requests = [];
const chain = { html() { return this; }, css() { return this; }, prop() { return this; } };
const jquery = () => chain;
jquery.now = () => Date.now();
jquery.ajax = options => { requests.push(options); return { abort() {} }; };
const guest = { window: { XC: { csrf: 'token', base: '', url: p => '/' + p } }, sess: 'test', start: 0, $: jquery };
vm.createContext(guest);
vm.runInContext(source, guest);
guest.evaluate.rum = () => {};
guest.cmd.add({ act: 'start' }, 1);
guest.cmd.add({ act: 'bwords' }, 1);
guest.cmd.add({ act: 'login', user_nick: 'ana', user_passw: password }, 1);
assert.strictEqual(requests.length, 1, 'sólo una petición inicial en vuelo');
assert.strictEqual(requests[0].timeout, 15000, 'las peticiones de invitado no se quedan colgadas');
requests[0].success({ exe: [] });
assert.strictEqual(requests.length, 2, 'la respuesta inicial vacía la cola de invitado');
const pending = requests[1].data.data.split('\r\n').map(s => new URLSearchParams(s));
assert.strictEqual(pending.map(s => s.get('act')).join(','), 'bwords,login');
assert.strictEqual(pending[1].get('user_passw'), password);
requests[1].success({ exe: [] });
assert.strictEqual(requests.length, 2, 'no se duplica el envío cuando la cola ya está vacía');
guest.start = 1;
guest.cmd.add({ act: 'message' }, 1);
assert.strictEqual(requests[2].timeout, 0, 'el long-poll autenticado no tiene este límite');
guest.start = 0; // se cerró la sesión mientras la petición estaba en vuelo
requests[2].success({ svr: 41, exe: [] });
assert.strictEqual(guest.cliente.server, 0, 'una respuesta anterior no restaura el cursor tras salir');
guest.cmd.add({ act: 'login', user_nick: 'ana', user_passw: password }, 1);
requests[3].success({ svr: 42, exe: ['signin|1|ana'] });
assert.strictEqual(guest.cliente.server, 42, 'el acceso sí instala el nuevo cursor');
for (const action of ['signup', 'rpass', 'rcode']) {
    guest.cmd.add({ act: action }, 1);
    const request = requests[requests.length - 1];
    assert.strictEqual(request.timeout, 0, `${action} conserva el tiempo para correo SMTP`);
    request.success({ exe: [] });
}
console.log('RESULTADO: serialización AJAX y cola de invitado correctas');
