<?php

namespace App\Jobs;

use App\Models\DiscordWebhook;
use App\Models\Topup;
use App\Services\Discord\DiscordWebhookClient;
use App\Services\Discord\TopupEmbed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Envia o aviso "Recarga de créditos" ao Discord. Recebe só o ID (nada sensível na fila). */
class SendTopupNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $topupId) {}

    public function handle(DiscordWebhookClient $client): void
    {
        $topup = Topup::with('customer')->find($this->topupId);

        if (! $topup || ! $topup->customer) {
            return;
        }

        [$status, $error] = match (true) {
            ! config('services.discord.enabled') => ['skipped', 'Envio ao Discord desativado (DISCORD_LOGS_ENABLED=false)'],
            ! ($url = DiscordWebhook::urlFor(DiscordWebhook::TOPUP)) => ['skipped', 'Webhook “Recarga de créditos” não configurado'],
            default => (function () use ($client, $url, $topup) {
                $result = $client->send($url, TopupEmbed::make($topup));

                return $result->status === 'sent' ? ['sent', null] : [$result->status, $result->reason];
            })(),
        };

        $topup->forceFill(['discord_status' => $status, 'discord_error' => $error ? mb_substr($error, 0, 255) : null])->save();
    }
}
