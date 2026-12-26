<?php

use App\Http\Controllers\Api\V1\CatalogApiController;
use App\Http\Controllers\Api\V1\VipApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API pública v1 — SOMENTE LEITURA
|--------------------------------------------------------------------------
| Prefixo: /api/v1. Limite: 60 requisições por minuto por IP.
| Nenhum dado sensível (webhooks, administradores, logs) é exposto aqui.
*/

Route::prefix('v1')->middleware('throttle:api-public')->name('api.v1.')->group(function () {
    Route::get('/categories', [CatalogApiController::class, 'categories'])->name('categories');
    Route::get('/products', [CatalogApiController::class, 'products'])->name('products');
    Route::get('/products/{slug}', [CatalogApiController::class, 'product'])
        ->where('slug', '[a-z0-9-]+')->name('products.show');
    Route::get('/vip/plans', [VipApiController::class, 'plans'])->name('vip.plans');
});

// Notificações do Mercado Pago (Pix). Assinatura conferida no controller; sem cookies/CSRF.
Route::post('/webhooks/mercadopago', \App\Http\Controllers\Webhooks\MercadoPagoWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhooks.mercadopago');
