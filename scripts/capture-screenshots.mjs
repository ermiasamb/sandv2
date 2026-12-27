import { chromium } from 'playwright';
import { mkdir, writeFile } from 'node:fs/promises';

const base = process.env.FSMP_BASE_URL || 'http://127.0.0.1:8000';
const output = process.env.FSMP_SCREENSHOT_DIR || 'docs/screenshots';
const widths = [1440, 1366, 1024, 768, 390];
const browser = await chromium.launch({
    headless: true,
    executablePath: process.env.CHROMIUM_PATH || undefined,
    args: ['--no-sandbox', '--disable-dev-shm-usage'],
});
await mkdir(output, { recursive: true });

async function login(page, panel, email, beforeLogin) {
    await page.goto(`${base}/${panel}/login`, { waitUntil: 'networkidle' });
    if (beforeLogin) await beforeLogin();
    await page.locator('input[type=email]').fill(email);
    await page.locator('input[autocomplete="current-password"]').fill('password');
    await page.locator('button[type=submit]').click();
    await page.waitForURL((url) => url.pathname === `/${panel}` || url.pathname === `/${panel}/`, { timeout: 20000 });
    await page.waitForLoadState('networkidle');
}

const report = [];
const sessions = new Map();
async function capture(page, panel, screen, width) {
    await page.waitForTimeout(300);
    const path = `${output}/${panel}-${screen}-${width}.png`;
    await page.screenshot({ path, fullPage: true });
    const metrics = await page.evaluate(() => ({
        title: document.title,
        viewport: window.innerWidth,
        documentWidth: document.documentElement.scrollWidth,
        rowHeight: document.querySelector('.fi-ta-cell')?.getBoundingClientRect().height ?? null,
        font: getComputedStyle(document.body).fontFamily,
    }));
    report.push({ panel, screen, width, path, ...metrics, errors: [...sessions.get(panel).errors], failedResponses: [...sessions.get(panel).failedResponses] });
}
for (const width of widths) {
    for (const panel of ['admin', 'portal']) {
        if (!sessions.has(panel)) {
            const context = await browser.newContext({ viewport: { width, height: 900 }, deviceScaleFactor: 1 });
            const page = await context.newPage();
            const errors = [];
            const failedResponses = [];
            page.on('pageerror', (error) => errors.push(error.message));
            page.on('response', (response) => { if (response.status() >= 400) failedResponses.push(`${response.status()} ${response.url()}`); });
            sessions.set(panel, { context, page, errors, failedResponses });
            await login(page, panel, panel === 'admin' ? 'admin@example.test' : 'manager@example.test', () => capture(page, panel, 'login', width));
        }
        const { page } = sessions.get(panel);
        await page.setViewportSize({ width, height: 900 });
        for (const screen of ['dashboard', 'assets']) {
            await page.goto(`${base}/${panel}${screen === 'assets' ? '/assets' : ''}`, { waitUntil: 'networkidle' });
            await capture(page, panel, screen, width);
        }
    }
}
for (const { context } of sessions.values()) await context.close();
await browser.close();
await writeFile(`${output}/metrics.json`, `${JSON.stringify(report, null, 2)}\n`);
console.log(JSON.stringify(report, null, 2));
if (report.some((entry) => entry.errors.length || entry.failedResponses.length)) process.exitCode = 1;
