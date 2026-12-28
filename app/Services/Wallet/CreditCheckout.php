<?php

namespace App\Services\Wallet;

use App\Events\OrderPaid;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\DiscordWebhook;
use App\Models\Order;
use App\Models\WalletTransaction;
use App\Services\Cart\Cart;
use App\Services\Coupons\CouponException;
use App\Services\Coupons\CouponRules;
use App\Services\Orders\OrderNotifier;
use App\Services\Orders\OrderPlacer;
use Illuminate\Support\Facades\DB;

/**
 * Pedido pago com Tropical Points: cria o pedido, desconta do saldo e marca como pago, tudo na mesma
 * transação do banco (com o jogador travado). Se faltar saldo, nada é gravado.
 */
class CreditCheckout
{
    public function __construct(
        private Cart $cart,
        private OrderPlacer $placer,
        private Wallet $wallet,
        private OrderNotifier $notifier,
        private CouponRules $couponRules,
    ) {}

    /**
     * @param  array{name: string, cpf: string, cpf_last_digits: string, email: string, phone: ?string, character_id: ?string}  $profile
     *
     * @throws InsufficientBalance
     * @throws CouponException
     */
    public function purchase(Customer $customer, array $profile, ?string $ip, ?string $couponCode = null): ?Order
    {
        if ($this->cart->isEmpty()) {
            return null;
        }

        $order = DB::transaction(function () use ($customer, $profile, $ip, $couponCode) {
            $locked = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $subtotal = $this->cart->totalCents(); // preços lidos do banco
            $coupon = null;

            if (filled($couponCode)) {
                // Cupom travado e conferido de novo: duas compras não usam a última vaga ao mesmo tempo.
                $coupon = Coupon::where('code', Coupon::normalize($couponCode))->lockForUpdate()->first();
                $this->couponRules->assertUsable($coupon, $locked, $subtotal);
            }

            $total = $subtotal - ($coupon?->discountFor($subtotal) ?? 0);

            if ($locked->balance_cents < $total) {
                throw new InsufficientBalance($total - $locked->balance_cents);
            }

            // Os dados informados ficam salvos na conta para as próximas compras.
            $locked->fill($profile)->save();

            $order = $this->placer->create([
                'customer_name' => $profile['name'],
                'customer_cpf' => $profile['cpf'],
                'discord_id' => $locked->discord_id,
                'character_id' => $profile['character_id'],
                'customer_email' => $profile['email'],
                'customer_phone' => $profile['phone'],
            ], $ip, $locked->id, $coupon);

            if (! $order) {
                return null;
            }

            // Cupom de 100%: nada a descontar do saldo.
            $entry = $order->total_cents > 0
                ? $this->wallet->debit($locked, $order->total_cents, WalletTransaction::PURCHASE, "Pedido {$order->code}", order: $order)
                : null;

            $order->forceFill([
                'status' => Order::STATUS_PAID,
                'payment_provider' => Order::PROVIDER_CREDITS,
                'payment_ref' => $entry ? (string) $entry->id : null,
                'paid_at' => now(),
            ])->save();

            return $order;
        });

        if (! $order) {
            return null;
        }

        $this->cart->clear();
        $customer->refresh();

        $this->notifier->notify($order, DiscordWebhook::PLACED);
        $this->notifier->notify($order, DiscordWebhook::PAID);
        OrderPaid::dispatch($order); // ponto de extensão (ex.: entrega automática no servidor)

        return $order;
    }
}
