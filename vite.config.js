import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            // Loja pública e painel administrativo com arquivos separados:
            // nenhum código do painel é enviado para quem visita a loja.
            input: [
                'resources/css/store.css',
                'resources/js/store.js',
                'resources/css/admin.css',
                'resources/js/admin.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        // IPv4 fixo: no Windows, "localhost" vira [::1] (IPv6), endereço que a política de
        // segurança (CSP) não aceita, o que bloqueava o CSS/JS durante o "composer dev".
        host: '127.0.0.1',
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
