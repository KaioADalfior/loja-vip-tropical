<?php

namespace App\Services\Discord;

use App\Models\DiscordWebhook;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Settings\StoreSettings;
use Illuminate\Support\Str;

/**
 * Mensagens do Discord para os três eventos de pedido.
 *
 * Dados pessoais vão MASCARADOS (CPF, e-mail e telefone): o canal pode ser lido por várias
 * pessoas da equipe. Os dados completos ficam apenas no painel, criptografados.
 */
class OrderEmbed
{
    public const COLORS = [
        DiscordWebhook::PLACED => 0x2F7BFF,   // azul
        DiscordWebhook::CANCELED => 0xFF5D5D, // vermelho
        DiscordWebhook::PAID => 0x3DD68C,     // verde
    ];

    private const TITLES = [
        DiscordWebhook::PLACED => 'Pedido realizado',
        DiscordWebhook::CANCELED => 'Pedido cancelado',
        DiscordWebhook::PAID => 'Pedido pago',
    ];

    public static function make(Order $order, string $event, ?string $actor = null): array
    {
        $order->loadMissing('items');
        $tz = config('app.timezone');
        $quantity = (int) $order->items->sum('quantity');

        $description = match ($event) {
            DiscordWebhook::PLACED => '**'.self::escape($order->firstName()).'** fez um pedido de '.self::countLabel($quantity).'. Aguardando pagamento.',
            DiscordWebhook::CANCELED => 'O pedido de **'.self::escape($order->firstName()).'** foi cancelado'.($actor ? ' por **'.self::escape($actor).'**' : '').'.',
            DiscordWebhook::PAID => '**'.self::escape($order->firstName()).'** pagou o pedido. Libere os itens no servidor.',
            default => '',
        };

        $fields = [
            self::field('Jogador', self::escape($order->customer_name), true),
            // <@id> mostra o perfil clicável; allowed_mentions vazio impede que a pessoa seja notificada.
            self::field('Discord', "<@{$order->discord_id}>\n`{$order->discord_id}`", true),
            // Entre crases: o Discord mostra os asteriscos da máscara como texto, e não como negrito.
            self::field('CPF', self::code($order->maskedCpf()), true),
        ];

        if ($order->character_id) {
            $fields[] = self::field('ID do personagem', self::code($order->character_id), true);
        }
        if ($email = $order->maskedEmail()) {
            $fields[] = self::field('E-mail', self::code($email), true);
        }
        if ($phone = $order->maskedPhone()) {
            $fields[] = self::field('Telefone', self::code($phone), true);
        }

        $list = $order->items
            ->map(fn (OrderItem $i) => "**{$i->quantity}×** ".self::escape(Str::limit($i->product_name, 60)).' — '.$i->formattedTotal().' · '.self::escape($i->category_name))
            ->implode("\n");

        $fields[] = self::field('Itens', $list);
        if ($order->hasDiscount()) {
            $fields[] = self::field('Cupom', self::code((string) $order->couponLabel())."\n− {$order->formattedDiscount()}", true);
        }
        $fields[] = self::field('Total', $order->formattedTotal(), true);

        if ($event === DiscordWebhook::PAID) {
            $payment = implode(' · ', array_filter([$order->paymentProviderLabel() ?? '—', $order->paymentMethodLabel(), $order->payment_nsu ?? $order->payment_ref]));
            $fields[] = self::field('Pagamento', self::escape($payment), true);
        }

        $when = match ($event) {
            DiscordWebhook::PAID => $order->paid_at,
            DiscordWebhook::CANCELED => $order->canceled_at,
            default => $order->created_at,
        } ?? now();

        $fields[] = self::field('Data e horário', $when->copy()->timezone($tz)->format('d/m/Y \à\s H:i:s'), true);

        return [
            'username' => Str::limit((string) config('services.discord.username'), 80, ''),
            'allowed_mentions' => ['parse' => []],
            'embeds' => [[
                'author' => ['name' => Str::limit(app(StoreSettings::class)->name().' · Pedidos', 250)],
                'title' => Str::limit((self::TITLES[$event] ?? 'Pedido')." · {$order->code}", 250),
                'description' => Str::limit($description, 4000),
                'color' => self::COLORS[$event] ?? self::COLORS[DiscordWebhook::PLACED],
                'fields' => $fields,
                'footer' => ['text' => "Pedido {$order->code} · {$order->statusLabel()}"],
                'timestamp' => $when->toIso8601String(),
            ]],
        ];
    }

    /** Mensagem do botão "Enviar teste" do painel. */
    public static function test(string $event, ?string $adminName = null): array
    {
        $label = DiscordWebhook::label($event);

        return [
            'username' => Str::limit((string) config('services.discord.username'), 80, ''),
            'allowed_mentions' => ['parse' => []],
            'embeds' => [[
                'author' => ['name' => Str::limit(app(StoreSettings::class)->name().($event === DiscordWebhook::TOPUP ? ' · Créditos' : ' · Pedidos'), 250)],
                'title' => "Teste · {$label}",
                'description' => "Webhook “{$label}” configurado corretamente. As mensagens deste evento chegarão aqui.",
                'color' => $event === DiscordWebhook::TOPUP ? TopupEmbed::COLOR : (self::COLORS[$event] ?? self::COLORS[DiscordWebhook::PLACED]),
                'fields' => [
                    self::field('Solicitado por', self::escape($adminName ?? 'Sistema'), true),
                    self::field('Data e horário', now()->timezone(config('app.timezone'))->format('d/m/Y \à\s H:i:s'), true),
                ],
                'timestamp' => now()->toIso8601String(),
            ]],
        ];
    }

    public static function field(string $name, string $value, bool $inline = false): array
    {
        return [
            'name' => Str::limit($name, 250),
            'value' => Str::limit($value === '' ? '—' : $value, 1000),
            'inline' => $inline,
        ];
    }

    /** Escapa a formatação do Discord (*, _, ~, `, |, >) e links mascarados ([texto](url)). */
    public static function escape(string $value): string
    {
        return preg_replace('/([\\\\*_~`|>\[\]()])/', '\\\\$1', $value) ?? $value;
    }

    /** Texto literal no Discord (sem formatação). */
    private static function code(string $value): string
    {
        return '`'.str_replace('`', "'", $value).'`';
    }

    private static function countLabel(int $quantity): string
    {
        return $quantity === 1 ? '1 item' : "{$quantity} itens";
    }
}
