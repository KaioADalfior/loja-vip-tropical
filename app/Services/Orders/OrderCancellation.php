<?php

namespace App\Services\Orders;

use App\Contracts\Integrations\PaymentGateway;
use App\Models\DiscordWebhook;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/** Cancela um pedido aguardando pagamento (painel, Pix expirado...) e avisa o Discord. */
class OrderCancellation
{
    public function __construct(private PaymentGateway $gateway, private OrderNotifier $notifier) {}

    public function cancel(Order $order, string $actor, bool $cancelAtProvider = true): bool
    {
        $changed = DB::transaction(function () use ($order) {
            $fresh = Order::whereKey($order->id)->lockForUpdate()->first();

            if (! $fresh || ! $fresh->isPending()) {
                return false;
            }

            $fresh->forceFill(['status' => Order::STATUS_CANCELED, 'canceled_at' => now()])->save();

            return true;
        });

        if (! $changed) {
            return false;
        }

        $order->refresh();

        // O Pix deixa de poder ser pago.
        if ($cancelAtProvider && $order->payment_ref && $order->payment_provider === $this->gateway->name()) {
            $this->gateway->cancel($order->payment_ref);
        }

        $this->notifier->notify($order, DiscordWebhook::CANCELED, $actor);

        return true;
    }
}
