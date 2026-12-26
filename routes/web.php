<?php

use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CatalogController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\InfoController;
use App\Http\Controllers\Store\VipController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Loja pública
|--------------------------------------------------------------------------
| As rotas do Painel Administrativo ficam em routes/admin.php.
*/

Route::get('/', HomeController::class)->name('home');
Route::get('/produtos', [CatalogController::class, 'index'])->name('products.index');
Route::get('/produtos/{slug}', [CatalogController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('products.show');
Route::get('/vip', VipController::class)->name('vip');
Route::get('/informacoes', InfoController::class)->name('info');

// Carrinho (guardado na sessão do visitante)
Route::get('/carrinho', [CartController::class, 'show'])->name('cart.show');
Route::post('/carrinho', [CartController::class, 'add'])->middleware('throttle:cart')->name('cart.add');
Route::patch('/carrinho/{slug}', [CartController::class, 'update'])->where('slug', '[a-z0-9-]+')->middleware('throttle:cart')->name('cart.update');
Route::delete('/carrinho/{slug}', [CartController::class, 'destroy'])->where('slug', '[a-z0-9-]+')->middleware('throttle:cart')->name('cart.remove');

// Finalização do pedido (dados do jogador) e pagamento via Pix (Mercado Pago)
Route::get('/finalizar', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/finalizar', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
Route::get('/pedido/{code}', [CheckoutController::class, 'order'])->where('code', 'DTR-[A-Z0-9]{6}')->name('orders.show');
Route::get('/pedido/{code}/situacao', [CheckoutController::class, 'status'])->where('code', 'DTR-[A-Z0-9]{6}')->middleware('throttle:60,1')->name('orders.status');
Route::post('/pedido/{code}/pix', [CheckoutController::class, 'regeneratePix'])->where('code', 'DTR-[A-Z0-9]{6}')->middleware('throttle:5,10')->name('orders.pix');
