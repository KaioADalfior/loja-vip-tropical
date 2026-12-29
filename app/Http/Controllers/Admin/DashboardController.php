<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\DiscordWebhook;
use App\Models\Order;
use App\Models\OrderNotification;
use App\Models\Product;
use App\Models\ProductViewStat;
use App\Models\VipPlan;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(\Illuminate\Http\Request $request): View
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');
        $can = fn (string $area) => $admin->canAccess($area);

        // Cada quadro só é calculado e mostrado para quem tem a área correspondente.
        $stats = [
            ['area' => 'products', 'label' => 'Produtos ativos', 'value' => fn () => Product::where('is_active', true)->count(), 'total' => fn () => Product::count(), 'icon' => 'package', 'route' => 'admin.products.index'],
            ['area' => 'categories', 'label' => 'Categorias', 'value' => fn () => Category::where('is_active', true)->count(), 'total' => fn () => Category::count(), 'icon' => 'folder', 'route' => 'admin.categories.index'],
            ['area' => 'plans', 'label' => 'Planos VIP ativos', 'value' => fn () => VipPlan::where('is_active', true)->count(), 'total' => fn () => VipPlan::count(), 'icon' => 'crown', 'route' => 'admin.plans.index'],
            ['area' => 'products', 'label' => 'Visitas a produtos (7 dias)', 'value' => fn () => (int) ProductViewStat::where('date', '>=', now()->subDays(6)->toDateString())->sum('views'), 'total' => null, 'icon' => 'eye', 'route' => 'admin.products.index'],
            ['area' => 'orders', 'label' => 'Pedidos pagos', 'value' => fn () => Order::where('status', Order::STATUS_PAID)->count(), 'total' => fn () => Order::count(), 'icon' => 'receipt', 'route' => 'admin.orders.index'],
            ['area' => 'customers', 'label' => 'Jogadores', 'value' => fn () => \App\Models\Customer::count(), 'total' => null, 'icon' => 'users', 'route' => 'admin.customers.index'],
        ];

        return view('admin.dashboard', [
            'stats' => collect($stats)->filter(fn ($stat) => $can($stat['area']))
                ->map(fn ($stat) => ['value' => ($stat['value'])(), 'total' => $stat['total'] ? ($stat['total'])() : null] + $stat)
                ->values()->all(),
            'can' => $can,
            'missingWebhooks' => collect(DiscordWebhook::EVENTS)
                ->filter(fn ($v, $event) => ! DiscordWebhook::where('event', $event)->exists())
                ->map(fn ($v) => $v[0])->values(),
            'recentLogs' => $can('logs') ? AuditLog::with('admin')->latest('id')->limit(8)->get() : null,
            'notificationFailures' => $can('orders') ? OrderNotification::where('status', 'failed')->count() : 0,
            'recentProducts' => $can('products') ? Product::with('category.parent')->latest('updated_at')->limit(5)->get() : null,
            'adminCount' => Admin::where('is_active', true)->count(),
            'securityWarnings' => $this->securityWarnings($request),
        ]);
    }

    /**
     * Configurações perigosas do servidor (exibidas só para o Dono).
     *
     * @return list<string>
     */
    private function securityWarnings(\Illuminate\Http\Request $request): array
    {
        $ip = config('services.infinitepay');
        $ipOn = (bool) ($ip['enabled'] ?? false);

        $warnings = [
            ! app(\App\Services\Auth\DiscordOAuth::class)->isConfigured()
                ? 'Defina DISCORD_CLIENT_ID e DISCORD_CLIENT_SECRET no .env: sem o login com Discord, os jogadores não conseguem entrar, doar nem fazer pedidos.' : null,
            $ipOn && ! str_starts_with((string) ($ip['public_url'] ?: config('app.url')), 'https://')
                ? 'A InfinitePay está ligada, mas a loja não tem endereço público HTTPS: os avisos automáticos de pagamento não chegam e os Tropical Points só entram quando o jogador volta para a loja depois de pagar. No computador, use INFINITEPAY_PUBLIC_URL com um túnel; na VPS, APP_URL com https.' : null,
            $ipOn && \App\Services\Payments\InfinitePayGateway::normalizeHandle((string) ($ip['handle'] ?? '')) === null
                ? 'INFINITEPAY_ENABLED está ligado, mas a INFINITEPAY_HANDLE (InfiniteTag) está vazia ou inválida: os pagamentos continuam desligados.' : null,
        ];

        if (app()->environment('production')) {
            $warnings = [...$warnings,
                $ipOn && ! str_starts_with((string) config('app.url'), 'https://') ? 'Defina APP_URL com https://: a InfinitePay precisa desse endereço para avisar os pagamentos e devolver o jogador à loja.' : null,
                config('app.debug') ? 'APP_DEBUG está ligado: erros mostram detalhes internos do sistema. Use APP_DEBUG=false.' : null,
                ! $request->isSecure() ? 'O site não está em HTTPS. Ative o certificado SSL na hospedagem.' : null,
                $request->isSecure() && ! config('session.secure') ? 'Defina SESSION_SECURE_COOKIE=true para o cookie de sessão só trafegar em HTTPS.' : null,
            ];
        }

        return array_values(array_filter($warnings));
    }
}
