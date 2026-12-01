'use strict';
/*
 * Prueba de la portada real con navegador y base de datos de PRUEBA.
 * Crea un usuario, inicia/cierra sesiones y consulta el gateway: no usar en
 * producción. El registro de la instalación de prueba debe tener reg_mail=0.
 *
 * XC_UI_URL=http://127.0.0.1:8000/chat/ XC_UI_USER=admin XC_UI_PASS=... \
 * XC_BROWSER_EXECUTABLE=/ruta/a/chromium node tests/login_browser_test.js
 */
const assert = require('assert');
const { chromium } = require('playwright-core');

const base = process.env.XC_UI_URL;
const admin = process.env.XC_UI_USER;
const adminPass = process.env.XC_UI_PASS;
if (!base || !admin || !adminPass || !base.endsWith('/')) {
    throw new Error('Defina XC_UI_URL (terminada en /), XC_UI_USER y XC_UI_PASS para una instalación de prueba.');
}
const browserOptions = { headless: true, args: ['--no-sandbox', '--disable-dev-shm-usage'] };
if (process.env.XC_BROWSER_EXECUTABLE) browserOptions.executablePath = process.env.XC_BROWSER_EXECUTABLE;
const asNumber = value => new Intl.NumberFormat('es-ES').format(Number(value));

function command(request) {
    const outer = new URLSearchParams(request.postData() || '');
    return (outer.get('data') || '').split('\r\n').map(line => new URLSearchParams(line).get('act'));
}
async function dismissCookies(page) {
    await page.waitForLoadState('load');
    const button = page.locator('.cc-dismiss');
    if (await button.isVisible().catch(() => false)) await button.click();
}
async function waitForStats(page) {
    await page.locator('#xc-refresh-stats:not([disabled])').waitFor({ state: 'visible', timeout: 25000 });
}
async function logout(page) {
    await page.locator('.opcion1 > a').click();
    await page.locator('.dropdown-user-opcion a[href="javascript:close();"]').click();
    await page.locator('.alertify .ajs-ok:visible').click();
    await page.locator('#xc-landing').waitFor({ state: 'visible', timeout: 15000 });
    // bye puede quedar en cola detrás de una petición de long-polling.
    await page.waitForFunction(() => !cliente.out && Object.keys(cmd.comando).every(key => cmd.comando[key] == null), null, { timeout: 40000 });
}
async function checkViewport(page, width, height) {
    await page.setViewportSize({ width, height });
    // La capa heredada anima algunos tamaños al cambiar el viewport.
    await page.waitForFunction(expected => {
        const nav = document.querySelector('.navbar').getBoundingClientRect();
        return Math.abs(nav.height - expected) < .5 && document.documentElement.scrollWidth <= document.documentElement.clientWidth;
    }, width < 768 ? 64 : 76, { timeout: 3000 });
    const layout = await page.evaluate(() => {
        const box = selector => document.querySelector(selector).getBoundingClientRect().toJSON();
        return {
            width: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth,
            nav: box('.navbar'), brand: box('.navbar-brand'), toggle: box('#xc-theme-toggle'),
            register: box('li.register a'), hero: box('.xc-hero'), card: box('.xc-login-card'),
            community: box('.xc-community'), input: box('#log_us')
        };
    });
    assert(layout.scroll <= layout.width, `${width}px: sin desbordamiento horizontal`);
    for (const key of ['hero', 'card', 'community', 'input']) {
        assert(layout[key].left >= -0.5 && layout[key].right <= width + 0.5, `${width}px: ${key} dentro de la pantalla`);
    }
    assert(layout.brand.right <= layout.toggle.left + 1 && layout.toggle.right <= layout.register.left + 1,
        `${width}px: marca y acciones no se solapan`);
    assert(layout.nav.height === (width < 768 ? 64 : 76), `${width}px: cabecera de invitado`);
}

async function main() {
    const browser = await chromium.launch(browserOptions);
    const nick = 'ui' + Date.now().toString(36);
    const pass = "Prueba'&+%=\\2026";
    try {
        const context = await browser.newContext({ viewport: { width: 1365, height: 900 }, colorScheme: 'dark', reducedMotion: 'reduce' });
        await context.addInitScript(() => localStorage.setItem('xc-theme', 'dark'));
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(base, { waitUntil: 'domcontentloaded' });
        await dismissCookies(page);
        await waitForStats(page);
        assert.match(await page.locator('#xc-community-status').innerText(), /última consulta/);
        const initial = await page.evaluate(() => ({ online: stats.online, total: stats.total, ranking: stats.landing_rating, staff: stats.landing_staff, site: stats.site_name }));
        assert.strictEqual(await page.locator('#xc-online-count').innerText(), asNumber(initial.online));
        assert.strictEqual(await page.locator('#xc-member-count').innerText(), asNumber(initial.total));
        assert.strictEqual(await page.locator('.navbar-brand site').textContent(), initial.site || 'CyberOne');
        if (initial.ranking.length) assert.strictEqual(await page.locator('#xc-ranking .xc-person-name').first().textContent(), initial.ranking[0].nick);
        if (initial.staff.length) assert.strictEqual(await page.locator('#xc-staff .xc-person-name').first().textContent(), initial.staff[0].nick);

        // El ojo cambia el campo, no envía el formulario, y expone su estado.
        await page.locator('#log_passw').fill('visible');
        await page.locator('#xc-password-toggle').click();
        assert.strictEqual(await page.locator('#log_passw').getAttribute('type'), 'text');
        assert.strictEqual(await page.locator('#xc-password-toggle').getAttribute('aria-pressed'), 'true');
        await page.locator('#xc-password-toggle').click();
        assert.strictEqual(await page.locator('#log_passw').getAttribute('type'), 'password');
        assert.strictEqual(await page.locator('#xc-password-toggle').getAttribute('aria-label'), 'Mostrar contraseña');
        await page.locator('#log_passw').fill('');

        // Las listas no interpretan HTML ni cortan nombres con el delimitador antiguo.
        const hostile = '<img src=x onerror="window.xcInjected=1">|Ana';
        await page.evaluate(hostile => window.XCLanding.render({
            site_name: hostile, site_info: 'Comunidad | real', online: 0, total: 4,
            landing_rating: [{ nick: hostile, count: 42 }],
            landing_staff: [{ nick: hostile }, { nick: 'Dos' }, { nick: 'Tres' }, { nick: 'Cuatro' }]
        }), hostile);
        assert.strictEqual(await page.locator('.navbar-brand site').textContent(), hostile);
        assert.strictEqual(await page.locator('#xc-ranking .xc-person-name').textContent(), hostile);
        assert.strictEqual(await page.locator('#xc-ranking img, #xc-staff img').count(), 0);
        assert.strictEqual(await page.evaluate(() => window.xcInjected), undefined);
        assert.strictEqual(await page.locator('#xc-ranking .xc-rank-count').textContent(), '42');
        assert.match(await page.locator('#xc-staff .xc-more').textContent(), /1 más/);
        await page.evaluate(() => window.XCLanding.render({ online: 0, total: 0, landing_rating: [], landing_staff: [] }));
        assert.strictEqual(await page.locator('#xc-online-count').textContent(), '0');
        assert.match(await page.locator('#xc-ranking').textContent(), /Todavía no hay miembros/);
        assert.match(await page.locator('#xc-staff').textContent(), /No hay miembros/);
        await page.locator('#xc-refresh-stats').click();
        await waitForStats(page);
        assert.strictEqual(await page.locator('#xc-member-count').textContent(), asNumber(initial.total));
        assert.strictEqual(await page.locator('.navbar-brand site').textContent(), initial.site || 'CyberOne');
        assert.strictEqual(await page.locator('#xc-ranking .xc-person-name').count(), Math.min(initial.ranking.length, 3));

        for (const [width, height] of [[320, 720], [390, 844], [768, 900], [1024, 768], [1365, 900]]) {
            await checkViewport(page, width, height);
        }
        // El texto largo de la marca debe truncarse, no tapar los controles.
        await page.setViewportSize({ width: 320, height: 720 });
        await page.locator('.navbar-brand site').evaluate(el => { el.textContent = 'Nombre muy largo de una comunidad real'; });
        await checkViewport(page, 320, 720);
        await page.locator('.navbar-brand site').evaluate((el, value) => { el.textContent = value; }, initial.site || 'CyberOne');
        await page.setViewportSize({ width: 1365, height: 900 });

        // Recuperación real con correo inexistente; no se envía ningún correo.
        await page.locator('.xc-forgot a').click();
        await page.locator('#modal-rpassw').waitFor({ state: 'visible' });
        await page.locator('#email_us').fill(nick + '@no-existe.invalid');
        await page.locator('.form_rpass button[type="submit"]').click();
        await page.locator('.form_rpass .alert-danger').waitFor({ state: 'visible' });
        assert.match(await page.locator('.form_rpass .alert-danger').innerText(), /e-mail incorrecto/i);
        assert(await page.locator('.form_rpass button[type="submit"]').isEnabled());
        await page.locator('#modal-rpassw .close').click();
        await page.locator('#modal-rpassw').waitFor({ state: 'hidden' });

        // Registro real de una cuenta única (sólo en instalación aislada).
        await page.locator('.xc-signup a').click();
        await page.locator('#modal-register').waitFor({ state: 'visible' });
        await page.locator('#reg_us').fill(nick);
        await page.locator('#reg_passw').fill(pass);
        await page.locator('#reg_passw_reper').fill(pass);
        await page.locator('#reg_email').fill(nick + '@example.invalid');
        await page.locator('#reg_age').fill('25');
        await page.locator('#reg_sex').selectOption('m');
        await page.locator('.form_signup button[type="submit"]').click();
        await page.locator('.form_signup', { hasText: 'Su registro se ha completado' }).waitFor({ state: 'visible', timeout: 30000 });
        await page.locator('#modal-register .close').click();
        await page.locator('#modal-register').waitFor({ state: 'hidden' });
        await page.locator('#xc-refresh-stats').click();
        await waitForStats(page);
        assert.strictEqual(await page.locator('#xc-member-count').textContent(), asNumber(Number(initial.total) + 1), 'registro incluido en la siguiente consulta');

        // El login modal debe usar sus propios campos, no los de la portada.
        await page.locator('#log_us').fill('otro-usuario');
        await page.evaluate(() => show_login_ac());
        await page.locator('#modal-login').waitFor({ state: 'visible' });
        await page.locator('#modal_log_us').fill(nick);
        await page.locator('#modal_log_passw').fill('incorrecta');
        await page.locator('#modal-login button[type="submit"]').click();
        await page.locator('#error_login_modal').waitFor({ state: 'visible' });
        assert.match(await page.locator('#error_login_modal').innerText(), /incorrecta/i);
        assert(await page.locator('#modal-login button[type="submit"]').isEnabled());
        assert(await page.locator('#error_login').isHidden(), 'el error sólo aparece en el formulario enviado');
        await page.locator('#modal_log_passw').fill(pass);
        await page.locator('#modal-login button[type="submit"]').click();
        await page.locator('#tx-mess').waitFor({ state: 'visible', timeout: 30000 });
        assert(!(await page.locator('body').evaluate(el => el.classList.contains('xc-guest'))));
        await logout(page);
        assert(await page.locator('body').evaluate(el => el.classList.contains('xc-guest')));
        assert.strictEqual(await page.locator('#modal_log_passw').inputValue(), '');
        assert.strictEqual(await page.locator('.xc-login-submit').innerText(), 'Entrar al chat');
        assert(await page.locator('.xc-login-submit').isEnabled());

        // El formulario principal también inicia sesión después de salir.
        await page.locator('#log_us').fill(nick);
        await page.locator('#log_passw').fill(pass);
        await page.locator('#xc-password-toggle').click();
        await page.locator('.xc-login-submit').click();
        await page.locator('#tx-mess').waitFor({ state: 'visible', timeout: 30000 });
        await logout(page);
        assert.strictEqual(await page.locator('#log_passw').inputValue(), '');
        assert.strictEqual(await page.locator('#log_passw').getAttribute('type'), 'password');
        assert.strictEqual(await page.locator('#xc-password-toggle').getAttribute('aria-pressed'), 'false');
        assert.deepStrictEqual(errors, [], 'sin errores JavaScript en la portada');
        await context.close();

        // Si falla la consulta inicial, se puede reintentar y también se
        // conservan los últimos datos si falla una actualización posterior.
        const failureContext = await browser.newContext({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
        const failure = await failureContext.newPage();
        let block = true;
        let blockLogin = false;
        let invalidLogin = false;
        let retryLoginCount = 0;
        await failure.route('**/gateway', route => {
            const actions = command(route.request());
            if ((block && actions.includes('start')) || (blockLogin && actions.includes('login'))) return route.abort('failed');
            if (invalidLogin && actions.includes('login')) return route.fulfill({ json: { errors: 1, exe: [] } });
            if (actions.includes('login')) retryLoginCount = actions.filter(action => action === 'login').length;
            return route.continue();
        });
        await failure.goto(base, { waitUntil: 'domcontentloaded' });
        await dismissCookies(failure);
        await waitForStats(failure);
        assert.match(await failure.locator('#xc-community-status').innerText(), /No se pudieron cargar/);
        assert.strictEqual(await failure.locator('#xc-online-count').textContent(), '—');
        assert.match(await failure.locator('#xc-ranking').innerText(), /no disponibles/i);
        block = false;
        await failure.locator('#xc-refresh-stats').click();
        await waitForStats(failure);
        assert.match(await failure.locator('#xc-community-status').innerText(), /última consulta/);
        const previous = await failure.locator('#xc-member-count').textContent();
        block = true;
        await failure.locator('#xc-refresh-stats').click();
        await waitForStats(failure);
        assert.match(await failure.locator('#xc-community-status').innerText(), /No se pudieron actualizar/);
        assert.strictEqual(await failure.locator('#xc-member-count').textContent(), previous);
        block = false;
        blockLogin = true;
        await failure.locator('#log_us').fill('usuario-equivocado');
        await failure.locator('#log_passw').fill('incorrecta');
        await failure.locator('.xc-login-submit').click();
        await failure.locator('#error_login').waitFor({ state: 'visible' });
        assert.match(await failure.locator('#error_login').innerText(), /No se pudo conectar/);
        assert(await failure.locator('.xc-login-submit').isEnabled(), 'un fallo de red permite reintentar');
        blockLogin = false;
        invalidLogin = true;
        await failure.locator('.xc-login-submit').click();
        await failure.locator('#error_login').waitFor({ state: 'visible' });
        assert.match(await failure.locator('#error_login').innerText(), /No se pudo iniciar sesión/);
        assert(await failure.locator('.xc-login-submit').isEnabled(), 'un error del servidor permite reintentar');
        invalidLogin = false;
        await failure.locator('#log_us').fill(admin);
        await failure.locator('#log_passw').fill(adminPass);
        await failure.locator('.xc-login-submit').click();
        await failure.locator('#tx-mess').waitFor({ state: 'visible', timeout: 30000 });
        assert.strictEqual(retryLoginCount, 1, 'el reintento no reenvía credenciales anteriores');
        await logout(failure);
        await failureContext.close();

        // Si la consulta inicial se queda colgada mientras el login espera,
        // el tiempo límite permite enviarlo sin el latido del chat autenticado.
        const queuedContext = await browser.newContext({ viewport: { width: 1100, height: 800 } });
        // Acelerar el límite real de 15 segundos sólo en esta página de prueba.
        await queuedContext.addInitScript(() => {
            const original = window.setTimeout;
            window.setTimeout = function (fn, delay, ...args) {
                return original(fn, delay === 15000 ? 2000 : delay, ...args);
            };
        });
        const queued = await queuedContext.newPage();
        let releaseStart;
        let startHeldResolve;
        const startHeld = new Promise(resolve => { startHeldResolve = resolve; });
        const release = new Promise(resolve => { releaseStart = resolve; });
        let firstStart = true;
        let queuedLoginSent = false;
        await queued.route('**/gateway', async route => {
            const actions = command(route.request());
            if (firstStart && actions.includes('start')) {
                firstStart = false;
                startHeldResolve();
                await release;
                return route.abort('failed').catch(() => {}); // ya pudo vencer el tiempo límite
            }
            if (actions.includes('login')) queuedLoginSent = true;
            return route.continue();
        });
        await queued.goto(base, { waitUntil: 'domcontentloaded' });
        await startHeld;
        await queued.locator('#log_us').fill(admin);
        await queued.locator('#log_passw').fill(adminPass);
        await queued.locator('.xc-login-submit').click();
        await queued.locator('#tx-mess').waitFor({ state: 'visible', timeout: 30000 });
        releaseStart();
        assert(queuedLoginSent, 'se envía el login en cola después del tiempo límite inicial');
        await logout(queued);
        await queuedContext.close();

        // Salir y volver a entrar con una respuesta anterior en vuelo no debe
        // restaurar su cursor ni repetir el bye después del nuevo signin.
        const raceContext = await browser.newContext({ viewport: { width: 1100, height: 800 }, reducedMotion: 'reduce' });
        const race = await raceContext.newPage();
        let holdPoll = false;
        let pollStartedResolve;
        const pollStarted = new Promise(resolve => { pollStartedResolve = resolve; });
        await race.route('**/gateway', route => {
            const post = new URLSearchParams(route.request().postData() || '');
            if (holdPoll && post.get('lp') === '1') {
                holdPoll = false;
                pollStartedResolve({ route, cursor: Number(post.get('svr')) });
                return;
            }
            return route.continue();
        });
        await race.goto(base, { waitUntil: 'domcontentloaded' });
        await dismissCookies(race);
        await race.locator('#log_us').fill(admin);
        await race.locator('#log_passw').fill(adminPass);
        await race.locator('.xc-login-submit').click();
        await race.locator('#tx-mess').waitFor({ state: 'visible', timeout: 30000 });
        await race.evaluate(() => cliente.endcheck());
        // Drenar las consultas que signin añade a la cola antes de retener
        // una petición vacía de long-polling.
        await race.waitForFunction(() => {
            if (cliente.out || evaluate.runnow) return false;
            if (Object.values(cmd.comando).some(Boolean)) { cmd.send(); return false; }
            return true;
        }, null, { timeout: 15000 });
        const previousCursor = await race.evaluate(() => cliente.server);
        assert(previousCursor > 1, 'la primera sesión tiene cursor');
        holdPoll = true;
        await race.evaluate(() => { cliente.server--; cmd.send(); });
        const poll = await pollStarted;
        assert.strictEqual(poll.cursor, previousCursor - 1);
        await race.locator('.opcion1 > a').click();
        await race.locator('.dropdown-user-opcion a[href="javascript:close();"]').click();
        await race.locator('.alertify .ajs-ok:visible').click();
        await race.locator('#xc-landing').waitFor({ state: 'visible' });
        await race.locator('#log_us').fill(admin);
        await race.locator('#log_passw').fill(adminPass);
        const reloginResponse = race.waitForResponse(response => {
            const actions = command(response.request());
            return response.url().includes('/gateway') && actions.includes('bye') && actions.includes('login');
        }, { timeout: 30000 });
        await race.locator('.xc-login-submit').click();
        await poll.route.fulfill({ json: { svr: previousCursor, exe: [] } });
        const relogin = await reloginResponse;
        assert.strictEqual(new URLSearchParams(relogin.request().postData()).get('svr'), '0', 'el cursor anterior no vuelve tras salir');
        const reloginBody = await relogin.json();
        assert.strictEqual(reloginBody.exe.filter(action => action.startsWith('bye|')).length, 1, 'bye no se reproduce tras signin');
        await race.waitForFunction(() => start === 1 && cliente.server > 0 && $('#tx-mess').is(':visible'), null, { timeout: 15000 });
        await logout(race);
        await raceContext.close();

        // La ruta alternativa sigue funcionando si el servidor no reescribe /gateway.
        const fallbackContext = await browser.newContext({ viewport: { width: 1024, height: 768 } });
        const fallback = await fallbackContext.newPage();
        let first = true;
        await fallback.route('**/gateway', route => {
            if (first && !route.request().url().includes('/index.php/gateway')) {
                first = false;
                return route.fulfill({ status: 404, body: 'sin rewrite' });
            }
            return route.continue();
        });
        await fallback.goto(base, { waitUntil: 'domcontentloaded' });
        await dismissCookies(fallback);
        await waitForStats(fallback);
        assert.strictEqual(await fallback.evaluate(() => XC_ROUTE_MODE), 'fallback');
        assert.match(await fallback.locator('#xc-community-status').innerText(), /última consulta/);
        await fallback.locator('#xc-refresh-stats').click();
        await waitForStats(fallback);
        assert.match(await fallback.locator('#xc-community-status').innerText(), /última consulta/);
        await fallback.locator('#log_us').fill(admin);
        await fallback.locator('#log_passw').fill(adminPass);
        await fallback.locator('.xc-login-submit').click();
        await fallback.locator('#tx-mess').waitFor({ state: 'visible', timeout: 30000 });
        await logout(fallback);
        await fallbackContext.close();

        // Un login enviado antes de que termine start no se queda en la cola.
        const quickContext = await browser.newContext({ viewport: { width: 320, height: 720 }, isMobile: true, hasTouch: true, reducedMotion: 'reduce' });
        const quick = await quickContext.newPage();
        let delayed = false;
        await quick.route('**/gateway', async route => {
            if (!delayed && command(route.request()).includes('start')) {
                delayed = true;
                await new Promise(resolve => setTimeout(resolve, 2000));
            }
            await route.continue();
        });
        await quick.goto(base, { waitUntil: 'domcontentloaded' });
        await quick.waitForFunction(() => cliente.out === true);
        await dismissCookies(quick);
        await quick.locator('#log_us').fill(admin);
        await quick.locator('#log_passw').fill(adminPass);
        await quick.locator('.xc-login-submit').tap();
        await quick.locator('#tx-mess').waitFor({ state: 'visible', timeout: 30000 });
        assert(delayed, 'start se retrasó para ejercer la cola');
        await logout(quick);
        assert(await quick.locator('.navbar-brand').isVisible(), 'la marca vuelve al salir en móvil');
        await checkViewport(quick, 320, 720);
        await quickContext.close();
        console.log('RESULTADO: portada, datos reales y vacíos, error de recuperación, registro sin correo, accesos, salida y móvil correctos');
    } finally {
        await browser.close();
    }
}
main().catch(error => { console.error(error.stack || error); process.exitCode = 1; });
