import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const backend = process.env.FSMP_BACKEND_URL || 'http://127.0.0.1:8000';
const publicOrigin = process.env.FSMP_BROWSER_ORIGIN || 'https://preview.arena.test';
const forwardedHost = process.env.FSMP_FORWARDED_HOST || `8000-${process.env.E2B_SANDBOX_ID || 'test-sandbox'}.e2b.app`;
const browser = await chromium.launch({ headless: true, executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox', '--disable-dev-shm-usage'] });
const results = [];

for (const [panel, email] of [['admin', 'admin@example.test'], ['portal', 'manager@example.test']]) {
    const redirects = panel === 'admin' ? [['/', '/admin'], ['/admin', '/admin/login']] : [['/portal', '/portal/login']];
    for (const [from, to] of redirects) {
        const response = await fetch(`${backend}${from}`, { headers: { 'x-forwarded-host': forwardedHost, 'x-forwarded-proto': 'https', 'x-forwarded-port': '443' }, redirect: 'manual' });
        assert.equal(response.status, 302); assert.equal(response.headers.get('location'), to, 'guest redirect stays on the browser origin');
    }
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    const assets = new Set(); const failures = []; const external = []; const updates = [];
    page.on('pageerror', error => failures.push(error.message));
    page.on('requestfailed', request => failures.push(`${request.url()}: ${request.failure()?.errorText}`));
    await page.route('**/*', async route => {
        const request = route.request(); const url = new URL(request.url());
        if (url.origin !== publicOrigin) { external.push(request.url()); await route.abort(); return; }
        const headers = await request.allHeaders();
        delete headers.host; delete headers['content-length']; delete headers.connection;
        headers['x-forwarded-host'] = forwardedHost; headers['x-forwarded-proto'] = 'https'; headers['x-forwarded-port'] = '443';
        const response = await fetch(`${backend}${url.pathname}${url.search}`, { method: request.method(), headers, body: request.postDataBuffer() || undefined, redirect: 'manual' });
        const cookies = response.headers.getSetCookie?.() || [];
        if (cookies.length) {
            const parsed = cookies.map(value => { const [pair] = value.split(';'); const index = pair.indexOf('='); return { name: pair.slice(0, index), value: pair.slice(index + 1), domain: new URL(publicOrigin).hostname, path: '/', secure: publicOrigin.startsWith('https:'), sameSite: 'Lax' }; });
            await context.addCookies(parsed);
        }
        const responseHeaders = Object.fromEntries(response.headers.entries());
        for (const name of ['set-cookie', 'content-length', 'transfer-encoding', 'connection', 'content-encoding']) delete responseHeaders[name];
        const body = Buffer.from(await response.arrayBuffer());
        if (url.pathname.startsWith('/build/assets/') || url.pathname.startsWith('/js/filament/') || /\/livewire-[a-f0-9]+\/livewire\.js/.test(url.pathname)) {
            assets.add(`${url.pathname} ${response.status} ${response.headers.get('content-type')}`);
            if (response.status !== 200) failures.push(`${url.pathname}: ${response.status}`);
        }
        if (/\/livewire-[a-f0-9]+\/update$/.test(url.pathname)) {
            if (response.status !== 200) failures.push(`${url.pathname}: ${response.status}`);
            if (response.headers.get('content-type')?.includes('application/json')) {
                const data = JSON.parse(body.toString());
                updates.push(...(data.components || []).map(component => component.effects?.redirect).filter(Boolean));
            }
        }
        await route.fulfill({ status: response.status, headers: responseHeaders, body });
    });
    await page.goto(`${publicOrigin}/${panel}/login`, { waitUntil: 'networkidle' });
    assert.equal(new URL(page.url()).pathname, `/${panel}/login`, 'guest redirect reaches the correct login');
    const styles = await page.evaluate(() => ({
        font: getComputedStyle(document.body).fontFamily,
        loaded: [...document.styleSheets].some(sheet => sheet.href?.includes('/build/assets/')),
        bodyColor: getComputedStyle(document.body).backgroundColor,
        buttonColor: getComputedStyle(document.querySelector('button[type=submit]')).backgroundColor,
        buttonRadius: getComputedStyle(document.querySelector('button[type=submit]')).borderRadius,
        update: document.querySelector('script[data-update-uri]')?.getAttribute('data-update-uri'),
        livewire: Boolean(window.Livewire),
    }));
    assert.ok(styles.loaded, 'compiled panel CSS is loaded'); assert.match(styles.font, /Inter/);
    assert.notEqual(styles.bodyColor, 'rgba(0, 0, 0, 0)', 'page background styling is applied');
    assert.notEqual(styles.buttonColor, 'rgba(0, 0, 0, 0)', 'login button styling is applied');
    assert.notEqual(styles.buttonRadius, '0px', 'login button styling is applied');
    assert.ok(styles.livewire, 'Livewire loaded'); assert.match(styles.update, /^\/livewire-[a-f0-9]+\/update$/);
    await page.locator('input[type=email]').fill(email);
    await page.locator('input[autocomplete="current-password"]').fill('password');
    await page.locator('button[type=submit]').click();
    await page.waitForURL(url => url.pathname === `/${panel}` || url.pathname === `/${panel}/`, { timeout: 20000 });
    await page.waitForLoadState('networkidle');
    assert.equal(await page.locator('body').innerText().then(text => /Server Error|Internal Server Error|Something went wrong/i.test(text)), false);
    assert.deepEqual(external, [], 'no asset or update request may leave the browser preview origin'); assert.deepEqual(failures, []);
    assert.ok(updates.includes(`/${panel}`), 'Livewire login returns a same-origin redirect');
    results.push({ panel, origin: publicOrigin, assets: [...assets], css: styles.loaded, livewire: styles.livewire, login: 'passed' });
    await context.close();
}
await browser.close();
console.log(JSON.stringify(results, null, 2));
