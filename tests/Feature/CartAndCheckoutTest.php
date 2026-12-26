<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\WalletTransaction;
use App\Services\Cart\Cart;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class CartAndCheckoutTest extends TestCase
{
    public const CPF = '529.982.247-25';

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        RateLimiter::clear('checkout:127.0.0.1');
        RateLimiter::clear('checkout-day:127.0.0.1');
    }

    public static function customer(array $override = []): array
    {
        return array_merge([
            'customer_name' => '  Gustavo   Dias Vieira ',
            'customer_cpf' => self::CPF,
            'discord_id' => '123456789012345678',
            'character_id' => '4521',
            'customer_email' => 'Gustavo@Exemplo.com',
            'customer_phone' => '(11) 98765-4321',
            'consent' => '1',
        ], $override);
    }

    /**
     * Dados já normalizados (como o formulário deixa), para criar pedidos direto pelo OrderPlacer
     * nos testes do painel e do Discord (pedido "Aguardando pagamento", como os antigos).
     */
    public static function placerData(array $override = []): array
    {
        return array_merge([
            'customer_name' => 'Gustavo Dias Vieira',
            'customer_cpf' => '52998224725',
            'discord_id' => '123456789012345678',
            'character_id' => '4521',
            'customer_email' => 'gustavo@exemplo.com',
            'customer_phone' => '11987654321',
        ], $override);
    }

    private function addToCart(string $slug, int $qty = 1): void
    {
        $this->post('/carrinho', ['produto' => $slug, 'quantidade' => $qty]);
    }

    // ------------------------------------------------------------- Carrinho

    public function test_adicionar_ao_carrinho_e_ver_contador(): void
    {
        $this->from('/produtos/vortex-gt-r')->post('/carrinho', ['produto' => 'vortex-gt-r'])
            ->assertRedirect('/produtos/vortex-gt-r')
            ->assertSessionHas('cart_added');

        $this->addToCart('vortex-gt-r', 2);

        $this->get('/carrinho')->assertOk()->assertSee('Vortex GT-R')->assertSee('R$ 269,70'); // 3 × 89,90
        $this->get('/')->assertSee('class="cart-btn__count" aria-hidden="true">3<', false);
    }

    public function test_comprar_agora_leva_direto_para_a_finalizacao(): void
    {
        $this->loginCustomer();
        $this->post('/carrinho', ['produto' => 'vortex-gt-r', 'comprar' => '1'])->assertRedirect('/finalizar');
        $this->get('/finalizar')->assertOk()->assertSee('Seus dados')->assertSee('Vortex GT-R')->assertSee('Pagar R$ 89,90 com créditos');
    }

    public function test_finalizar_exige_login_com_discord_e_guarda_o_carrinho(): void
    {
        $this->addToCart('vortex-gt-r');

        $this->get('/finalizar')->assertRedirect(route('auth.discord', ['voltar' => '/finalizar']));
        $this->post('/finalizar', self::customer())->assertRedirect();
        $this->assertSame(0, Order::count());
        $this->assertSame(1, session(Cart::SESSION_KEY)['vortex-gt-r']);
        $this->get('/carrinho')->assertSee('Para finalizar, você entra com a sua conta do Discord.');
    }

    public function test_quantidade_e_limitada_e_alteravel(): void
    {
        $this->addToCart('vortex-gt-r', 9);
        $this->addToCart('vortex-gt-r', 5);
        $this->assertSame(Cart::MAX_QUANTITY, session(Cart::SESSION_KEY)['vortex-gt-r']);

        $this->patch('/carrinho/vortex-gt-r', ['quantidade' => 2])->assertRedirect('/carrinho');
        $this->assertSame(2, session(Cart::SESSION_KEY)['vortex-gt-r']);

        $this->patch('/carrinho/vortex-gt-r', ['quantidade' => 0]);
        $this->assertArrayNotHasKey('vortex-gt-r', session(Cart::SESSION_KEY));
    }

    public function test_produto_inativo_ou_inexistente_nao_entra_no_carrinho(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['is_active' => false]);

        $this->post('/carrinho', ['produto' => 'vortex-gt-r'])->assertSessionHas('cart_error');
        $this->post('/carrinho', ['produto' => 'nao-existe'])->assertSessionHas('cart_error');
        $this->post('/carrinho', ['produto' => '../etc'])->assertSessionHasErrors('produto');
        $this->assertEmpty(session(Cart::SESSION_KEY, []));
    }

    public function test_produto_desativado_depois_some_do_carrinho(): void
    {
        $this->addToCart('vortex-gt-r');
        $this->addToCart('falcon-executivo');
        Product::where('slug', 'vortex-gt-r')->update(['is_active' => false]);

        $this->get('/carrinho')->assertDontSee('Vortex GT-R')->assertSee('Falcon Executivo');
    }

    public function test_finalizar_com_carrinho_vazio_volta_ao_carrinho(): void
    {
        $this->loginCustomer();
        $this->get('/finalizar')->assertRedirect('/carrinho');
        $this->post('/finalizar', self::customer())->assertRedirect('/carrinho');
        $this->assertSame(0, Order::count());
    }

    // ------------------------------------------------------------- Finalização

    public function test_compra_paga_com_creditos_e_dados_criptografados(): void
    {
        $customer = $this->loginCustomer();
        $this->addToCart('vortex-gt-r', 2);
        $this->addToCart('falcon-executivo');

        $response = $this->post('/finalizar', self::customer() + ['total_cents' => 1, 'status' => 'pending_payment', 'discord_id' => '999999999999999999']); // campos extras são ignorados

        $order = Order::with('items')->firstOrFail();
        $response->assertRedirect("/pedido/{$order->code}");

        $this->assertMatchesRegularExpression('/^DTR-[2-9A-HJ-NP-Z]{6}$/', $order->code);
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame(Order::PROVIDER_CREDITS, $order->payment_provider);
        $this->assertNotNull($order->paid_at);
        $this->assertSame($customer->id, $order->customer_id);
        $this->assertSame('123456789012345678', $order->discord_id); // vem do login, nunca do formulário
        $this->assertSame('Gustavo Dias Vieira', $order->customer_name);
        $this->assertSame('52998224725', $order->customer_cpf);
        $this->assertSame('gustavo@exemplo.com', $order->customer_email);
        $this->assertSame('11987654321', $order->customer_phone);
        $this->assertSame(2 * 8990 + 19990, $order->total_cents);
        $this->assertCount(2, $order->items);
        $this->assertSame('Carros › Carros VIP', $order->items->firstWhere('product_name', 'Vortex GT-R')->category_name);
        $this->assertNotNull($order->consented_at);

        // Saldo descontado e lançamento no extrato.
        $this->assertSame(100000 - $order->total_cents, $customer->fresh()->balance_cents);
        $entry = WalletTransaction::where('type', WalletTransaction::PURCHASE)->firstOrFail();
        $this->assertSame(-$order->total_cents, $entry->amount_cents);
        $this->assertSame($order->id, $entry->order_id);
        $this->assertSame((string) $entry->id, $order->payment_ref);

        // No banco, CPF/e-mail/telefone não ficam em texto puro (pedido e conta).
        $raw = DB::table('orders')->first();
        $this->assertStringNotContainsString('52998224725', $raw->customer_cpf);
        $this->assertStringNotContainsString('gustavo@', (string) $raw->customer_email);
        $this->assertStringNotContainsString('98765', (string) $raw->customer_phone);
        $this->assertStringNotContainsString('52998224725', (string) DB::table('customers')->value('cpf'));
        $this->assertArrayNotHasKey('customer_cpf', $order->toArray());

        // Dados salvos na conta para a próxima compra; carrinho esvaziado; sem webhooks, nada vai ao Discord.
        $this->assertSame('Gustavo Dias Vieira', $customer->fresh()->name);
        $this->assertEmpty(session(Cart::SESSION_KEY, []));
        Http::assertNothingSent();
    }

    public function test_saldo_insuficiente_nao_cria_pedido_e_leva_para_a_recarga(): void
    {
        $customer = $this->loginCustomer(balance: 5000);
        $this->addToCart('vortex-gt-r'); // 89,90

        $this->get('/finalizar')->assertOk()
            ->assertSee('Faltam')->assertSee('R$ 39,90')
            ->assertSee('Carregar créditos')
            ->assertDontSee('com créditos</', false);

        $this->post('/finalizar', self::customer())
            ->assertRedirect('/finalizar')
            ->assertSessionHas('cart_error', 'Saldo insuficiente: faltam R$ 39,90 em créditos.');

        $this->assertSame(0, Order::count());
        $this->assertSame(5000, $customer->fresh()->balance_cents);
        $this->assertSame(1, WalletTransaction::count()); // só o saldo inicial
        $this->assertSame(1, session(Cart::SESSION_KEY)['vortex-gt-r']); // carrinho continua
    }

    public function test_dados_da_conta_preenchem_a_proxima_compra(): void
    {
        $this->loginCustomer($this->makeCustomer(['name' => 'Gustavo Dias Vieira', 'cpf' => '52998224725', 'email' => 'gustavo@exemplo.com'], 100000));
        $this->addToCart('vortex-gt-r');

        $this->get('/finalizar')->assertSee('value="Gustavo Dias Vieira"', false)->assertSee('value="529.982.247-25"', false);
    }

    public function test_pagina_do_pedido_so_para_quem_fez_e_com_dados_mascarados(): void
    {
        $this->loginCustomer();
        $this->addToCart('vortex-gt-r');
        $this->post('/finalizar', self::customer());
        $order = Order::firstOrFail();

        $this->get("/pedido/{$order->code}")
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee('Compra concluída!')
            ->assertSee('Pago com seus créditos.')
            ->assertSee('***.982.247-**')
            ->assertDontSee('529.982.247-25')
            ->assertDontSee('52998224725');

        // Outro jogador ou visitante não vê o pedido, mesmo sabendo o código.
        $this->actingAs($this->makeCustomer(['discord_id' => '876543210987654321', 'discord_username' => 'outro']), 'customer');
        $this->get("/pedido/{$order->code}")->assertNotFound();
        auth('customer')->logout();
        $this->flushSession();
        $this->get("/pedido/{$order->code}")->assertNotFound();
    }

    public function test_validacao_dos_campos(): void
    {
        $customer = $this->loginCustomer();
        $this->addToCart('vortex-gt-r');

        $this->from('/finalizar')->post('/finalizar', self::customer([
            'customer_name' => 'Gustavo',
            'customer_cpf' => '111.111.111-11',
            'character_id' => '<script>',
            'customer_email' => 'nao-e-email',
            'customer_phone' => '123',
            'consent' => null,
        ]))->assertRedirect('/finalizar')->assertSessionHasErrors([
            'customer_name', 'customer_cpf', 'character_id', 'customer_email', 'customer_phone', 'consent',
        ]);

        $this->assertSame(0, Order::count());
        $this->assertSame(100000, $customer->fresh()->balance_cents);
    }

    public function test_campos_opcionais_podem_ficar_vazios(): void
    {
        $this->loginCustomer();
        $this->addToCart('vortex-gt-r');

        $this->post('/finalizar', self::customer(['character_id' => '', 'customer_phone' => '']))->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertNull($order->character_id);
        $this->assertNull($order->customer_phone);

        // E-mail é obrigatório (contato sobre o pedido).
        $this->post('/carrinho', ['produto' => 'vortex-gt-r']);
        $this->post('/finalizar', self::customer(['customer_email' => '']))->assertSessionHasErrors('customer_email');
    }

    public function test_formulario_mostra_mensagens_e_protege_contra_spam(): void
    {
        $this->loginCustomer();
        $this->addToCart('vortex-gt-r');
        $this->from('/finalizar')->post('/finalizar', self::customer(['customer_cpf' => '123']));
        $this->get('/finalizar')->assertSee('Informe um CPF válido.')->assertSee('aria-invalid="true"', false);

        for ($i = 0; $i < 9; $i++) {
            $this->post('/finalizar', self::customer(['customer_cpf' => '123']));
        }
        $this->post('/finalizar', self::customer())->assertStatus(429);
    }

    public function test_preco_alterado_depois_nao_muda_o_pedido(): void
    {
        $this->loginCustomer();
        $this->addToCart('vortex-gt-r');
        $this->post('/finalizar', self::customer());

        Product::where('slug', 'vortex-gt-r')->update(['price_cents' => 100]);

        $this->assertSame(8990, Order::first()->items->first()->unit_price_cents);
    }

    public function test_jogador_bloqueado_perde_o_acesso(): void
    {
        $customer = $this->loginCustomer();
        $customer->forceFill(['is_blocked' => true])->save();
        $this->addToCart('vortex-gt-r');

        $this->post('/finalizar', self::customer())->assertRedirect('/')->assertSessionHas('cart_error');
        $this->assertSame(0, Order::count());
        $this->assertFalse(auth('customer')->check());
    }
}
