/*
 * Colores de mensajes de la v4: se conserva el color enviado por cada
 * usuario y sólo se ajusta cuando no contrasta con el tema. El negro por
 * defecto significa "texto normal", no negro fijo sobre una sala oscura.
 *
 * Los fondos son los de --x-chat-hover en theme.css: son el caso más
 * exigente tanto en reposo como al pasar el ratón sobre un mensaje.
 */
(function (root, factory) {
    'use strict';
    var api = factory();
    if (typeof module === 'object' && module.exports) module.exports = api;
    if (root) root.XCMessageColors = api;
})(typeof window !== 'undefined' ? window : null, function () {
    'use strict';

    var themes = {
        light: { background: '#eaf0f8', text: '#172339' },
        dark:  { background: '#1b2b3f', text: '#eef4ff' }
    };
    var minimum = 5; // Margen sobre el contraste AA de 4.5:1.

    function normalize(color) {
        return typeof color === 'string' && /^#[0-9a-f]{6}$/i.test(color)
            ? color.toLowerCase() : '#000000';
    }

    function channels(color) {
        return [1, 3, 5].map(function (i) { return parseInt(color.substr(i, 2), 16); });
    }

    function luminance(color) {
        var rgb = channels(color).map(function (value) {
            value /= 255;
            return value <= 0.04045 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
    }

    function contrast(a, b) {
        var x = luminance(a), y = luminance(b);
        return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
    }

    function mix(from, to, amount) {
        var a = channels(from), b = channels(to);
        return '#' + a.map(function (value, i) {
            var hex = Math.round(value + (b[i] - value) * amount).toString(16);
            return hex.length === 1 ? '0' + hex : hex;
        }).join('');
    }

    function forTheme(color, theme) {
        var palette = themes[theme] || themes.light;
        color = normalize(color);
        if (color === '#000000') return 'var(--x-text)';
        if (contrast(color, palette.background) >= minimum) return color;

        // Buscar el cambio mínimo hacia el texto del tema, conservando el tono.
        var low = 0, high = 1;
        for (var i = 0; i < 16; i++) {
            var mid = (low + high) / 2;
            if (contrast(mix(color, palette.text, mid), palette.background) >= minimum) high = mid;
            else low = mid;
        }
        return mix(color, palette.text, high);
    }

    function attributes(color) {
        color = normalize(color);
        return ' data-message-color="' + color + '" style="--x-message-light:' + forTheme(color, 'light')
            + ';--x-message-dark:' + forTheme(color, 'dark') + ';"';
    }

    return { attributes: attributes, forTheme: forTheme, contrast: contrast, themes: themes };
});
