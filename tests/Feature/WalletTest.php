<?php

namespace Tests\Feature;

use App\Models\WalletTransaction;
use App\Services\Wallet\CreditSettings;
use App\Services\Wallet\InsufficientBalance;
use App\Services\Wallet\Wallet;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

/** Carteira de Tropical Points: saldo sempre igual ao extrato, sem saldo negativo e sem edição do extrato. */
class WalletTest extends TestCase
{
    public function test_credito_e_debito_geram_lancamentos_e_atualizam_o_saldo(): void
    {
        $customer = $this->makeCustomer();
        $wallet = app(Wallet::class);

        $wallet->credit($customer, 5000, WalletTransaction::TOPUP, 'Recarga REC-AAAAAA');
        $wallet->credit($customer, 500, WalletTransaction::BONUS, 'Bônus');
        $entry = $wallet->debit($customer, 2000, WalletTransaction::PURCHASE, 'Pedido DTR-AAAAAA');

        $this->assertSame(3500, $customer->balance_cents);
        $this->assertSame(3500, $customer->fresh()->balance_cents);
        $this->assertSame(-2000, $entry->amount_cents);
        $this->assertSame(3500, $entry->balance_after_cents);
        $this->assertSame(3500, (int) WalletTransaction::where('customer_id', $customer->id)->sum('amount_cents'));
    }

    public function test_saldo_nunca_fica_negativo(): void
    {
        $customer = $this->makeCustomer(balance: 1000);

        try {
            app(Wallet::class)->debit($customer, 1001, WalletTransaction::PURCHASE, 'Pedido');
            $this->fail('Deveria recusar por saldo insuficiente.');
        } catch (InsufficientBalance $e) {
            $this->assertSame(1, $e->missingCents);
            $this->assertSame('Tropical Points insuficientes: faltam 0,01 TPP.', $e->getMessage());
        }

        $this->assertSame(1000, $customer->fresh()->balance_cents);
        $this->assertSame(1, WalletTransaction::count());
    }

    public function test_dois_debitos_com_objeto_desatualizado_nao_gastam_o_mesmo_credito(): void
    {
        $customer = $this->makeCustomer(balance: 1000);
        $stale = $customer->replicate()->setRawAttributes($customer->getAttributes()); // mesma linha, saldo antigo em memória
        $stale->exists = true;

        app(Wallet::class)->debit($customer, 800, WalletTransaction::PURCHASE, 'Primeira compra');

        // O saldo é relido do banco com a linha travada: a segunda compra não usa o saldo antigo.
        $this->expectException(InsufficientBalance::class);
        app(Wallet::class)->debit($stale, 800, WalletTransaction::PURCHASE, 'Segunda compra');
    }

    public function test_credito_de_valor_zero_e_recusado(): void
    {
        $customer = $this->makeCustomer();

        $this->expectException(InvalidArgumentException::class);
        app(Wallet::class)->credit($customer, 0, WalletTransaction::TOPUP, 'x');
    }

    public function test_extrato_nao_pode_ser_alterado_nem_apagado(): void
    {
        $customer = $this->makeCustomer(balance: 1000);
        $entry = WalletTransaction::firstOrFail();

        try {
            $entry->update(['amount_cents' => 999999]);
            $this->fail('Lançamento não pode ser alterado.');
        } catch (LogicException) {
        }

        try {
            $entry->delete();
            $this->fail('Lançamento não pode ser apagado.');
        } catch (LogicException) {
        }

        $this->assertSame(1000, (int) DB::table('wallet_transactions')->value('amount_cents'));
        $this->assertSame(1000, $customer->fresh()->balance_cents);
    }

    public function test_saldo_nao_entra_por_formulario(): void
    {
        $customer = $this->makeCustomer();
        $customer->fill(['balance_cents' => 999999, 'is_blocked' => true, 'name' => 'Gustavo Dias'])->save();

        $this->assertSame(0, $customer->fresh()->balance_cents);
        $this->assertFalse($customer->fresh()->is_blocked);
        $this->assertSame('Gustavo Dias', $customer->fresh()->name);
    }

    public function test_bonus_por_faixa(): void
    {
        $credits = app(CreditSettings::class);
        $this->assertSame(0, $credits->bonusFor(10000)); // sem faixas: sem bônus

        $credits->save([1000, 2500], 500, 50000, [['min' => 5000, 'percent' => 10], ['min' => 10000, 'percent' => 15]]);

        $this->assertSame(0, $credits->bonusFor(4999));
        $this->assertSame(500, $credits->bonusFor(5000));
        $this->assertSame(1500, $credits->bonusFor(10000)); // maior faixa alcançada
        $this->assertSame([1000, 2500], $credits->packages());
        $this->assertSame(500, $credits->min());
        $this->assertSame(50000, $credits->max());
    }
}
