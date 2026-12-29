<?php

namespace App\Providers;

use App\Contracts\BannerRepository;
use App\Contracts\Integrations\PaymentGateway;
use App\Contracts\Integrations\ProductDelivery;
use App\Contracts\CatalogRepository;
use App\Contracts\VipRepository;
use App\Models\Admin;
use App\Services\Banners\EloquentBannerRepository;
use App\Services\Catalog\EloquentCatalogRepository;
use App\Services\Integrations\DisabledPaymentGateway;
use App\Services\Integrations\DisabledProductDelivery;
use App\Services\Payments\InfinitePayGateway;
use App\Services\Settings\StoreSettings;
use App\Services\Vip\EloquentVipRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Uma instância por requisição: o catálogo é calculado uma vez e reaproveitado pelo Livewire.
        $this->app->scoped(\App\Services\Catalog\CatalogSearch::class);

        $this->app->singleton(StoreSettings::class);
        $this->app->scoped(\App\Services\Cart\Cart::class);

        // Fontes de dados da loja (banco de dados). As implementações "Array*" seguem
        // disponíveis para testes e para leitura direta dos arquivos de demonstração.
        $this->app->singleton(CatalogRepository::class, EloquentCatalogRepository::class);
        $this->app->singleton(VipRepository::class, EloquentVipRepository::class);
        $this->app->singleton(BannerRepository::class, EloquentBannerRepository::class);

        // Pagamento pela InfinitePay somente quando ligado no .env (INFINITEPAY_ENABLED=true) e com a
        // InfiniteTag preenchida; senão, pagamentos desativados. Entrega no FiveM: tropical_lojavip busca as entregas pela API (docs/ENTREGA-FIVEM.md).
        $this->app->singleton(PaymentGateway::class, function () {
            $config = config('services.infinitepay');
            $handle = InfinitePayGateway::normalizeHandle((string) ($config['handle'] ?? ''));

            return ($config['enabled'] ?? false) && $handle !== null
                ? new InfinitePayGateway(
                    handle: $handle,
                    apiKey: filled($config['api_key'] ?? null) ? (string) $config['api_key'] : null,
                    baseUrl: rtrim((string) ($config['base_url'] ?? 'https://api.checkout.infinitepay.io'), '/'),
                    timeout: (int) ($config['timeout'] ?? 10),
                )
                : new DisabledPaymentGateway;
        });
        $this->app->singleton(ProductDelivery::class, DisabledProductDelivery::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Desenvolvimento: se o "composer dev" foi fechado e deixou o public/hot para trás,
        // a loja usa o build em vez de abrir sem estilo.
        if ($this->app->environment('local') && ! $this->app->runningInConsole()) {
            \App\Support\ViteHotFile::ignoreIfServerIsDown();
        }

        // API pública: 60 requisições por minuto por IP.
        RateLimiter::for('api-public', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        // Carrinho: 60 alterações por minuto. Finalização: 10 envios por 10 minutos e 20 por dia, por IP.
        RateLimiter::for('cart', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('checkout', fn (Request $request) => [
            Limit::perMinutes(10, 10)->by('checkout:'.$request->ip()),
            Limit::perDay(20)->by('checkout-day:'.$request->ip()),
        ]);

<<<<<<< HEAD
        // Permissão por área do painel ("area.orders", "area.orders.refund"...): o Dono acessa tudo,
        // os demais só o que o Dono marcou na aba Equipe.
        foreach (array_keys(Admin::AREAS) as $area) {
            Gate::define("area.{$area}", fn (Admin $admin) => $admin->canAccess($area));
        }
=======
        // Pedido pago → entregas no servidor FiveM (produtos com código de entrega). Veja docs/ENTREGA-FIVEM.md.
        Event::listen(\App\Events\OrderPaid::class, fn (\App\Events\OrderPaid $event) => $this->app->make(\App\Services\Delivery\DeliveryScheduler::class)->schedule($event->order));

        // Servidor FiveM buscando entregas: 120 consultas por minuto por IP.
        RateLimiter::for('fivem', fn (Request $request) => Limit::perMinute(120)->by('fivem:'.$request->ip()));

        // Apenas o Dono altera as configurações gerais da loja.
        Gate::define('manage-settings', fn (Admin $admin) => $admin->isOwner());
>>>>>>> 28f90b47d43baf4ec2eaed9d3e99c87abd3efa9c

        // A Equipe (criar usuários e dar acessos) é só do Dono e não pode ser delegada.
        Gate::define('manage-team', fn (Admin $admin) => $admin->isOwner());

        // Disponibiliza as configurações públicas da loja para as views da loja e do painel.
        View::composer(['components.layouts.store', 'components.store.*', 'store.*', 'components.layouts.admin', 'admin.*'], function ($view) {
            $view->with('store', $this->app->make(StoreSettings::class));
        });

        // Quantidade de itens no ícone do carrinho (lida da sessão, sem consultar o banco).
        View::composer('components.store.header', function ($view) {
            $view->with('cartCount', $this->app->make(\App\Services\Cart\Cart::class)->count());
        });
    }
}
