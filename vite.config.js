import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // Loja: Tailwind (app.css + app.js). Painel: admin.css + admin.js, arquivos separados:
            // nenhum código administrativo é enviado para quem visita a loja.
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/admin.css', 'resources/js/admin.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        rolldownOptions: {
            // Desliga só o aviso informativo "[PLUGIN_TIMINGS]" (tempo gasto pelo Tailwind no build).
            // Ele não é erro e não muda o resultado do build.
            checks: { bundlerTimings: false },
        },
    },
    server: {
        // IPv4 fixo: no Windows, "localhost" vira [::1] (IPv6), endereço que a política de
        // segurança (CSP) não aceita, o que bloqueava o CSS/JS durante o "composer dev".
        host: '127.0.0.1',
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
