<?php

use App\Http\Middleware\AdminSecurityHeaders;
use App\Http\Middleware\EnsureAdminIsActive;
use App\Http\Middleware\EnsureCustomerIsActive;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Painel administrativo: prefixo configurável (ADMIN_PATH), rotas e assets próprios.
            Route::middleware(['web', 'admin.headers'])
                ->prefix(config('store.admin_path', 'painel'))
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        },
    )
    // Sem descoberta automática de listeners: os avisos do Discord são enviados explicitamente
    // (App\Services\Orders\OrderNotifier). Arquivos antigos em app/Listeners não têm efeito.
    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware): void {
        // Cabeçalhos de segurança (CSP, anti-clickjacking...) em todas as páginas e na API.
        $middleware->append(SecurityHeaders::class);

        // Proxies confiáveis (Traefik do Easypanel, Cloudflare etc.): config/trustedproxy.php → TRUSTED_PROXIES.

        // Fora do ambiente local: aceita apenas o domínio do APP_URL e seus subdomínios
        // (evita links envenenados pelo cabeçalho Host).
        // (o Laravel não aplica esta regra em APP_ENV=local nem nos testes)
        $middleware->trustHosts();

        $middleware->alias([
            'admin.active' => EnsureAdminIsActive::class,
            'admin.headers' => AdminSecurityHeaders::class,
            'customer.active' => EnsureCustomerIsActive::class,
        ]);

        // Visitante sem login: no painel → tela de login do painel; na loja → entrar com o Discord.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->routeIs('admin.*')
            ? route('admin.login')
            : route('auth.discord', ['voltar' => '/'.ltrim($request->path(), '/')]));
        // Admin já logado acessando a tela de login → dashboard.
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
