<?php

/*
|--------------------------------------------------------------------------
| Configurações da Loja TROPICAL ROLEPLAY
|--------------------------------------------------------------------------
|
| Valores padrão da loja pública. A partir da Etapa 6, estes valores
| poderão ser sobrescritos pelo Painel Administrativo (tabela "settings").
| Sempre leia estes dados através de App\Services\Settings\StoreSettings,
| nunca diretamente por config(), para que a troca seja transparente.
|
*/

return [

    'name' => env('STORE_NAME', 'TROPICAL ROLEPLAY'),

    // Texto do rodapé (e descrição da loja nos buscadores). Editável no painel.
    'short_description' => 'Conheça a nossa loja! Aqui você nos ajuda a manter o servidor online e ainda recebe benefícios em troca!',

    // Nome curto exibido ao lado da logo, no topo da loja.
    'short_name' => env('STORE_SHORT_NAME', 'TROPICAL'),

    // Caminho relativo à pasta public/
    'logo' => 'images/brand/logo-tropical.webp',
    'logo_fallback' => 'images/brand/logo-tropical.png',

    'discord_url' => env('STORE_DISCORD_URL', 'https://discord.gg/N5zBf9FB'),

    // Perfil do Instagram (opcional), exibido no cartão "Entre em contato". Editável no painel.
    'instagram_url' => env('STORE_INSTAGRAM_URL'),

    'hero_tagline' => 'O sol se põe. A cidade acorda.',

    'hero_subtitle' => 'VIPs, veículos, propriedades e personalização para quem quer viver o melhor do Roleplay na Tropical.',

    // Banner principal (caminhos relativos a public/). Editável no painel na Etapa 7.
    'hero_image' => 'images/banners/hero-praia-2560.webp',
    'hero_image_small' => 'images/banners/hero-praia-1440.webp',
    'hero_image_fallback' => 'images/banners/hero-praia-1440.jpg',

    // Obrigatório pelas regras da Cfx.re. Deixe vazio até ser definido.
    'contact_email' => env('STORE_CONTACT_EMAIL'),

    'currency' => 'BRL',

    // Endereço do painel administrativo (ex.: /painel). Altere no .env para dificultar varreduras.
    'admin_path' => trim((string) env('ADMIN_PATH', 'painel'), '/'),

    // O modo demonstrativo é automático: fica ativo enquanto a InfinitePay estiver desligada
    // (INFINITEPAY_ENABLED=false ou sem INFINITEPAY_HANDLE). Veja StoreSettings::isDemo().

    /*
    | Entrega automática no servidor FiveM (recurso tropical_lojavip). O servidor busca as entregas
    | em /api/fivem/entregas com o token abaixo. Token vazio = API desligada. Veja docs/ENTREGA-FIVEM.md.
    */
    'fivem' => [
        // Gere com: php -r "echo bin2hex(random_bytes(32));"  (mínimo 32 caracteres)
        'token' => (string) env('FIVEM_DELIVERY_TOKEN', ''),
        // IPs do servidor do jogo, separados por vírgula. Vazio = qualquer IP (o token continua obrigatório).
        'allowed_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('FIVEM_ALLOWED_IPS', ''))))),
        // Entrega "em andamento" sem resposta do servidor por este tempo volta a ser oferecida.
        'processing_timeout_minutes' => (int) env('FIVEM_PROCESSING_TIMEOUT', 5),
    ],

];
