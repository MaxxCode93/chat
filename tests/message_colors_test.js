'use strict';
// Contraste y preservación de los colores elegidos en mensajes del chat.
const assert = require('assert');
const colors = require('../assets/js/message-colors.js');

assert.strictEqual(colors.forTheme('#000000', 'light'), 'var(--x-text)');
assert.strictEqual(colors.forTheme('#000000', 'dark'), 'var(--x-text)');
assert.strictEqual(colors.forTheme('no-es-un-color', 'dark'), 'var(--x-text)');
assert.strictEqual(colors.forTheme('#0000aa', 'light'), '#0000aa', 'un color que ya contrasta no cambia');
assert.strictEqual(colors.forTheme('#FFFFFF', 'dark'), '#ffffff', 'se normalizan las mayúsculas');
const safe = colors.attributes('#000000" onclick="alert(1)');
assert(!safe.includes('onclick'), 'un formato recibido inválido no puede insertar atributos');
assert(safe.includes('data-message-color="#000000"'));

// Muestra determinista de colores RGB, incluidos extremos y colores saturados.
const samples = ['#000001', '#ffffff', '#ff0000', '#0000ff', '#00ff00', '#808080', '#ffff00'];
let seed = 123456789;
for (let i = 0; i < 4096; i++) {
    seed = (Math.imul(seed, 1664525) + 1013904223) >>> 0;
    samples.push('#' + (seed & 0xffffff).toString(16).padStart(6, '0'));
}
for (const color of samples) {
    for (const theme of ['light', 'dark']) {
        const result = colors.forTheme(color, theme);
        if (result === 'var(--x-text)') continue;
        assert(/^#[0-9a-f]{6}$/.test(result), `salida válida para ${color} en ${theme}`);
        const ratio = colors.contrast(result, colors.themes[theme].background);
        assert(ratio >= 4.5, `${color} en ${theme}: contraste ${ratio.toFixed(2)}`);
        if (colors.contrast(color, colors.themes[theme].background) >= 5) {
            assert.strictEqual(result, color, `no cambiar ${color} si ya es legible en ${theme}`);
        }
    }
}
console.log(`RESULTADO: ${samples.length} colores comprobados en ambos temas`);
