<?php

namespace App\Jobs;

use App\Models\DiscordWebhook;
use App\Models\OrderNotification;
use App\Services\Discord\DiscordWebhookClient;
use App\Services\Discord\OrderEmbed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Envia um evento de pedido (realizado, cancelado ou pago) ao webhook correspondente.
 * Recebe só o ID do registro: dados pessoais e URLs de webhook não ficam gravados na fila.
 */
class SendOrderNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $notificationId) {}

    public function handle(DiscordWebhookClient $client): void
    {
        $notification = OrderNotification::with('order.items')->find($this->notificationId);

        if (! $notification || ! $notification->order) {
            return;
        }

        [$status, $error] = $this->deliver($notification, $client);

        $notification->forceFill([
            'status' => $status,
            'error' => $error ? mb_substr($error, 0, 255) : null,
            'sent_at' => $status === 'sent' ? now() : $notification->sent_at,
        ])->save();
    }

    /** @return array{0: string, 1: ?string} */
    private function deliver(OrderNotification $notification, DiscordWebhookClient $client): array
    {
        if (! config('services.discord.enabled')) {
            return ['skipped', 'Envio ao Discord desativado (DISCORD_LOGS_ENABLED=false)'];
        }

        $url = DiscordWebhook::urlFor($notification->event);

        if (! $url) {
            return ['skipped', 'Webhook “'.DiscordWebhook::label($notification->event).'” não configurado'];
        }

        $result = $client->send($url, OrderEmbed::make($notification->order, $notification->event, $notification->actor));

        return $result->status === 'sent' ? ['sent', null] : [$result->status, $result->reason];
    }
}
