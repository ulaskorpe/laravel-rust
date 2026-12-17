import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';
import Components from 'unplugin-vue-components/vite';
import { PrimeVueResolver } from '@primevue/auto-import-resolver';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/main.js'],
            refresh: true,
        }),
        vue({
            template: {
                // Let Vite serve assets from the Laravel public/ dir, don't rewrite absolute URLs
                transformAssetUrls: { base: null, includeAbsolute: false },
            },
        }),
        tailwindcss(),
        // Auto-import every PrimeVue component used in templates (no manual imports needed)
        Components({
            dirs: [], // only the PrimeVue resolver, local components are imported explicitly (as in Sakai)
            resolvers: [PrimeVueResolver()],
        }),
    ],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
    },
    css: {
        preprocessorOptions: {
            scss: { api: 'modern-compiler' },
        },
    },
    server: {
        // Dev server runs on the host. Docker must not publish 5173, or this bind fails.
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        hmr: { host: 'localhost', clientPort: 5173 },
        cors: true,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
