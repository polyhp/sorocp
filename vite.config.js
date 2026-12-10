import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/pages/admin-shell.js',
                'resources/js/pages/live-search.js',
                'resources/js/pages/document-viewer.js',
                'resources/js/pages/dossier-show.js',
                'resources/js/pages/visite-offline.js',
                'resources/js/pages/validation-map.js',
                'resources/js/pages/notifications-sse.js',
                'resources/js/pages/guest-scroll.js',
                'resources/js/components/location-picker.js',
                'resources/js/components/image-compressor.js',
                'resources/js/components/signature-pad.js',
            ],
            refresh: true,
        }),
    ],
server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    cors: true,
    hmr: { host: '192.168.1.72 ' },
},
});