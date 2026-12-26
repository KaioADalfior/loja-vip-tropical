<?php

namespace App\Services\Orders;

use App\Events\OrderPaid;
use App\Models\DiscordWebhook;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Ponto ÚNICO para confirmar pagamentos.
 *
 * A integração de pagamento (webhook do Mercado Pago) deve chamar markPaid() somente
 * depois de validar a notificação com o provedor. O aviso "Pedido pago" do Discord nasce aqui.
 */
class OrderPayments
{
    /** @return bool true se o pedido passou a "Pago" agora; false se já estava pago ou foi cancelado. */
    public function markPaid(Order $order, string $provider, ?string $reference = null): bool
    {
        $changed = DB::transaction(function () use ($order, $provider, $reference) {
            // Trava a linha: duas notificações simultâneas não geram duas logs.
            $fresh = Order::whereKey($order->id)->lockForUpdate()->first();

            if (! $fresh || ! $fresh->isPending()) {
                return false;
            }

            $fresh->forceFill([
                'status' => Order::STATUS_PAID,
                'payment_provider' => mb_substr($provider, 0, 40),
                'payment_ref' => $reference !== null ? mb_substr($reference, 0, 120) : null,
                'paid_at' => now(),
            ])->save();

            return true;
        });

        if ($changed) {
            $order->refresh();
            app(OrderNotifier::class)->notify($order, DiscordWebhook::PAID);
            OrderPaid::dispatch($order); // ponto de extensão (ex.: entrega automática no servidor)
        }

        return $changed;
    }
}
