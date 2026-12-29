<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\DiscordWebhook;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Orders\OrderCancellation;
use App\Services\Orders\OrderNotifier;
use App\Models\WalletTransaction;
use App\Services\Wallet\Wallet;
use Illuminate\Support\Facades\DB;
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
        $order->load('items.product', 'notifications', 'deliveries');

        return view('admin.orders.show', [
            'order' => $order,
            'revealedCpf' => session('revealed_cpf_'.$order->id) ? $order->formattedCpf() : null,
        ]);
    }

    /** Mostra o CPF completo uma vez (somente Dono). Fica registrado nos logs. */
    public function revealCpf(Order $order, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('area.orders.cpf');

        $audit->record('order.cpf_viewed', "CPF do pedido {$order->code} visualizado", $order, ['pedido' => $order->code]);

        return redirect()->route('admin.orders.show', $order)->with('revealed_cpf_'.$order->id, true);
    }

    public function cancel(Request $request, Order $order, AuditLogger $audit, OrderCancellation $cancellation): RedirectResponse
    {
        $admin = $request->user('admin');

        if (! $cancellation->cancel($order, $admin ? "{$admin->name} (painel)" : 'Painel')) {
            return back()->with('error', 'Somente pedidos aguardando pagamento podem ser cancelados.');
        }

        $audit->record('order.canceled', "Pedido {$order->code} cancelado", $order, ['pedido' => $order->code, 'valor' => $order->formattedTotal()]);

        return back()->with('success', "Pedido {$order->code} cancelado.");
    }

    /** Devolve os Tropical Points de um pedido pago ao saldo do jogador (somente Dono). */
    public function refund(Request $request, Order $order, AuditLogger $audit, Wallet $wallet, OrderNotifier $notifier): RedirectResponse
    {
        Gate::authorize('area.orders.refund');
        $admin = $request->user('admin');

        $refunded = DB::transaction(function () use ($order, $wallet, $admin) {
            $fresh = Order::whereKey($order->id)->lockForUpdate()->first();

            if (! $fresh || ! $fresh->isPaid() || $fresh->payment_provider !== Order::PROVIDER_CREDITS || ! $fresh->customer) {
                return false;
            }

            $fresh->forceFill(['status' => Order::STATUS_REFUNDED, 'canceled_at' => now()])->save();
            // Entregas que ainda não chegaram ao servidor deixam de ser enviadas.
            app(\App\Services\Delivery\DeliveryScheduler::class)->cancelPending($fresh);
            // Pedido de 0 TPP (cupom de 100%): não há pontos a devolver.
            if ($fresh->total_cents > 0) {
                $wallet->credit($fresh->customer, $fresh->total_cents, WalletTransaction::REFUND, "Estorno do pedido {$fresh->code}", order: $fresh, admin: $admin);
            }

            return true;
        });

        if (! $refunded) {
            return back()->with('error', 'Somente pedidos pagos com Tropical Points podem ser estornados.');
        }

        $order->refresh();
        $notifier->notify($order, DiscordWebhook::CANCELED, $admin ? "{$admin->name} (estorno em TPP)" : 'Painel (estorno em TPP)');
        $audit->record('order.refunded', "Pedido {$order->code} estornado em TPP", $order, ['pedido' => $order->code, 'valor' => $order->formattedTotal()]);

        $delivered = $order->deliveries()->whereIn('status', [Delivery::DELIVERED, Delivery::PROCESSING])->count();
        $warning = $delivered > 0 ? " Atenção: {$delivered} ".($delivered === 1 ? 'item já foi entregue' : 'itens já foram entregues').' na cidade; retire manualmente se for o caso.' : '';

        return back()->with('success', "Pedido {$order->code} estornado: {$order->formattedTotal()} voltaram para a conta do jogador.".$warning);
    }

    /** Entrega com problema ou cancelada → volta para a fila do servidor (o pedido precisa estar pago). */
    public function retryDelivery(Order $order, Delivery $delivery, AuditLogger $audit): RedirectResponse
    {
        abort_unless($delivery->order_id === $order->id, 404);

        if (! $order->isPaid()) {
            return back()->with('error', 'Só é possível entregar itens de pedidos pagos.');
        }

        $changed = Delivery::whereKey($delivery->id)->whereIn('status', [Delivery::FAILED, Delivery::CANCELED])
            ->update(['status' => Delivery::PENDING, 'last_error' => null, 'canceled_at' => null, 'updated_at' => now()]);

        if (! $changed) {
            return back()->with('error', 'Esta entrega não está com problema nem cancelada.');
        }

        $audit->record('order.delivery_retried', "Entrega de \"{$delivery->product_name}\" do pedido {$order->code} enviada de novo ao servidor", $order, ['pedido' => $order->code, 'entrega' => $delivery->id]);

        return back()->with('success', 'Entrega enviada de novo: o servidor faz em até 1 minuto.');
    }

    public function cancelDelivery(Order $order, Delivery $delivery, AuditLogger $audit): RedirectResponse
    {
        abort_unless($delivery->order_id === $order->id, 404);

        $changed = Delivery::whereKey($delivery->id)->where('status', Delivery::PENDING)
            ->update(['status' => Delivery::CANCELED, 'canceled_at' => now(), 'updated_at' => now()]);

        if (! $changed) {
            return back()->with('error', 'Só entregas aguardando podem ser canceladas.');
        }

        $audit->record('order.delivery_canceled', "Entrega de \"{$delivery->product_name}\" do pedido {$order->code} cancelada", $order, ['pedido' => $order->code, 'entrega' => $delivery->id]);

        return back()->with('success', 'Entrega cancelada.');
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
