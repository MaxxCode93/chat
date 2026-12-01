'use strict';
/*
 * Prueba opcional con navegador sobre una instalación de PRUEBA ya configurada.
 * Requiere playwright-core y Chromium. Envía mensajes públicos y abre el panel:
 * no usar contra una sala o cuenta de producción.
 *
 * XC_UI_URL=http://127.0.0.1:8000/chat/ XC_UI_USER=admin XC_UI_PASS=... \
 * XC_BROWSER_EXECUTABLE=/ruta/a/chromium node tests/theme_browser_test.js
 */
const assert = require('assert');
const { chromium } = require('playwright-core');
const colors = require('../assets/js/message-colors.js');

const base = process.env.XC_UI_URL;
const user = process.env.XC_UI_USER;
const pass = process.env.XC_UI_PASS;
if (!base || !user || !pass || !base.endsWith('/')) {
    throw new Error('Defina XC_UI_URL (terminada en /), XC_UI_USER y XC_UI_PASS para una instalación de prueba.');
}
const browserOptions = { headless: true, args: ['--no-sandbox', '--disable-dev-shm-usage'] };
if (process.env.XC_BROWSER_EXECUTABLE) browserOptions.executablePath = process.env.XC_BROWSER_EXECUTABLE;

function rgbToHex(value) {
    const match = value.match(/^rgba?\(\s*(\d+),\s*(\d+),\s*(\d+)/);
    assert(match, 'color CSS inesperado: ' + value);
    return '#' + match.slice(1, 4).map(n => Number(n).toString(16).padStart(2, '0')).join('');
}

async function css(page, selector, property) {
    return page.locator(selector).first().evaluate((el, prop) => getComputedStyle(el).getPropertyValue(prop).trim(), property);
}

async function contrast(page, foreground, background, label) {
    const ink = rgbToHex(await css(page, foreground, 'color'));
    const bg = rgbToHex(await css(page, background, 'background-color'));
    const ratio = colors.contrast(ink, bg);
    assert(ratio >= 4.5, `${label}: contraste ${ratio.toFixed(2)} (${ink} sobre ${bg})`);
}

async function zoneColor(page, expected) {
    // Esperar a que terminen posibles transiciones del CSS heredado.
    await page.waitForFunction(hex => {
        const value = getComputedStyle(document.querySelector('#zone-boddy')).backgroundColor;
        const parts = value.match(/^rgba?\(\s*(\d+),\s*(\d+),\s*(\d+)/);
        return parts && '#' + parts.slice(1, 4).map(n => Number(n).toString(16).padStart(2, '0')).join('') === hex;
    }, expected, { timeout: 3000 });
    const bg = rgbToHex(await css(page, '#zone-boddy', 'background-color'));
    assert.strictEqual(bg, expected);
}

async function dismissCookies(page) {
    // Cookieconsent se instala en window.load, después de DOMContentLoaded.
    await page.waitForLoadState('load');
    const button = page.locator('.cc-dismiss');
    if (await button.isVisible().catch(() => false)) {
        await button.click();
        await page.waitForTimeout(300);
    }
}

async function mobileNavFits(page, label, expectedHeight = 52) {
    const layout = await page.evaluate(() => {
        const nav = document.querySelector('.navbar').getBoundingClientRect();
        const brand = document.querySelector('.navbar-brand').getBoundingClientRect();
        const buttons = [...document.querySelectorAll('#mynavbar > .pull-right .navbar-nav > li > a')]
            .filter(el => el.offsetParent !== null)
            .map(el => ({ name: el.id || el.parentElement.className, rect: el.getBoundingClientRect().toJSON() }));
        return { nav: nav.toJSON(), brand: brand.toJSON(), buttons,
            width: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth };
    });
    assert.strictEqual(Math.round(layout.nav.height), expectedHeight, `${label}: altura de la barra`);
    assert(layout.scroll <= layout.width, `${label}: sin desbordamiento horizontal`);
    assert(layout.buttons.length > 0 && layout.brand.right <= layout.buttons[0].rect.left + 1,
        `${label}: el nombre no tapa las acciones`);
    assert(layout.width - layout.buttons[layout.buttons.length - 1].rect.right <= 12,
        `${label}: las acciones permanecen alineadas a la derecha`);
    for (const { name, rect } of layout.buttons) {
        assert(rect.left >= 0 && rect.right <= layout.width + 1 && rect.top >= layout.nav.top - 1
            && rect.bottom <= layout.nav.bottom + 1, `${label}: acción ${name} fuera de la barra`);
    }
}

async function login(page) {
    await page.locator('.log-false input[name="user_nick"]').fill(user);
    await page.locator('.log-false input[name="user_passw"]').fill(pass);
    await page.locator('.log-false form button[type="submit"]').click();
    await page.locator('#tx-mess').waitFor({ state: 'visible', timeout: 30000 });
    await page.locator('.user-list .user').first().waitFor({ state: 'attached', timeout: 15000 });
}

async function openProfile(page) {
    await page.locator('.user-list .user').first().click({ button: 'right' });
    await page.waitForFunction(() => Math.abs(parseFloat(getComputedStyle(document.querySelector('#profile_view')).right)) < 1, null, { timeout: 5000 });
    await page.waitForTimeout(500); // No debe cerrarse por el mouseup del mismo clic.
    const right = parseFloat(await css(page, '#profile_view', 'right'));
    assert(Math.abs(right) < 1, 'el perfil debe permanecer abierto');
}

async function checkDialogs(page, theme) {
    await page.evaluate(() => { alertify.confirm('Confirmar', 'Prueba del diálogo', function () {}, function () {}); });
    await page.locator('.alertify .ajs-header:visible').waitFor({ state: 'visible' });
    await contrast(page, '.alertify .ajs-header:visible', '.alertify .ajs-header:visible', `cabecera alertify ${theme}`);
    await contrast(page, '.alertify .ajs-body:visible', '.alertify .ajs-body:visible', `cuerpo alertify ${theme}`);
    await contrast(page, '.alertify .ajs-ok:visible', '.alertify .ajs-ok:visible', `botón alertify ${theme}`);
    await page.locator('.alertify .ajs-cancel:visible').click();
    await page.locator('.alertify .ajs-header').waitFor({ state: 'hidden' });

    await page.evaluate(() => { $.alert({ title: 'Aviso', content: 'Prueba del diálogo' }); });
    await page.locator('.jconfirm:visible .jconfirm-box').waitFor({ state: 'visible' });
    await contrast(page, '.jconfirm:visible .jconfirm-content', '.jconfirm:visible .jconfirm-box', `jquery-confirm ${theme}`);
    await contrast(page, '.jconfirm:visible .jconfirm-buttons button', '.jconfirm:visible .jconfirm-buttons button', `botón jquery-confirm ${theme}`);
    await page.locator('.jconfirm:visible .jconfirm-buttons button').first().click();
    await page.locator('.jconfirm:visible').waitFor({ state: 'hidden' });

    for (const type of ['success', 'warning', 'error']) {
        await page.evaluate(value => { alertify[value]('Aviso de prueba', 0); }, type);
        const toast = `.alertify-notifier .ajs-${type}.ajs-visible`;
        await page.locator(toast).waitFor({ state: 'visible' });
        await contrast(page, toast, toast, `aviso alertify ${type} ${theme}`);
        await page.evaluate(() => alertify.dismissAll());
        await page.locator(toast).waitFor({ state: 'hidden' });
    }

    for (const type of ['default', 'success', 'warning', 'error', 'danger', 'info']) {
        await page.evaluate(value => { window.xcTestNotice = notif({ msg: 'Aviso de prueba', type: value, position: 'center', autohide: 0 }); }, type);
        await page.locator('#ui_notifIt').waitFor({ state: 'attached' });
        await contrast(page, '#ui_notifIt p', '#ui_notifIt', `aviso notifIt ${type} ${theme}`);
        await page.evaluate(() => window.xcTestNotice.destroy());
    }

    // El plugin sigue permitiendo colores explícitos y devolviendo sus respuestas.
    await page.evaluate(() => { window.xcTestNotice = notif({ msg: 'Aviso', type: 'success', bgcolor: '#123456', color: '#ffffff', autohide: 0 }); });
    assert.strictEqual(rgbToHex(await css(page, '#ui_notifIt', 'background-color')), '#123456');
    assert.strictEqual(rgbToHex(await css(page, '#ui_notifIt', 'color')), '#ffffff');
    await page.evaluate(() => window.xcTestNotice.destroy());
    await page.evaluate(() => { window.xcTestResponse = null; notif_confirm({ message: 'Confirmar', callback: value => { window.xcTestResponse = value; } }); });
    await page.locator('.notifit_confirm').waitFor({ state: 'visible' });
    await contrast(page, '.notifit_confirm_message', '.notifit_confirm', `confirmación notifIt ${theme}`);
    await contrast(page, '.notifit_confirm_accept', '.notifit_confirm_accept', `botón notifIt ${theme}`);
    await page.locator('.notifit_confirm_accept').click();
    await page.waitForFunction(() => window.xcTestResponse === true);
    await page.evaluate(() => { window.xcTestResponse = null; notif_prompt({ message: 'Escribir', callback: value => { window.xcTestResponse = value; } }); });
    await page.locator('.notifit_prompt_input').waitFor({ state: 'visible' });
    await contrast(page, '.notifit_prompt_input', '.notifit_prompt_input', `entrada notifIt ${theme}`);
    await page.locator('.notifit_prompt_input').fill('texto de prueba');
    await page.locator('.notifit_prompt_accept').click();
    await page.waitForFunction(() => window.xcTestResponse === 'texto de prueba');
}

async function main() {
    const browser = await chromium.launch(browserOptions);
    try {
        const context = await browser.newContext({
            viewport: { width: 1365, height: 900 }, colorScheme: 'light', reducedMotion: 'reduce'
        });
        await context.addInitScript(() => {
            if (!localStorage.getItem('xc-theme')) localStorage.setItem('xc-theme', 'dark');
        });
        const page = await context.newPage();
        const errors = [];
        const formats = [];
        page.on('pageerror', err => errors.push(err.message));
        page.on('request', request => {
            if (request.method() !== 'POST' || !/\/gateway(?:\/|$)/.test(new URL(request.url()).pathname)) return;
            const data = new URLSearchParams(request.postData() || '').get('data') || '';
            for (const line of data.split('\r\n')) {
                const command = new URLSearchParams(line);
                if (command.get('act') === 'message') formats.push(command.get('format'));
            }
        });
        await page.goto(base, { waitUntil: 'domcontentloaded' });
        await page.locator('.log-false').waitFor({ state: 'visible' });
        await dismissCookies(page);
        assert.strictEqual(await page.locator('html').getAttribute('data-theme'), 'dark');
        await contrast(page, '.xc-login-heading h2', '.portada_top', 'portada oscura');
        await contrast(page, '.log-false .btn-red', '.log-false .btn-red', 'botón de entrada');
        assert.strictEqual(await css(page, '.navbar', 'background-image'), 'none');

        await page.locator('li.register a').click();
        await page.locator('#modal-register').waitFor({ state: 'visible' });
        await contrast(page, '#modal-register .modal-title', '#modal-register .modal-header', 'cabecera de registro');
        await contrast(page, '#modal-register .form-control', '#modal-register .form-control', 'campo de registro');
        await page.locator('#modal-register .close').click();
        await page.locator('#modal-register').waitFor({ state: 'hidden' });
        await login(page);
        await zoneColor(page, '#0e1827');
        await contrast(page, '.topic2', '.topic2', 'tema de la sala');
        await contrast(page, '.user-list nick', '.user-list', 'rango de usuario');
        await contrast(page, '.footer-start #tx-mess', '.footer-start #tx-mess', 'entrada de mensaje');
        await contrast(page, '.footer-start .xc-send', '.footer-start .xc-send', 'botón enviar');

        const suffix = Date.now().toString(36);
        await page.locator('#tx-mess').fill('Prueba de tema ' + suffix);
        await page.locator('#tx-mess').press('Enter');
        const normal = page.locator('.xc-message-text[data-message-color="#000000"]', { hasText: suffix }).first();
        await normal.waitFor({ state: 'visible' });
        await page.locator('input.attcolor').evaluate(el => { el.value = '#001eaa'; el.dispatchEvent(new Event('input', { bubbles: true })); });
        await page.locator('#tx-mess').fill('Color personalizado ' + suffix);
        await page.locator('.xc-send').click();
        const custom = page.locator('.xc-message-text[data-message-color="#001eaa"]', { hasText: suffix }).first();
        await custom.waitFor({ state: 'visible' });
        const sameMessage = await page.evaluate(s => {
            const normalText = [...document.querySelectorAll('.xc-message-text')].find(el => el.textContent.includes('Prueba de tema ' + s));
            const customText = [...document.querySelectorAll('.xc-message-text')].find(el => el.textContent.includes('Color personalizado ' + s));
            return normalText.closest('.app-item') === customText.closest('.app-item');
        }, suffix);
        assert(sameMessage, 'los mensajes agrupados conservan su formato');
        await contrast(page, '.xc-message-text[data-message-color="#000000"]', '#zone-boddy', 'mensaje normal oscuro');
        await contrast(page, '.xc-message-text[data-message-color="#001eaa"]', '#zone-boddy', 'mensaje personalizado oscuro');
        await page.waitForFunction(() => document.querySelectorAll('.xc-message-text').length >= 2);
        await page.waitForTimeout(1000);
        assert(formats.includes('000#000000') && formats.includes('000#001eaa'), 'el formato original llega al gateway');

        // Los menús usan sus superficies reales, no los fondos azules fijos de v4.
        await page.locator('#showemojis').click();
        await page.locator('.emojis').waitFor({ state: 'visible' });
        assert.strictEqual(rgbToHex(await css(page, '.emojis', 'background-color')), '#151f30');
        await page.locator('#showemojis').click();
        await page.locator('.notify > a').click();
        await page.locator('.notifications').waitFor({ state: 'visible' });
        await contrast(page, '.notifications > li', '.notifications > li', 'notificaciones');
        await page.locator('.notify > a').click();
        await page.locator('.opcion1 > a').click();
        await page.locator('.dropdown-user-opcion').waitFor({ state: 'visible' });
        await contrast(page, '.dropdown-user-opcion li.vis a', '.dropdown-user-opcion', 'menú de usuario');
        await page.locator('.dropdown-user-opcion a[href="#modal-change-prefer"]').click();
        await page.locator('#modal-change-prefer').waitFor({ state: 'visible' });
        await contrast(page, '#modal-change-prefer .modal-title', '#modal-change-prefer .modal-header', 'preferencias');
        await page.locator('#modal-change-prefer .close').click();
        await page.locator('#modal-change-prefer').waitFor({ state: 'hidden' });

        await openProfile(page);
        assert.strictEqual(rgbToHex(await css(page, '#profile_view', 'background-color')), '#151f30');
        await page.locator('#profile_view .back').click();
        await page.waitForFunction(() => parseFloat(getComputedStyle(document.querySelector('#profile_view')).right) < -300);
        assert.strictEqual(await css(page, 'html', 'color-scheme'), 'dark');
        await checkDialogs(page, 'oscuro');

        // dark -> auto; el modo automático responde a cambios del sistema sin recarga.
        await page.locator('#xc-theme-toggle').click();
        assert.strictEqual(await page.locator('html').getAttribute('data-theme'), null);
        assert.strictEqual(await page.evaluate(() => localStorage.getItem('xc-theme')), 'auto');
        await zoneColor(page, '#f5f8fc');
        await contrast(page, '.xc-message-text[data-message-color="#001eaa"]', '#zone-boddy', 'mensaje personalizado claro');
        assert.strictEqual(await css(page, 'html', 'color-scheme'), 'light');
        await checkDialogs(page, 'claro');
        await page.emulateMedia({ colorScheme: 'dark', reducedMotion: 'reduce' });
        await zoneColor(page, '#0e1827');
        await page.emulateMedia({ colorScheme: 'light', reducedMotion: 'reduce' });
        await zoneColor(page, '#f5f8fc');
        await page.locator('#xc-theme-toggle').click(); // auto -> light
        assert.strictEqual(await page.locator('html').getAttribute('data-theme'), 'light');
        await page.emulateMedia({ colorScheme: 'dark', reducedMotion: 'reduce' });
        await zoneColor(page, '#f5f8fc'); // selección explícita tiene prioridad
        await page.locator('#xc-theme-toggle').click(); // light -> dark
        assert.strictEqual(await page.locator('html').getAttribute('data-theme'), 'dark');
        await zoneColor(page, '#0e1827');

        // En 768px se conserva el diseño de escritorio y el campo sigue visible.
        await page.setViewportSize({ width: 768, height: 800 });
        const desktopEdge = await page.evaluate(() => ({
            users: document.querySelector('.user-list').getBoundingClientRect().width,
            footer: document.querySelector('.footer-start').getBoundingClientRect().width
        }));
        assert.strictEqual(Math.round(desktopEdge.users), 350);
        assert.strictEqual(Math.round(desktopEdge.footer), 418);
        await page.setViewportSize({ width: 1365, height: 900 });

        await page.goto(new URL('panel', base).href, { waitUntil: 'domcontentloaded' });
        await page.locator('.adm-wrap').waitFor({ state: 'visible' });
        assert.strictEqual(await page.locator('html').getAttribute('data-theme'), 'dark');
        await contrast(page, '.adm-top h1', 'body', 'panel oscuro');
        await contrast(page, '.adm-nav a.on', '.adm-nav a.on', 'pestaña activa del panel');
        assert.strictEqual(await page.locator('.adm-nav a[aria-current="page"]').innerText(), 'Resumen');
        await page.goto(new URL('panel/usuarios', base).href, { waitUntil: 'domcontentloaded' });
        assert.strictEqual(await page.locator('.adm-nav a[aria-current="page"]').innerText(), 'Usuarios');
        await contrast(page, '.adm-tabla select', '.adm-tabla select', 'selector de rango del panel');
        await page.goto(new URL('panel/sistema', base).href, { waitUntil: 'domcontentloaded' });
        assert.strictEqual(await page.locator('.adm-nav a[aria-current="page"]').innerText(), 'Sistema');
        await contrast(page, '.adm-tabla input[name="valor"]', '.adm-tabla input[name="valor"]', 'ajuste del sistema');
        await page.locator('#xc-theme-toggle').click(); // dark -> auto, sistema oscuro
        assert.strictEqual(await page.evaluate(() => localStorage.getItem('xc-theme')), 'auto');
        await page.reload({ waitUntil: 'domcontentloaded' });
        assert.strictEqual(await page.locator('html').getAttribute('data-theme'), null, 'auto se conserva al recargar');
        assert.strictEqual(await css(page, 'html', 'color-scheme'), 'dark');
        await page.emulateMedia({ colorScheme: 'light', reducedMotion: 'reduce' });
        assert.strictEqual(await css(page, 'html', 'color-scheme'), 'light', 'auto sigue el sistema tras recargar');
        await page.emulateMedia({ colorScheme: 'dark', reducedMotion: 'reduce' });
        await page.locator('#xc-theme-toggle').click(); // auto -> light
        assert.strictEqual(await page.locator('html').getAttribute('data-theme'), 'light');
        await page.reload({ waitUntil: 'domcontentloaded' });
        assert.strictEqual(await page.locator('html').getAttribute('data-theme'), 'light', 'el panel conserva la elección al recargar');
        await page.setViewportSize({ width: 320, height: 720 });
        const panelWidth = await page.evaluate(() => [document.documentElement.scrollWidth, document.documentElement.clientWidth]);
        assert(panelWidth[0] <= panelWidth[1], 'la tabla del panel no ensancha la página móvil');
        assert.deepStrictEqual(errors, [], 'sin errores JavaScript en la prueba de escritorio');
        await context.close();

        const mobile = await browser.newContext({
            viewport: { width: 320, height: 720 }, colorScheme: 'dark', reducedMotion: 'reduce', isMobile: true, hasTouch: true
        });
        await mobile.addInitScript(() => localStorage.setItem('xc-theme', 'dark'));
        const phone = await mobile.newPage();
        const mobileErrors = [];
        phone.on('pageerror', err => mobileErrors.push(err.message));
        await phone.goto(base, { waitUntil: 'domcontentloaded' });
        await phone.locator('.log-false').waitFor({ state: 'visible' });
        await dismissCookies(phone);
        await mobileNavFits(phone, 'portada oscura a 320px', 64);
        await contrast(phone, '.xc-login-heading h2', '.portada_top', 'portada móvil oscura');
        const originalName = await phone.locator('.navbar-brand site').textContent();
        await phone.locator('.navbar-brand site').evaluate(el => { el.textContent = 'Nombre de comunidad especialmente largo'; });
        await mobileNavFits(phone, 'nombre largo en la portada', 64);
        await phone.locator('.navbar-brand site').evaluate((el, value) => { el.textContent = value; }, originalName);
        await phone.locator('li.register a').tap();
        await phone.locator('#modal-register').waitFor({ state: 'visible' });
        await phone.locator('#modal-register .close').tap();
        await phone.locator('#modal-register').waitFor({ state: 'hidden' });
        await phone.locator('#xc-theme-toggle').tap(); // dark -> auto
        await phone.locator('#xc-theme-toggle').tap(); // auto -> light
        assert.strictEqual(await phone.locator('html').getAttribute('data-theme'), 'light');
        await phone.waitForFunction(() => getComputedStyle(document.querySelector('.xc-login-heading h2')).color === 'rgb(23, 35, 57)');
        await mobileNavFits(phone, 'portada clara a 320px', 64);
        await contrast(phone, '.xc-login-heading h2', '.portada_top', 'portada móvil clara');
        await phone.setViewportSize({ width: 390, height: 844 });
        await mobileNavFits(phone, 'portada clara a 390px', 64);
        await phone.setViewportSize({ width: 320, height: 720 });
        await phone.locator('#xc-theme-toggle').tap(); // light -> dark
        await login(phone);
        await zoneColor(phone, '#0e1827');
        await mobileNavFits(phone, 'sala oscura a 320px');
        await phone.setViewportSize({ width: 390, height: 844 });
        await mobileNavFits(phone, 'sala oscura a 390px');
        await phone.setViewportSize({ width: 320, height: 720 });
        await phone.locator('#xc-theme-toggle').tap(); // dark -> auto
        await phone.locator('#xc-theme-toggle').tap(); // auto -> light
        await zoneColor(phone, '#f5f8fc');
        await mobileNavFits(phone, 'sala clara a 320px');
        await contrast(phone, '.footer-start #tx-mess', '.footer-start #tx-mess', 'entrada móvil clara');
        await phone.locator('#xc-theme-toggle').tap(); // light -> dark
        await zoneColor(phone, '#0e1827');
        await phone.locator('#tx-mess').fill('Prueba móvil ' + suffix);
        await phone.locator('.xc-send').tap();
        await phone.locator('.xc-message-text', { hasText: 'Prueba móvil ' + suffix }).first().waitFor({ state: 'visible' });
        for (const [position, width] of [['center', 600], ['left', 120], ['right', 600], ['bottom', 'all']]) {
            await phone.evaluate(async options => {
                window.xcTestNotice = notif({ msg: 'Un aviso largo debe poder leerse completo sin recortes en una pantalla pequeña.',
                    type: 'warning', position: options[0], width: options[1], autohide: 0 });
                await new Promise(resolve => $('#ui_notifIt').promise().done(resolve));
            }, [position, width]);
            await contrast(phone, '#ui_notifIt p', '#ui_notifIt', `aviso móvil ${position}`);
            const notice = await phone.evaluate(() => {
                const box = document.querySelector('#ui_notifIt').getBoundingClientRect();
                const text = document.querySelector('#ui_notifIt p').getBoundingClientRect();
                return { left: box.left, right: box.right, top: box.top, bottom: box.bottom,
                    textTop: text.top, textBottom: text.bottom };
            });
            assert(notice.left >= 0 && notice.right <= 320 && notice.top >= 0 && notice.bottom <= 720,
                `aviso ${position} contenido en pantalla`);
            assert(notice.textTop >= notice.top && notice.textBottom <= notice.bottom, `texto del aviso ${position} sin recortes`);
            if (position === 'center' || position === 'bottom') {
                assert(Math.abs((notice.left + notice.right) / 2 - 160) < 1, `aviso ${position} centrado`);
            }
            await phone.evaluate(() => window.xcTestNotice.destroy());
        }
        const layout = await phone.evaluate(() => {
            const nav = document.querySelector('.navbar').getBoundingClientRect();
            const footer = document.querySelector('.footer-start').getBoundingClientRect();
            const send = document.querySelector('.xc-send').getBoundingClientRect();
            return { nav: nav.height, footerTop: footer.top, sendTop: send.top, sendRight: send.right,
                width: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth };
        });
        assert.strictEqual(Math.round(layout.nav), 52, 'la barra móvil no invade las zonas fijas');
        assert(layout.sendTop >= layout.footerTop && layout.sendRight <= layout.width, 'el envío queda dentro de la pantalla');
        assert(layout.scroll <= layout.width, 'sin desbordamiento horizontal');
        await phone.locator('#view_user_list').tap();
        await phone.waitForFunction(() => parseFloat(getComputedStyle(document.querySelector('.user-list')).left) < 1);
        await openProfile(phone);
        const profile = await phone.locator('#profile_view').boundingBox();
        assert(profile.width <= 320 && profile.x >= 0, 'perfil contenido en pantalla pequeña');
        await phone.locator('#profile_view .back').tap();
        await phone.waitForFunction(() => parseFloat(getComputedStyle(document.querySelector('#profile_view')).right) < -300);
        await phone.locator('#showemojis').tap();
        await phone.locator('.emojis').waitFor({ state: 'visible' });
        const menu = await phone.locator('.emojis').boundingBox();
        assert(menu.x >= 0 && menu.x + menu.width <= 320, 'el menú móvil no se sale de la pantalla');
        assert.deepStrictEqual(mobileErrors, [], 'sin errores JavaScript en la prueba móvil');
        await mobile.close();
        console.log('RESULTADO: temas, mensajes, menús, perfil y panel correctos en escritorio y móvil');
    } finally {
        await browser.close();
    }
}

main().catch(error => { console.error(error.stack || error); process.exitCode = 1; });
