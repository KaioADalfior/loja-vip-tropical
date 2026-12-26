<?php

namespace Tests;

use App\Models\Customer;
use App\Models\WalletTransaction;
use App\Services\Wallet\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Todos os testes começam com o banco migrado e com o conteúdo demonstrativo. */
    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        // Nenhum teste fala com a internet de verdade (Discord, InfinitePay): tudo é simulado.
        Http::preventStrayRequests();
    }

    /** Jogador (conta do Discord) com saldo opcional, em centavos. */
    protected function makeCustomer(array $attributes = [], int $balance = 0): Customer
    {
        $customer = Customer::create(array_merge([
            'discord_id' => '123456789012345678',
            'discord_username' => 'gustavo.dias',
            'discord_name' => 'Gustavo',
        ], $attributes));

        if ($balance > 0) {
            app(Wallet::class)->credit($customer, $balance, WalletTransaction::ADJUSTMENT, 'Saldo inicial de teste');
        }

        return $customer->fresh();
    }

    /** Entra na loja como jogador (por padrão com R$ 1.000,00 em créditos). */
    protected function loginCustomer(?Customer $customer = null, int $balance = 100000): Customer
    {
        $customer ??= $this->makeCustomer(balance: $balance);
        $this->actingAs($customer, 'customer');

        return $customer;
    }
}
