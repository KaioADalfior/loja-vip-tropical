<?php

namespace App\Services\Delivery;

use App\Models\Delivery;
use App\Models\Order;
use App\Support\DeliveryCode;
use Illuminate\Support\Facades\DB;

/**
 * Cria as entregas de um pedido pago (uma por item com código de entrega) e as cancela no estorno.
 * Chamar duas vezes para o mesmo pedido não duplica nada (order_item_id é único).
 */
class DeliveryScheduler
{
    /** @return int quantas entregas novas foram criadas */
    public function schedule(Order $order): int
    {
        if (! $order->isPaid()) {
            return 0;
        }

        $order->loadMissing('items.product');
        $created = 0;

        DB::transaction(function () use ($order, &$created) {
            foreach ($order->items as $item) {
                $code = $item->product?->delivery_code;

                if (blank($code) || ! DeliveryCode::isValid($code)) {
                    continue;
                }

                $delivery = Delivery::firstOrCreate(['order_item_id' => $item->id], [
                    'order_id' => $order->id,
                    'customer_id' => $order->customer_id,
                    'discord_id' => $order->discord_id,
                    'character_id' => $order->character_id,
                    'product_name' => $item->product_name,
                    'code' => DeliveryCode::normalize($code),
                    'quantity' => $item->quantity,
                    'status' => Delivery::PENDING,
                ]);

                if ($delivery->wasRecentlyCreated) {
                    $created++;
                }
            }
        });

        return $created;
    }

    /** No estorno: entregas que ainda não aconteceram deixam de ser enviadas ao servidor. */
    public function cancelPending(Order $order): int
    {
        return Delivery::where('order_id', $order->id)
            ->whereIn('status', [Delivery::PENDING, Delivery::FAILED])
            ->update(['status' => Delivery::CANCELED, 'canceled_at' => now(), 'updated_at' => now()]);
    }
}
