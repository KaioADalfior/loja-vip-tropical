<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiscordWebhook;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Orders\OrderCancellation;
use App\Services\Orders\OrderNotifier;
use App\Services\Payments\PixPayments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), Order::STATUSES) ? $request->query('status') : null;
        $search = trim((string) $request->query('busca', ''));
        $term = str_replace(['%', '_'], '', $search);

        $orders = Order::withCount('items')->with('notifications')
            ->when($status, fn ($q) => $q->where('status', $status))
            // Busca por código, nome ou ID do Discord (CPF é criptografado e não é pesquisável).
            // Busca só com curingas (%, _) não deve listar tudo.
            ->when($search !== '' && $term === '', fn ($q) => $q->whereRaw('1 = 0'))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', '%'.mb_strtoupper($term).'%')
                ->orWhere('customer_name', 'like', "%{$term}%")
                ->orWhere('discord_id', 'like', "%{$term}%")))
            ->latest('id')
            ->paginate(20)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => compact('status', 'search'),
            'counts' => Order::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load('items.product', 'notifications');

        return view('admin.orders.show', [
            'order' => $order,
            'revealedCpf' => session('revealed_cpf_'.$order->id) ? $order->formattedCpf() : null,
        ]);
    }

    /** Mostra o CPF completo uma vez (somente Dono). Fica registrado nos logs. */
    public function revealCpf(Order $order, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $audit->record('order.cpf_viewed', "CPF do pedido {$order->code} visualizado", $order, ['pedido' => $order->code]);

        return redirect()->route('admin.orders.show', $order)->with('revealed_cpf_'.$order->id, true);
    }

    public function cancel(Request $request, Order $order, AuditLogger $audit, OrderCancellation $cancellation): RedirectResponse
    {
        $admin = $request->user('admin');

        // Também cancela o Pix no Mercado Pago, para que não possa mais ser pago.
        if (! $cancellation->cancel($order, $admin ? "{$admin->name} (painel)" : 'Painel')) {
            return back()->with('error', 'Somente pedidos aguardando pagamento podem ser cancelados.');
        }

        $audit->record('order.canceled', "Pedido {$order->code} cancelado", $order, ['pedido' => $order->code, 'valor' => $order->formattedTotal()]);

        return back()->with('success', "Pedido {$order->code} cancelado.");
    }

    /** Consulta o Mercado Pago agora (ex.: o webhook não chegou). */
    public function syncPayment(Order $order, PixPayments $pix): RedirectResponse
    {
        try {
            $result = $pix->sync($order);
        } catch (\App\Services\Payments\PaymentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', match ($result) {
            Order::STATUS_PAID => 'Pagamento confirmado pelo Mercado Pago.',
            Order::STATUS_CANCELED => 'O Pix expirou ou foi cancelado no Mercado Pago. Pedido cancelado.',
            default => 'Situação conferida no Mercado Pago: nada mudou.',
        });
    }

    /** Reenvia um aviso ao Discord (ex.: o webhook estava errado ou o Discord estava fora do ar). */
    public function resendDiscord(Order $order, string $event, AuditLogger $audit, OrderNotifier $notifier): RedirectResponse
    {
        $notification = $order->notifications()->where('event', $event)->first();

        if (! $notification) {
            return back()->with('error', 'Este aviso ainda não existe para este pedido.');
        }

        $notifier->resend($notification);
        $audit->record('order.discord_resent', "Aviso \"".DiscordWebhook::label($event)."\" do pedido {$order->code} reenviado ao Discord", $order, ['pedido' => $order->code]);

        return back()->with('success', 'Reenvio solicitado. Atualize a página em alguns segundos para ver o resultado.');
    }
}
