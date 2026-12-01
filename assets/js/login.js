/* Portada de invitado: estadísticas de la respuesta real de start(). */
(function (window, document, $) {
    'use strict';

    if (!document.getElementById('xc-landing') || !$) return;

    var hasSnapshot = false;
    var refreshing = false;
    var initialTimer;
    var refreshButton = document.getElementById('xc-refresh-stats');
    var status = document.getElementById('xc-community-status');

    function number(value) {
        var raw = String(value == null ? '' : value);
        if (!/^\d+$/.test(raw)) return '—';
        var n = Number(raw);
        if (!isFinite(n) || n > 9007199254740991) return '—';
        return typeof Intl !== 'undefined' && Intl.NumberFormat
            ? new Intl.NumberFormat('es-ES').format(n)
            : String(n);
    }

    function element(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text != null) node.textContent = text;
        return node;
    }

    function initial(name) {
        // Array.from conserva una letra compuesta por un par sustituto.
        var letters = Array.from ? Array.from(name) : name.split('');
        return letters.length ? letters[0].toLocaleUpperCase() : '?';
    }

    function listMessage(list, message) {
        list.textContent = '';
        list.appendChild(element('li', 'xc-empty', message));
    }

    function validPeople(people) {
        return people.filter(function (person) {
            return person && typeof person.nick === 'string' && person.nick.trim() !== '';
        });
    }

    function ranking(people) {
        var list = document.getElementById('xc-ranking');
        list.textContent = '';
        people = validPeople(people).slice(0, 3);
        if (!people.length) {
            listMessage(list, 'Todavía no hay miembros en el ranking.');
            return;
        }
        people.forEach(function (person, index) {
            var row = element('li', 'xc-ranking-row');
            var position = element('span', 'xc-rank-position', String(index + 1));
            var avatar = element('span', 'xc-avatar xc-avatar-' + index, initial(person.nick));
            var name = element('span', 'xc-person-name', person.nick);
            var score = element('span', 'xc-rank-count', number(person.count));
            position.setAttribute('aria-hidden', 'true');
            avatar.setAttribute('aria-hidden', 'true');
            name.title = person.nick;
            score.setAttribute('aria-label', 'Contador: ' + score.textContent);
            row.appendChild(position);
            row.appendChild(avatar);
            row.appendChild(name);
            row.appendChild(score);
            list.appendChild(row);
        });
    }

    function staff(people) {
        var list = document.getElementById('xc-staff');
        list.textContent = '';
        people = validPeople(people);
        if (!people.length) {
            listMessage(list, 'No hay miembros del staff conectados.');
            return;
        }
        people.slice(0, 3).forEach(function (person, index) {
            var row = element('li', 'xc-staff-row');
            var avatar = element('span', 'xc-avatar xc-avatar-' + index, initial(person.nick));
            var info = element('span', 'xc-staff-info');
            var name = element('span', 'xc-person-name', person.nick);
            avatar.setAttribute('aria-hidden', 'true');
            name.title = person.nick;
            info.appendChild(name);
            info.appendChild(element('small', '', 'En línea'));
            row.appendChild(avatar);
            row.appendChild(info);
            list.appendChild(row);
        });
        if (people.length > 3) {
            list.appendChild(element('li', 'xc-more', '+ ' + number(people.length - 3) + ' más'));
        }
    }

    function failed() {
        clearTimeout(initialTimer);
        if (!hasSnapshot) {
            listMessage(document.getElementById('xc-ranking'), 'Datos no disponibles.');
            listMessage(document.getElementById('xc-staff'), 'Datos no disponibles.');
        }
        status.textContent = hasSnapshot
            ? 'No se pudieron actualizar los datos. Puedes intentarlo de nuevo.'
            : 'No se pudieron cargar los datos. Puedes intentarlo de nuevo.';
        refreshButton.disabled = false;
    }

    function render(data) {
        if (!data || !Array.isArray(data.landing_rating) || !Array.isArray(data.landing_staff)) return false;
        // También funciona si el arranque falló y la primera respuesta válida
        // llega al pulsar «Actualizar», sin interpolar HTML de la configuración.
        if (document.body.classList.contains('xc-guest') && typeof data.site_name === 'string'
            && window.stats && typeof window.insert_sname === 'function') {
            window.stats.site_name = data.site_name;
            window.stats.site_info = typeof data.site_info === 'string' ? data.site_info : '';
            window.insert_sname('site_name', 'info');
        }
        document.getElementById('xc-online-count').textContent = number(data.online);
        document.getElementById('xc-member-count').textContent = number(data.total);
        ranking(data.landing_rating);
        staff(data.landing_staff);
        hasSnapshot = true;
        clearTimeout(initialTimer);
        if (!refreshing) {
            status.textContent = 'Datos de la última consulta; no se actualizan automáticamente.';
            refreshButton.disabled = false;
        }
        return true;
    }

    function resetPassword() {
        var input = document.getElementById('log_passw');
        var toggle = document.getElementById('xc-password-toggle');
        if (!input || !toggle) return;
        input.type = 'password';
        toggle.setAttribute('aria-pressed', 'false');
        toggle.setAttribute('aria-label', 'Mostrar contraseña');
        toggle.querySelector('i').className = 'icofont-eye';
    }

    // El arranque ya consulta start(). Escuchar esa respuesta evita duplicar
    // peticiones al abrir la página y no interfiere con la cola del chat.
    function requestHasAction(settings, action) {
        if (!settings || !/\/gateway(?:[?#]|$)/.test(settings.url || '')) return false;
        try {
            var payload = new URLSearchParams(settings.data || '').get('data') || '';
            return payload.split(/\r?\n/).some(function (line) {
                return new URLSearchParams(line).get('act') === action;
            });
        } catch (e) {
            return false;
        }
    }

    function failedLogin(settings, message) {
        var form = $('.form_signin').filter(function () {
            return $(this).find('button[type="submit"]').prop('disabled');
        });
        if (!form.length) return;
        // Si se perdió la petición, no repetir también sus credenciales viejas
        // al volver a pulsar el botón. Las demás órdenes en cola se conservan.
        try {
            var sent = Number(new URLSearchParams(settings.data || '').get('mx'));
            if (window.cmd && isFinite(sent)) {
                Object.keys(cmd.comando).forEach(function (key) {
                    var index = Number(key.slice(2));
                    if (index < sent && cmd.comando[key] && cmd.comando[key].act === 'login') delete cmd.comando[key];
                });
            }
        } catch (e) { /* La página se puede recargar si no hay URLSearchParams. */ }
        if (typeof window.reset_signin_buttons === 'function') window.reset_signin_buttons();
        form.find('.alert.alert-danger').text(message).removeClass('hidden').show();
    }

    function refresh() {
        if (refreshing) return;
        refreshing = true;
        refreshButton.disabled = true;
        status.textContent = 'Actualizando los datos de la comunidad…';

        function request() {
            $.ajax({
                url: xc_endpoint('gateway'),
                type: 'POST',
                dataType: 'json',
                timeout: 15000,
                global: false,
                data: {
                    sess: typeof sess === 'undefined' ? '' : sess,
                    svr: 0,
                    data: 'act=start',
                    codec: 2,
                    csrf: window.XC && window.XC.csrf ? window.XC.csrf : ''
                },
                success: function (response) {
                    refreshing = false;
                    if (!render(response && response.act && response.act.stats)) failed();
                },
                error: function (xhr) {
                    // Igual que el cliente: reintentar cuando Apache no usa rewrite.
                    if (xhr.status === 404 && XC_ROUTE_MODE === 'pretty') {
                        XC_ROUTE_MODE = 'fallback';
                        request();
                        return;
                    }
                    refreshing = false;
                    failed();
                }
            });
        }
        request();
    }

    window.XCLanding = { render: render, resetPassword: resetPassword };

    $(function () {
        var input = document.getElementById('log_passw');
        var toggle = document.getElementById('xc-password-toggle');
        toggle.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(show));
            toggle.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
            toggle.querySelector('i').className = show ? 'icofont-eye-blocked' : 'icofont-eye';
        });
        refreshButton.addEventListener('click', refresh);

        $(document).ajaxSuccess(function (event, xhr, settings, response) {
            if (requestHasAction(settings, 'start')
                && !render(response && response.act && response.act.stats) && !refreshing) failed();
            if (requestHasAction(settings, 'login') && window.start === 0) {
                var actions = response && Array.isArray(response.exe) ? response.exe : [];
                if (!actions.some(function (action) { return /^(signin|log_error)\|/.test(action); })) {
                    failedLogin(settings, 'No se pudo iniciar sesión. Recarga la página e inténtalo de nuevo.');
                }
            }
        });
        $(document).ajaxError(function (event, xhr, settings) {
            if (!settings || !/\/gateway(?:[?#]|$)/.test(settings.url || '')) return;
            // El primer 404 provoca un reintento automático del cliente.
            if (xhr.status === 404 && window.XC_ROUTE_MODE === 'fallback'
                && !/\/index\.php\/gateway(?:[?#]|$)/.test(settings.url || '')) return;
            if (requestHasAction(settings, 'start') && !refreshing) failed();
            if (requestHasAction(settings, 'login') && window.start === 0) {
                failedLogin(settings, 'No se pudo conectar. Inténtalo de nuevo.');
            } else if (window.start === 0 && window.cmd && window.cliente && !cliente.out) {
                // Si el fallo fue de otra petición mientras el login esperaba
                // en cola, enviarlo una vez: si también falla, el caso anterior
                // habilita el formulario y muestra el error correspondiente.
                var loginPending = Object.keys(cmd.comando).some(function (key) {
                    return cmd.comando[key] && cmd.comando[key].act === 'login';
                });
                if (loginPending) cmd.send();
            }
        });
        initialTimer = window.setTimeout(function () {
            if (!hasSnapshot && !refreshing) failed();
        }, 15000);
    });
})(window, document, window.jQuery);
