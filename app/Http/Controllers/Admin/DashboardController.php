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
        $categories = Category::ordered()->with('parent')->withCount('products')->get();

        return view('admin.dashboard', [
            'stats' => [
                ['label' => 'Produtos ativos', 'value' => Product::where('is_active', true)->count(), 'total' => Product::count(), 'icon' => 'package', 'route' => 'admin.products.index'],
                ['label' => 'Categorias', 'value' => $categories->where('is_active', true)->count(), 'total' => $categories->count(), 'icon' => 'folder', 'route' => 'admin.categories.index'],
                ['label' => 'Planos VIP ativos', 'value' => VipPlan::where('is_active', true)->count(), 'total' => VipPlan::count(), 'icon' => 'crown', 'route' => 'admin.plans.index'],
                ['label' => 'Visitas a produtos (7 dias)', 'value' => (int) ProductViewStat::where('date', '>=', now()->subDays(6)->toDateString())->sum('views'), 'total' => null, 'icon' => 'eye', 'route' => 'admin.products.index'],
                ['label' => 'Pedidos pagos', 'value' => Order::where('status', Order::STATUS_PAID)->count(), 'total' => Order::count(), 'icon' => 'receipt', 'route' => 'admin.orders.index'],
                ['label' => 'Jogadores', 'value' => \App\Models\Customer::count(), 'total' => null, 'icon' => 'users', 'route' => 'admin.customers.index'],
            ],
            'missingWebhooks' => collect(DiscordWebhook::EVENTS)
                ->filter(fn ($v, $event) => ! DiscordWebhook::where('event', $event)->exists())
                ->map(fn ($v) => $v[0])->values(),
            'recentLogs' => AuditLog::with('admin')->latest('id')->limit(8)->get(),
            'notificationFailures' => OrderNotification::where('status', 'failed')->count(),
            'recentProducts' => Product::with('category.parent')->latest('updated_at')->limit(5)->get(),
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
