import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: {
                app: 'resources/css/app.css',
                'admin-theme': 'resources/css/filament/admin/theme.css',
                'portal-theme': 'resources/css/filament/portal/theme.css',
            },
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: '0.0.0.0',
        allowedHosts: true,
    },
});
