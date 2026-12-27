import { readFile, stat } from 'node:fs/promises';

const manifest = JSON.parse(await readFile(new URL('../public/build/manifest.json', import.meta.url), 'utf8'));
const files = new Set();

for (const panel of ['admin', 'portal']) {
    const key = `resources/css/filament/${panel}/theme.css`;
    const entry = manifest[key];

    if (!entry || entry.isEntry !== true || entry.src !== key || !entry.file?.endsWith('.css')) {
        throw new Error(`Missing or invalid Vite entry for ${panel}: ${key}`);
    }

    if (files.has(entry.file)) throw new Error(`Panels must have distinct theme output: ${entry.file}`);
    files.add(entry.file);

    const asset = new URL(`../public/build/${entry.file}`, import.meta.url);
    if ((await stat(asset)).size === 0) throw new Error(`Empty ${panel} theme: ${entry.file}`);
}

console.log('Vite manifest: admin and portal themes are distinct, nonempty entries.');
