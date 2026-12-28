import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.ts'],
            refresh: true,
        }),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
    },
    build: {
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules/leaflet')) {
                        return 'vendor-leaflet';
                    }
                    if (id.includes('node_modules/lucide-vue-next')) {
                        return 'vendor-icons';
                    }
                    if (
                        id.includes('node_modules/vue/') ||
                        id.includes('node_modules/@inertiajs/') ||
                        id.includes('node_modules/vue-i18n/') ||
                        id.includes('node_modules/locale-flow/') ||
                        id.includes('node_modules/theme-flow/')
                    ) {
                        return 'vendor-vue';
                    }
                    return undefined;
                },
            },
        },
    },
});
