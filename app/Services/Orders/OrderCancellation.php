<?php

namespace App\Services\Orders;

use App\Models\DiscordWebhook;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Cancela um pedido aguardando pagamento (painel, prazo encerrado...) e avisa o Discord.
 *
 * A InfinitePay não permite cancelar o link de pagamento pela API. Se o jogador pagar um pedido
 * já cancelado, o pagamento é conferido e registrado nos logs para a equipe liberar ou estornar.
 */
class OrderCancellation
{
    public function __construct(private OrderNotifier $notifier) {}

    public function cancel(Order $order, string $actor): bool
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
        $this->notifier->notify($order, DiscordWebhook::CANCELED, $actor);

        return true;
    }
}
