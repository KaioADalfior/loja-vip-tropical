<?php

namespace App\Services\Wallet;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Topup;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Ponto ÚNICO que mexe no saldo de Tropical Points (guardado em centavos: 1 TPP = 100).
 *
 * Cada movimento trava a linha do jogador, grava um lançamento no extrato e atualiza o saldo na
 * mesma transação do banco: duas compras ao mesmo tempo não gastam o mesmo crédito, e o saldo é
 * sempre igual à soma do extrato.
 */
class Wallet
{
    public function credit(Customer $customer, int $cents, string $type, string $description, ?Topup $topup = null, ?Order $order = null, ?Admin $admin = null): WalletTransaction
    {
        if ($cents <= 0) {
            throw new InvalidArgumentException('O crédito precisa ser maior que zero.');
        }

        return $this->move($customer, $cents, $type, $description, $topup, $order, $admin);
    }

    /** @throws InsufficientBalance */
    public function debit(Customer $customer, int $cents, string $type, string $description, ?Order $order = null, ?Admin $admin = null): WalletTransaction
    {
        if ($cents <= 0) {
            throw new InvalidArgumentException('O débito precisa ser maior que zero.');
        }

        return $this->move($customer, -$cents, $type, $description, null, $order, $admin);
    }

    private function move(Customer $customer, int $delta, string $type, string $description, ?Topup $topup, ?Order $order, ?Admin $admin): WalletTransaction
    {
        abort_unless(array_key_exists($type, WalletTransaction::TYPES), 500, 'Tipo de lançamento desconhecido.');

        $entry = DB::transaction(function () use ($customer, $delta, $type, $description, $topup, $order, $admin) {
            $locked = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $balance = $locked->balance_cents + $delta;

            if ($balance < 0) {
                throw new InsufficientBalance(-$balance);
            }

            $locked->forceFill(['balance_cents' => $balance])->save();

            return WalletTransaction::create([
                'customer_id' => $locked->id,
                'type' => $type,
                'amount_cents' => $delta,
                'balance_after_cents' => $balance,
                'description' => mb_substr($description, 0, 255),
                'topup_id' => $topup?->id,
                'order_id' => $order?->id,
                'admin_id' => $admin?->id,
            ]);
        });

        $customer->forceFill(['balance_cents' => $entry->balance_after_cents])->syncOriginalAttribute('balance_cents');

        return $entry;
    }
}
