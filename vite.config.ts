import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';

// Ports on the host. Inside the container Vite always listens on 5173.
const appPort = process.env.APP_PORT ?? '18473';
const vitePort = Number(process.env.VITE_PORT ?? 15473);

export default defineConfig({
    plugins: [
        laravel({ input: ['resources/js/app.ts'], refresh: true }),
        tailwindcss(),
        vue({ template: { transformAssetUrls: { base: null, includeAbsolute: false } } }),
    ],
    resolve: { alias: { '@': '/app/resources/js' } },
    server: {
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        origin: `http://localhost:${vitePort}`,
        cors: { origin: [`http://localhost:${appPort}`, `http://127.0.0.1:${appPort}`] },
        hmr: { host: 'localhost', clientPort: vitePort },
        watch: { ignored: ['**/storage/**', '**/vendor/**', '**/.clean-start/**'] },
    },
});
