<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Os webhooks do Discord: três eventos de pedido e as doações (que viram Tropical Points).
 * A URL fica criptografada no banco e nunca é serializada.
 */
class DiscordWebhook extends Model
{
    public const PLACED = 'placed';

    public const CANCELED = 'canceled';

    public const PAID = 'paid';

    public const TOPUP = 'topup';

    /** Evento => [rótulo, descrição] — na ordem exibida no painel. */
    public const EVENTS = [
        self::PLACED => ['Pedido realizado', 'Quando um jogador finaliza um pedido.'],
        self::CANCELED => ['Pedido cancelado', 'Quando um pedido é cancelado ou estornado em Tropical Points.'],
        self::PAID => ['Pedido pago', 'Quando um pedido é pago com Tropical Points: libere os itens no servidor.'],
        self::TOPUP => ['Doações', 'Quando um jogador faz uma doação, o pagamento é confirmado e os Tropical Points caem na conta.'],
    ];

    /** Eventos ligados a pedidos (aparecem na página do pedido no painel). */
    public const ORDER_EVENTS = [self::PLACED, self::CANCELED, self::PAID];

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
