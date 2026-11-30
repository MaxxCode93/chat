/*!
 * CyberOne v5 — control de tema
 * ----------------------------------------------------------------------
 * Modo claro / oscuro / automático.
 *
 * "Automático" no consulta nada al servidor: el CSS ya trae
 * @media (prefers-color-scheme: dark), así que basta con quitar el atributo
 * data-theme y el navegador decide. Eso también significa que el tema cambia
 * solo si el usuario cambia el modo del sistema, sin recargar.
 *
 * Se guarda en localStorage y se aplica ANTES de pintar (ver el script en
 * línea de la cabecera), para que no haya un destello blanco al cargar en
 * modo oscuro.
 * ----------------------------------------------------------------------
 */

(function () {
    'use strict';

    var CLAVE = 'xc-theme';
    var ORDEN = ['auto', 'light', 'dark'];

    var ETIQUETAS = {
        auto: 'Tema: automático (según el sistema)',
        light: 'Tema: claro',
        dark: 'Tema: oscuro'
    };

    var ICONOS = {
        auto: 'icofont-ui-theme',
        light: 'icofont-sun',
        dark: 'icofont-moon'
    };

    function leer() {
        try {
            var v = localStorage.getItem(CLAVE);

            return ORDEN.indexOf(v) >= 0 ? v : 'auto';
        } catch (e) {
            // localStorage puede fallar en modo privado o con cookies
            // bloqueadas. No es motivo para romper el chat.
            return 'auto';
        }
    }

    function guardar(v) {
        try {
            localStorage.setItem(CLAVE, v);
        } catch (e) {
            /* sin persistencia: el tema dura lo que la pestaña */
        }
    }

    function aplicar(v) {
        var raiz = document.documentElement;

        if (v === 'auto') {
            raiz.removeAttribute('data-theme');
        } else {
            raiz.setAttribute('data-theme', v);
        }

        var boton = document.getElementById('xc-theme-toggle');
        if (boton) {
            boton.setAttribute('title', ETIQUETAS[v]);
            boton.setAttribute('aria-label', ETIQUETAS[v]);
            var icono = boton.querySelector('i');
            if (icono) {
                icono.className = ICONOS[v];
            }
        }
    }

    function siguiente(v) {
        return ORDEN[(ORDEN.indexOf(v) + 1) % ORDEN.length];
    }

    // Aplicar cuanto antes, aunque el botón todavía no exista.
    aplicar(leer());

    document.addEventListener('DOMContentLoaded', function () {
        var boton = document.getElementById('xc-theme-toggle');

        if (!boton) {
            return;
        }

        aplicar(leer());

        boton.addEventListener('click', function (e) {
            e.preventDefault();
            var v = siguiente(leer());
            guardar(v);
            aplicar(v);
        });
    });
})();
