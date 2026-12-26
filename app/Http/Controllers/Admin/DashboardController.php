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
                ['label' => 'Pedidos aguardando pagamento', 'value' => Order::where('status', Order::STATUS_PENDING)->count(), 'total' => Order::count(), 'icon' => 'receipt', 'route' => 'admin.orders.index'],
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
        $mp = config('services.mercadopago');
        $mpOn = filled($mp['access_token'] ?? null);

        $warnings = [
            $mpOn && ! filled($mp['webhook_secret'] ?? null) ? 'Defina MP_WEBHOOK_SECRET: sem a chave secreta, os avisos de pagamento do Mercado Pago são recusados.' : null,
        ];

        if (app()->environment('production')) {
            $warnings = [...$warnings,
                $mpOn && str_starts_with((string) $mp['access_token'], 'TEST-') ? 'O Mercado Pago está com credencial de TESTE: nenhum pagamento real será recebido.' : null,
                config('app.debug') ? 'APP_DEBUG está ligado: erros mostram detalhes internos do sistema. Use APP_DEBUG=false.' : null,
                ! $request->isSecure() ? 'O site não está em HTTPS. Ative o certificado SSL na hospedagem.' : null,
                $request->isSecure() && ! config('session.secure') ? 'Defina SESSION_SECURE_COOKIE=true para o cookie de sessão só trafegar em HTTPS.' : null,
            ];
        }

        return array_values(array_filter($warnings));
    }
}
