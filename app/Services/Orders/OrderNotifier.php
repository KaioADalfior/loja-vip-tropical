<?php

namespace App\Services\Orders;

use App\Jobs\SendOrderNotification;
use App\Models\DiscordWebhook;
use App\Models\Order;
use App\Models\OrderNotification;
use App\Support\AfterResponse;

/**
 * Avisa o Discord sobre um evento de pedido, SEM atrasar a resposta ao jogador/administrador:
 * por padrão o envio acontece depois que a página já foi entregue (não precisa de fila).
 * Uma falha no Discord nunca impede o pedido de ser registrado, cancelado ou pago.
 */
class OrderNotifier
{
    public function notify(Order $order, string $event, ?string $actor = null): OrderNotification
    {
        abort_unless(array_key_exists($event, DiscordWebhook::EVENTS), 500, 'Evento de pedido desconhecido.');

        $notification = OrderNotification::updateOrCreate(
            ['order_id' => $order->id, 'event' => $event],
            ['status' => 'pending', 'error' => null, 'actor' => $actor !== null ? mb_substr($actor, 0, 120) : null],
        );

        $id = $notification->id;

        match (true) {
            (bool) config('services.discord.queue') => SendOrderNotification::dispatch($id),
            // Comando/terminal (e testes): não há página para responder, envia na hora.
            app()->runningInConsole() => SendOrderNotification::dispatchSync($id),
            default => AfterResponse::run(fn () => SendOrderNotification::dispatchSync($id)),
        };

        return $notification;
    }

    /** Reenvia um evento já registrado (botão do painel). */
    public function resend(OrderNotification $notification): void
    {
        $this->notify($notification->order, $notification->event, $notification->actor);
    }
}
