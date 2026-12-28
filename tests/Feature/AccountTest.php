<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Topup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Minha conta: saldo, extrato, pedidos, recargas e dados para as compras. */
class AccountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
    }

    public function test_mostra_saldo_extrato_pedidos_e_recargas(): void
    {
        $customer = $this->loginCustomer(balance: 20000);
        $this->post('/carrinho', ['produto' => 'vortex-gt-r']);
        $this->post('/finalizar', CartAndCheckoutTest::customer())->assertRedirect();
        Topup::create(['code' => 'REC-ABCDEF', 'customer_id' => $customer->id, 'amount_cents' => 2500, 'status' => 'pending']);
        $order = Order::firstOrFail();

        $this->actingAs($customer->fresh(), 'customer');
        $this->get('/minha-conta')->assertOk()
            ->assertSee('Olá, Gustavo!')
            ->assertSee('110 TPP') // 200 − 90
            ->assertSee('Extrato de Tropical Points')
            ->assertSee("Pedido {$order->code}")
            ->assertSee('− 90 TPP')
            ->assertSee('+ 200 TPP')
            ->assertSee('Minhas doações')->assertSee('doou R$ 25,00')
            ->assertSee($order->code)
            ->assertSee('REC-ABCDEF')
            ->assertSee('Aguardando pagamento');
    }

    public function test_atualiza_os_dados_com_validacao_e_criptografia(): void
    {
        $customer = $this->loginCustomer();

        $this->put('/minha-conta/dados', ['customer_name' => 'X', 'customer_cpf' => '123', 'customer_email' => 'x'])
            ->assertSessionHasErrors(['customer_name', 'customer_cpf', 'customer_email']);

        $this->put('/minha-conta/dados', [
            'customer_name' => 'Gustavo Dias Vieira', 'customer_cpf' => '529.982.247-25',
            'customer_email' => 'Gustavo@Exemplo.com', 'customer_phone' => '(11) 98765-4321', 'character_id' => '4521',
        ])->assertSessionHasNoErrors()->assertSessionHas('notice');

        $customer->refresh();
        $this->assertSame('52998224725', $customer->cpf);
        $this->assertSame('gustavo@exemplo.com', $customer->email);
        $this->assertSame('11987654321', $customer->phone);
        $this->assertTrue($customer->hasCompleteProfile());
        $this->assertStringNotContainsString('52998224725', DB::table('customers')->value('cpf'));
    }

    public function test_extrato_e_dados_sao_so_do_dono(): void
    {
        $this->get('/minha-conta')->assertRedirect();
        $this->put('/minha-conta/dados', ['customer_name' => 'Gustavo Dias'])->assertRedirect();
        $this->assertSame(0, DB::table('customers')->count());
    }
}
