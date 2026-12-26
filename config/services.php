<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    | Discord — logs da loja via webhooks. As URLs ficam APENAS no servidor (.env / banco
    | criptografado) e nunca são enviadas ao navegador. Veja docs/DISCORD.md.
    */
    'discord' => [
        'enabled' => (bool) env('DISCORD_LOGS_ENABLED', true),

        // Os três webhooks (pedido realizado, cancelado e pago) são cadastrados em Painel → Webhooks,
        // criptografados no banco. Aqui ficam apenas as opções de envio.

        // false = envia logo após responder a página (não precisa de fila rodando).
        // true  = usa a fila do Laravel (requer "php artisan queue:work").
        'queue' => (bool) env('DISCORD_QUEUE', false),

        'timeout' => (int) env('DISCORD_TIMEOUT', 5),

        'username' => env('DISCORD_BOT_NAME', 'TROPICAL ROLEPLAY · Pedidos'),
    ],

    /*
    | Login dos jogadores com o Discord (OAuth2). Crie um aplicativo em
    | https://discord.com/developers/applications → OAuth2 e cadastre o endereço de retorno
    | {APP_URL}/entrar/discord/retorno. O segredo fica SOMENTE no .env do servidor.
    */
    'discord_oauth' => [
        'client_id' => env('DISCORD_CLIENT_ID', ''),
        'client_secret' => env('DISCORD_CLIENT_SECRET', ''),
        'api_url' => env('DISCORD_API_URL', 'https://discord.com/api/v10'),
        'authorize_url' => env('DISCORD_AUTHORIZE_URL', 'https://discord.com/oauth2/authorize'),
    ],

    /*
    | InfinitePay — Checkout Integrado (Pix ou cartão em até 12x, na página da InfinitePay), usado
    | nas RECARGAS de créditos. Desligado por padrão: enquanto INFINITEPAY_ENABLED=false, não é
    | possível recarregar e nada é cobrado. Veja docs/PAGAMENTOS.md.
    */
    'infinitepay' => [
        'enabled' => (bool) env('INFINITEPAY_ENABLED', false),
        // InfiniteTag da conta, sem o "$" (ex.: $tropicalrp → tropicalrp).
        'handle' => env('INFINITEPAY_HANDLE', ''),
        // Opcional (começa com "inchk_"). SOMENTE no .env do servidor.
        'api_key' => env('INFINITEPAY_API_KEY'),
        // Endereço público HTTPS para a InfinitePay avisar os pagamentos. Vazio = usa o APP_URL.
        // No computador local, use o endereço de um túnel (ex.: https://xxxx.trycloudflare.com).
        'public_url' => env('INFINITEPAY_PUBLIC_URL'),
        // Depois de quantas horas sem pagamento a recarga é cancelada.
        'expiration_hours' => (int) env('INFINITEPAY_EXPIRATION_HOURS', 24),
        'base_url' => env('INFINITEPAY_BASE_URL', 'https://api.checkout.infinitepay.io'),
        'timeout' => (int) env('INFINITEPAY_TIMEOUT', 10),
    ],

];
