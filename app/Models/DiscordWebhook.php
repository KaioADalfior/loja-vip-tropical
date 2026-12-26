<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Os três webhooks do Discord (um por evento de pedido).
 * A URL fica criptografada no banco e nunca é serializada.
 */
class DiscordWebhook extends Model
{
    public const PLACED = 'placed';

    public const CANCELED = 'canceled';

    public const PAID = 'paid';

    /** Evento => [rótulo, descrição] — na ordem exibida no painel. */
    public const EVENTS = [
        self::PLACED => ['Pedido realizado', 'Quando um jogador finaliza um pedido (ainda aguardando pagamento).'],
        self::CANCELED => ['Pedido cancelado', 'Quando um pedido é cancelado.'],
        self::PAID => ['Pedido pago', 'Quando o pagamento de um pedido é confirmado.'],
    ];

    protected $fillable = ['event', 'url'];

    protected $hidden = ['url'];

    protected function casts(): array
    {
        return ['url' => 'encrypted'];
    }

    public static function label(string $event): string
    {
        return self::EVENTS[$event][0] ?? $event;
    }

    public static function urlFor(string $event): ?string
    {
        $url = self::where('event', $event)->first()?->url;

        return filled($url) ? $url : null;
    }

    /** @return array<string, ?string> evento => URL mascarada (null = não configurado) */
    public static function maskedAll(): array
    {
        $saved = self::all()->keyBy('event');

        return collect(array_keys(self::EVENTS))
            ->mapWithKeys(fn ($e) => [$e => $saved->has($e) ? self::mask($saved[$e]->url) : null])
            ->all();
    }

    /** https://discord.com/api/webhooks/1234…/••••abcd — seguro para exibir no painel. */
    public static function mask(?string $url): ?string
    {
        if (! filled($url)) {
            return null;
        }

        if (! preg_match('#^(https://[^/]+/api/webhooks/\d{4})\d*/.*(.{4})$#', $url, $m)) {
            return '(configurado)';
        }

        return "{$m[1]}…/••••{$m[2]}";
    }
}
