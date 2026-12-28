<?php

namespace App\Services\Discord;

use App\Jobs\SendTopupNotification;
use App\Models\Topup;
use App\Support\AfterResponse;

/** Avisa o Discord sobre uma doação confirmada, sem atrasar a resposta. Falhas nunca afetam os pontos creditados. */
class TopupNotifier
{
    public function notify(Topup $topup): void
    {
        $topup->forceFill(['discord_status' => 'pending', 'discord_error' => null])->save();
        $id = $topup->id;

        match (true) {
            (bool) config('services.discord.queue') => SendTopupNotification::dispatch($id),
            app()->runningInConsole() => SendTopupNotification::dispatchSync($id),
            default => AfterResponse::run(fn () => SendTopupNotification::dispatchSync($id)),
        };
    }
}
