<?php

namespace App\Services\Discord;

use App\Models\Topup;
use App\Services\Settings\StoreSettings;
use Illuminate\Support\Str;

/** Mensagem do Discord para uma recarga de créditos confirmada (sem dados pessoais). */
class TopupEmbed
{
    public const COLOR = 0x1383B9; // azul-oceano

    public static function make(Topup $topup): array
    {
        $topup->loadMissing('customer');
        $customer = $topup->customer;
        $when = ($topup->paid_at ?? now())->copy()->timezone(config('app.timezone'));

        $fields = [
            OrderEmbed::field('Jogador', OrderEmbed::escape($customer->displayName()), true),
            OrderEmbed::field('Discord', "<@{$customer->discord_id}>\n`{$customer->discord_id}`", true),
            OrderEmbed::field('Valor pago', $topup->formattedAmount(), true),
        ];

        if ($topup->bonus_cents > 0) {
            $fields[] = OrderEmbed::field('Bônus', '+ '.$topup->formattedBonus(), true);
        }

        $fields[] = OrderEmbed::field('Créditos', $topup->formattedCredit(), true);
        $fields[] = OrderEmbed::field('Pagamento', OrderEmbed::escape(implode(' · ', array_filter(['InfinitePay', $topup->paymentMethodLabel(), $topup->payment_nsu]))), true);
        $fields[] = OrderEmbed::field('Data e horário', $when->format('d/m/Y \à\s H:i:s'), true);

        return [
            'username' => Str::limit((string) config('services.discord.username'), 80, ''),
            'allowed_mentions' => ['parse' => []],
            'embeds' => [[
                'author' => ['name' => Str::limit(app(StoreSettings::class)->name().' · Créditos', 250)],
                'title' => "Recarga de créditos · {$topup->code}",
                'description' => '**'.OrderEmbed::escape($customer->displayName()).'** carregou '.$topup->formattedCredit().' em créditos.',
                'color' => self::COLOR,
                'fields' => $fields,
                'footer' => ['text' => "Recarga {$topup->code} · {$topup->statusLabel()}"],
                'timestamp' => $when->toIso8601String(),
            ]],
        ];
    }
}
