import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { google } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/filament/admin/theme.css'],
            refresh: true,
            // Downloaded at build time and served from this site. Google's files are variable fonts: one WOFF2 for all weights.
            fonts: [
                google('Fraunces', { weights: [300, 400, 500, 600], styles: ['normal', 'italic'], fallbacks: ['Georgia', 'serif'], preload: [{ weight: 400, style: 'normal' }] }),
                google('Inter', { weights: [400, 500, 600, 700], fallbacks: ['ui-sans-serif', 'system-ui', 'sans-serif'], preload: [{ weight: 400 }] }),
                google('JetBrains Mono', { weights: [400, 500], fallbacks: ['ui-monospace', 'monospace'], preload: false }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
