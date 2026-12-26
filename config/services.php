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
    | Mercado Pago — Pix (API de Orders). Credenciais SOMENTE no .env do servidor.
    | Sem MP_ACCESS_TOKEN, a loja registra pedidos como "Aguardando pagamento" sem gerar Pix.
    | Veja docs/PAGAMENTOS.md.
    */
    'mercadopago' => [
        'access_token' => env('MP_ACCESS_TOKEN', ''),
        'webhook_secret' => env('MP_WEBHOOK_SECRET'),
        // Validade do Pix em minutos (mínimo do Mercado Pago: 30).
        'pix_expiration' => (int) env('MP_PIX_EXPIRATION', 30),
        'base_url' => env('MP_BASE_URL', 'https://api.mercadopago.com'),
        'timeout' => (int) env('MP_TIMEOUT', 10),
    ],

];
