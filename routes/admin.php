<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CreditSettingsController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PasswordController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\TopupController;
use App\Http\Controllers\Admin\VipPlanController;
use App\Http\Controllers\Admin\WebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Painel Administrativo
|--------------------------------------------------------------------------
| Prefixo: /{ADMIN_PATH} (padrão: /painel) · Nomes: admin.*
| Registrado em bootstrap/app.php com cabeçalhos de segurança próprios.
*/

Route::middleware('guest:admin')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth:admin', 'admin.active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Início: todos entram; cada quadro só aparece para quem tem a área.
    Route::get('/', DashboardController::class)->name('dashboard');

    // Minha senha: qualquer usuário do painel.
    Route::get('/minha-senha', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/minha-senha', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');

    // Equipe: usuários do painel e o que cada um acessa (somente Dono, não delegável).
    Route::middleware('can:manage-team')->group(function () {
        Route::resource('equipe', TeamController::class)->except(['show', 'destroy'])
            ->parameters(['equipe' => 'member'])->names('team');
    });

    // Cada área abaixo exige a permissão marcada na Equipe (o Dono acessa tudo).
    Route::middleware('can:area.products')->group(function () {
        Route::resource('produtos', ProductController::class)
            ->parameters(['produtos' => 'product'])->except('show')->names('products');
    });

    Route::middleware('can:area.categories')->group(function () {
        Route::resource('categorias', CategoryController::class)
            ->parameters(['categorias' => 'category'])->except('show')->names('categories');
    });

    Route::middleware('can:area.plans')->group(function () {
        Route::resource('planos', VipPlanController::class)
            ->parameters(['planos' => 'plan'])->except('show')->names('plans');
    });

    Route::middleware('can:area.banners')->group(function () {
        Route::resource('banners', BannerController::class)
            ->parameters(['banners' => 'banner'])->except('show')->names('banners');
    });

<<<<<<< HEAD
    Route::middleware('can:area.settings')->group(function () {
        Route::get('/configuracoes', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/configuracoes', [SettingsController::class, 'update'])->name('settings.update');
    });
=======
    // Pedidos dos jogadores (pagos com créditos)
    Route::get('/pedidos', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pedidos/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/pedidos/{order}/cancelar', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pedidos/{order}/estornar', [OrderController::class, 'refund'])->middleware('throttle:10,1')->name('orders.refund');
    Route::post('/pedidos/{order}/entregas/{delivery}/reenviar', [OrderController::class, 'retryDelivery'])->middleware('throttle:20,1')->name('orders.deliveries.retry');
    Route::post('/pedidos/{order}/entregas/{delivery}/cancelar', [OrderController::class, 'cancelDelivery'])->middleware('throttle:20,1')->name('orders.deliveries.cancel');
    Route::post('/pedidos/{order}/revelar-cpf', [OrderController::class, 'revealCpf'])->middleware('throttle:10,1')->name('orders.reveal-cpf');
    Route::post('/pedidos/{order}/reenviar-discord/{event}', [OrderController::class, 'resendDiscord'])
        ->whereIn('event', \App\Models\DiscordWebhook::ORDER_EVENTS)->middleware('throttle:5,1')->name('orders.resend-discord');
>>>>>>> 28f90b47d43baf4ec2eaed9d3e99c87abd3efa9c

    Route::get('/logs', LogController::class)->middleware('can:area.logs')->name('logs.index');

    // Pedidos dos jogadores (pagos com Tropical Points). Estornar e ver CPF têm permissão própria.
    Route::middleware('can:area.orders')->group(function () {
        Route::get('/pedidos', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/pedidos/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/pedidos/{order}/cancelar', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/pedidos/{order}/estornar', [OrderController::class, 'refund'])->middleware(['can:area.orders.refund', 'throttle:10,1'])->name('orders.refund');
        Route::post('/pedidos/{order}/revelar-cpf', [OrderController::class, 'revealCpf'])->middleware(['can:area.orders.cpf', 'throttle:10,1'])->name('orders.reveal-cpf');
        Route::post('/pedidos/{order}/reenviar-discord/{event}', [OrderController::class, 'resendDiscord'])
            ->whereIn('event', \App\Models\DiscordWebhook::ORDER_EVENTS)->middleware('throttle:5,1')->name('orders.resend-discord');
    });

    // Jogadores (contas do Discord) e carteira de Tropical Points. Saldo e bloqueio têm permissão própria.
    Route::middleware('can:area.customers')->group(function () {
        Route::get('/jogadores', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/jogadores/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::post('/jogadores/{customer}/ajustar-saldo', [CustomerController::class, 'adjust'])->middleware(['can:area.customers.balance', 'throttle:10,1'])->name('customers.adjust');
        Route::post('/jogadores/{customer}/bloquear', [CustomerController::class, 'block'])->middleware('can:area.customers.block')->name('customers.block');
        Route::post('/jogadores/{customer}/desbloquear', [CustomerController::class, 'unblock'])->middleware('can:area.customers.block')->name('customers.unblock');
    });

    // Doações (InfinitePay)
    Route::middleware('can:area.topups')->group(function () {
        Route::get('/recargas', [TopupController::class, 'index'])->name('topups.index');
        Route::get('/recargas/{topup}', [TopupController::class, 'show'])->name('topups.show');
        Route::post('/recargas/{topup}/conferir', [TopupController::class, 'check'])->middleware('throttle:10,1')->name('topups.check');
    });

    // Cupons de desconto
    Route::middleware('can:area.coupons')->group(function () {
        Route::resource('cupons', CouponController::class)->except('show')
            ->parameters(['cupons' => 'coupon'])->names('coupons');
    });

    // Regras das doações: pacotes, mínimo/máximo e bônus
    Route::middleware('can:area.credits')->group(function () {
        Route::get('/creditos', [CreditSettingsController::class, 'edit'])->name('credits.edit');
        Route::put('/creditos', [CreditSettingsController::class, 'update'])->name('credits.update');
    });

    // Webhooks do Discord
    Route::middleware('can:area.webhooks')->group(function () {
        Route::get('/webhooks', [WebhookController::class, 'edit'])->name('webhooks.edit');
        Route::put('/webhooks', [WebhookController::class, 'update'])->name('webhooks.update');
        Route::post('/webhooks/testar/{event}', [WebhookController::class, 'test'])
            ->whereIn('event', array_keys(\App\Models\DiscordWebhook::EVENTS))->middleware('throttle:5,1')->name('webhooks.test');
    });
});
