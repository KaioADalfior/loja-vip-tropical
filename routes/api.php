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

// Entrega automática no servidor FiveM (recurso tropical_lojavip). Token Bearer + IP opcional.
// Veja docs/ENTREGA-FIVEM.md.
Route::prefix('fivem')->middleware(['throttle:fivem', \App\Http\Middleware\AuthenticateFivemServer::class])->name('api.fivem.')->group(function () {
    Route::get('/entregas', [\App\Http\Controllers\Api\Fivem\DeliveryApiController::class, 'index'])->name('deliveries');
    Route::post('/entregas/{delivery}/iniciar', [\App\Http\Controllers\Api\Fivem\DeliveryApiController::class, 'start'])
        ->whereNumber('delivery')->name('deliveries.start');
    Route::post('/entregas/{delivery}/resultado', [\App\Http\Controllers\Api\Fivem\DeliveryApiController::class, 'result'])
        ->whereNumber('delivery')->name('deliveries.result');
});

// Aviso de pagamento da InfinitePay (recargas). Cada recarga tem um endereço assinado; o pagamento
// é sempre conferido na API da InfinitePay. Sem cookies/CSRF.
Route::post('/webhooks/infinitepay/{code}/{token}', \App\Http\Controllers\Webhooks\InfinitePayWebhookController::class)
    ->where(['code' => 'REC-[A-Z0-9]{6}', 'token' => '[a-f0-9]{40}'])
    ->middleware('throttle:120,1')
    ->name('webhooks.infinitepay');
