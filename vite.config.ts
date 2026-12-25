import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';

// Ports on the host. Inside the container Vite always listens on 5173, behind the HTTPS proxy.
const host = 'woordbank.local';
const appPort = process.env.APP_PORT ?? '443';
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
        allowedHosts: [host],
        origin: `https://${host}:${vitePort}`,
        cors: { origin: `https://${host}${appPort === '443' ? '' : `:${appPort}`}` },
        hmr: { protocol: 'wss', host, clientPort: vitePort },
        watch: { ignored: ['**/storage/**', '**/vendor/**', '**/.clean-start/**'] },
    },
});
