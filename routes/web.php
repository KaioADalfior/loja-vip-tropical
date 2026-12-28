<?php

use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CatalogController;
use App\Http\Controllers\Store\AccountController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\DiscordLoginController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\TopupController;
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

// Conta do jogador: login SOMENTE com o Discord
Route::get('/entrar', [DiscordLoginController::class, 'redirect'])->middleware('throttle:20,1')->name('auth.discord');
Route::get('/entrar/discord/retorno', [DiscordLoginController::class, 'callback'])->middleware('throttle:20,1')->name('auth.discord.callback');
Route::post('/sair', [DiscordLoginController::class, 'logout'])->name('auth.logout');

// Endereço antigo da página de recarga (agora "Doar").
Route::permanentRedirect('/creditos', '/doar');

// Volta da InfinitePay depois de pagar uma doação (endereço assinado; confere o pagamento na API).
// Os endereços /creditos/recarga/... continuam iguais: links de pagamento já criados seguem funcionando.
Route::get('/creditos/recarga/{code}/retorno/{token}', [TopupController::class, 'paymentReturn'])
    ->where(['code' => 'REC-[A-Z0-9]{6}', 'token' => '[a-f0-9]{40}'])->middleware('throttle:30,1')->name('topups.return');

Route::middleware(['auth:customer', 'customer.active'])->group(function () {
    Route::get('/minha-conta', [AccountController::class, 'show'])->name('account.show');
    Route::put('/minha-conta/dados', [AccountController::class, 'updateProfile'])->middleware('throttle:10,1')->name('account.profile');

    // Doações pela InfinitePay (Pix ou cartão) que viram Tropical Points. A doação é criada pelo componente Livewire.
    Route::get('/doar', [TopupController::class, 'index'])->name('topups.index');
    Route::get('/creditos/recarga/{code}', [TopupController::class, 'show'])->where('code', 'REC-[A-Z0-9]{6}')->name('topups.show');
    Route::post('/creditos/recarga/{code}/pagamento', [TopupController::class, 'regenerateLink'])
        ->where('code', 'REC-[A-Z0-9]{6}')->middleware('throttle:5,10')->name('topups.payment-link');

    // Finalização: compra paga com créditos (o pedido já nasce "Pago").
    Route::get('/finalizar', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/finalizar', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
    Route::post('/finalizar/cupom', [CheckoutController::class, 'applyCoupon'])->middleware('throttle:cart')->name('checkout.coupon.apply');
    Route::post('/finalizar/cupom/remover', [CheckoutController::class, 'removeCoupon'])->middleware('throttle:cart')->name('checkout.coupon.remove');
});

Route::get('/pedido/{code}', [CheckoutController::class, 'order'])->where('code', 'DTR-[A-Z0-9]{6}')->name('orders.show');
