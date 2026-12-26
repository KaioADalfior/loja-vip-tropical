<?php

namespace Tests\Feature;

use App\Http\Controllers\Store\CheckoutController;
use App\Models\Order;
use App\Models\Product;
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
        $this->post('/carrinho', ['produto' => 'vortex-gt-r', 'comprar' => '1'])->assertRedirect('/finalizar');
        $this->get('/finalizar')->assertOk()->assertSee('Seus dados')->assertSee('Vortex GT-R');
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
        $this->get('/finalizar')->assertRedirect('/carrinho');
        $this->post('/finalizar', self::customer())->assertRedirect('/carrinho');
        $this->assertSame(0, Order::count());
    }

    // ------------------------------------------------------------- Finalização

    public function test_pedido_registrado_com_dados_criptografados_e_precos_do_banco(): void
    {
        $this->addToCart('vortex-gt-r', 2);
        $this->addToCart('falcon-executivo');

        $response = $this->post('/finalizar', self::customer() + ['total_cents' => 1, 'status' => 'paid']); // campos extras são ignorados

        $order = Order::with('items')->firstOrFail();
        $response->assertRedirect("/pedido/{$order->code}");

        $this->assertMatchesRegularExpression('/^DTR-[2-9A-HJ-NP-Z]{6}$/', $order->code);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame('Gustavo Dias Vieira', $order->customer_name);
        $this->assertSame('52998224725', $order->customer_cpf);
        $this->assertSame('gustavo@exemplo.com', $order->customer_email);
        $this->assertSame('11987654321', $order->customer_phone);
        $this->assertSame(2 * 8990 + 19990, $order->total_cents);
        $this->assertCount(2, $order->items);
        $this->assertSame('Carros › Carros VIP', $order->items->firstWhere('product_name', 'Vortex GT-R')->category_name);
        $this->assertNotNull($order->consented_at);

        // No banco, CPF/e-mail/telefone não ficam em texto puro.
        $raw = DB::table('orders')->first();
        $this->assertStringNotContainsString('52998224725', $raw->customer_cpf);
        $this->assertStringNotContainsString('gustavo@', (string) $raw->customer_email);
        $this->assertStringNotContainsString('98765', (string) $raw->customer_phone);
        $this->assertArrayNotHasKey('customer_cpf', $order->toArray());

        // Carrinho esvaziado; sem pagamento, nada vai para o Discord.
        $this->assertEmpty(session(Cart::SESSION_KEY, []));
        Http::assertNothingSent();
    }

    public function test_pagina_do_pedido_so_para_quem_fez_e_com_dados_mascarados(): void
    {
        $this->addToCart('vortex-gt-r');
        $this->post('/finalizar', self::customer());
        $order = Order::firstOrFail();

        $this->get("/pedido/{$order->code}")
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee('Aguardando pagamento')
            ->assertSee('***.982.247-**')
            ->assertDontSee('529.982.247-25')
            ->assertDontSee('52998224725');

        // Outro visitante (sem a sessão) não vê o pedido, mesmo sabendo o código.
        $this->flushSession();
        session()->flush();
        $this->get("/pedido/{$order->code}")->assertNotFound();
    }

    public function test_validacao_dos_campos(): void
    {
        $this->addToCart('vortex-gt-r');

        $this->from('/finalizar')->post('/finalizar', self::customer([
            'customer_name' => 'Gustavo',
            'customer_cpf' => '111.111.111-11',
            'discord_id' => 'gustavo#1234',
            'character_id' => '<script>',
            'customer_email' => 'nao-e-email',
            'customer_phone' => '123',
            'consent' => null,
        ]))->assertRedirect('/finalizar')->assertSessionHasErrors([
            'customer_name', 'customer_cpf', 'discord_id', 'character_id', 'customer_email', 'customer_phone', 'consent',
        ]);

        $this->assertSame(0, Order::count());
    }

    public function test_campos_opcionais_podem_ficar_vazios(): void
    {
        $this->addToCart('vortex-gt-r');

        $this->post('/finalizar', self::customer(['character_id' => '', 'customer_phone' => '']))->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertNull($order->character_id);
        $this->assertNull($order->customer_phone);

        // E-mail é obrigatório (exigido pelo Mercado Pago para gerar o Pix).
        $this->post('/carrinho', ['produto' => 'vortex-gt-r']);
        $this->post('/finalizar', self::customer(['customer_email' => '']))->assertSessionHasErrors('customer_email');
    }

    public function test_formulario_mostra_mensagens_e_protege_contra_spam(): void
    {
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
        $this->addToCart('vortex-gt-r');
        $this->post('/finalizar', self::customer());

        Product::where('slug', 'vortex-gt-r')->update(['price_cents' => 100]);

        $this->assertSame(8990, Order::first()->items->first()->unit_price_cents);
    }

    public function test_codigo_do_pedido_fica_na_sessao(): void
    {
        $this->addToCart('vortex-gt-r');
        $this->post('/finalizar', self::customer());

        $this->assertSame([Order::first()->code], session(CheckoutController::SESSION_ORDERS));
    }
}
