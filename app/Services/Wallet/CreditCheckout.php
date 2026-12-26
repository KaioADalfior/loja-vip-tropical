<?php

namespace App\Services\Wallet;

use App\Events\OrderPaid;
use App\Models\Customer;
use App\Models\DiscordWebhook;
use App\Models\Order;
use App\Models\WalletTransaction;
use App\Services\Cart\Cart;
use App\Services\Orders\OrderNotifier;
use App\Services\Orders\OrderPlacer;
use Illuminate\Support\Facades\DB;

/**
 * Compra com créditos: cria o pedido, desconta do saldo e marca como pago, tudo na mesma
 * transação do banco (com o jogador travado). Se faltar saldo, nada é gravado.
 */
class CreditCheckout
{
    public function __construct(
        private Cart $cart,
        private OrderPlacer $placer,
        private Wallet $wallet,
        private OrderNotifier $notifier,
    ) {}

    /**
     * @param  array{name: string, cpf: string, cpf_last_digits: string, email: string, phone: ?string, character_id: ?string}  $profile
     *
     * @throws InsufficientBalance
     */
    public function purchase(Customer $customer, array $profile, ?string $ip): ?Order
    {
        if ($this->cart->isEmpty()) {
            return null;
        }

        $order = DB::transaction(function () use ($customer, $profile, $ip) {
            $locked = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $total = $this->cart->totalCents(); // preços lidos do banco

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
            ], $ip, $locked->id);

            if (! $order) {
                return null;
            }

            $entry = $this->wallet->debit($locked, $order->total_cents, WalletTransaction::PURCHASE, "Pedido {$order->code}", order: $order);

            $order->forceFill([
                'status' => Order::STATUS_PAID,
                'payment_provider' => Order::PROVIDER_CREDITS,
                'payment_ref' => (string) $entry->id,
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
