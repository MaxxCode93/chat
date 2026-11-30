/*!
 * CyberOne v5 — avisos accesibles
 * ----------------------------------------------------------------------
 * El chat avisa de todo con alertify (mensajes enviados, errores, avisos de
 * moderación). alertify monta un div y lo muestra; no pone role="alert" ni
 * aria-live, así que un lector de pantalla no anuncia NADA de lo que pasa.
 * Para quien no ve la pantalla, el chat es mudo.
 *
 * En vez de parchear alertify por dentro (se actualizaría y se perdería el
 * arreglo), se observa el DOM y cada aviso que aparece se copia a una región
 * viva propia, que es lo que el lector de pantalla sí escucha.
 *
 * Se usa aria-live="polite" y no "assertive": son avisos informativos, y con
 * assertive cada mensaje interrumpiría lo que el usuario esté leyendo.
 * ----------------------------------------------------------------------
 */

(function () {
    'use strict';

    var REGION_ID = 'xc-live-region';

    function region() {
        var r = document.getElementById(REGION_ID);

        if (!r) {
            r = document.createElement('div');
            r.id = REGION_ID;
            r.className = 'x-sr-only';
            r.setAttribute('role', 'status');
            r.setAttribute('aria-live', 'polite');
            r.setAttribute('aria-atomic', 'true');
            document.body.appendChild(r);
        }

        return r;
    }

    function anunciar(texto) {
        texto = (texto || '').replace(/\s+/g, ' ').trim();

        if (texto === '') {
            return;
        }

        var r = region();

        // Un lector de pantalla no vuelve a leer el mismo texto si no cambia
        // el contenido: se limpia y se escribe en el siguiente tick.
        r.textContent = '';
        setTimeout(function () {
            r.textContent = texto;
        }, 50);
    }

    // Exponer para el resto del chat (no cambia ninguna llamada existente).
    window.xc_anunciar = anunciar;

    document.addEventListener('DOMContentLoaded', function () {
        // El contenedor de alertify se crea al primer aviso, así que no vale
        // con buscarlo una vez: se observa el body y se reacciona cuando
        // aparece algo con las clases de alertify.
        var vistos = new WeakSet();

        var observador = new MutationObserver(function (cambios) {
            cambios.forEach(function (cambio) {
                Array.prototype.forEach.call(cambio.addedNodes, function (nodo) {
                    if (nodo.nodeType !== 1) {
                        return;
                    }

                    var esAviso = nodo.classList && (
                        nodo.classList.contains('alertify') ||
                        nodo.querySelector('.alertify')
                    );

                    if (!esAviso || vistos.has(nodo)) {
                        return;
                    }

                    vistos.add(nodo);

                    var cuerpo = nodo.querySelector('.ajs-message, .ajs-body, .ajs-modal');
                    if (cuerpo) {
                        anunciar(cuerpo.textContent);
                    }
                });
            });
        });

        observador.observe(document.body, { childList: true, subtree: true });

        // Los formularios que se abren en modal tienen que recibir el foco:
        // si no, con teclado se sigue escribiendo en la página de detrás.
        document.addEventListener('shown.bs.modal', function (e) {
            var enfocable = e.target.querySelector(
                'input:not([type=hidden]), textarea, select, button'
            );

            if (enfocable) {
                enfocable.focus();
            }
        });
    });
})();
