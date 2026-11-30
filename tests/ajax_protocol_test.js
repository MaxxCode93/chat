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
console.log('RESULTADO: serialización AJAX correcta (caracteres especiales y CRLF)');
