<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\VipPlan;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Preços "quebrados" em Tropical Points (ex.: 69,90 TPP). Só as doações (reais) e o bônus delas
 * continuam inteiros.
 */
class FractionalPricesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        RateLimiter::clear('checkout:127.0.0.1');
        RateLimiter::clear('checkout-day:127.0.0.1');
    }

    private function owner(): Admin
    {
        return Admin::firstOrCreate(['email' => 'dono@teste.com'], ['name' => 'Dono', 'password' => 'SenhaForte123', 'role' => 'owner', 'is_active' => true]);
    }

    private function productPayload(array $override = []): array
    {
        return array_merge([
            'category_id' => Category::where('slug', 'carros-vip')->value('id'),
            'name' => 'Carro Quebrado', 'summary' => 'Resumo', 'description' => 'Descrição',
            'is_active' => '1', 'is_featured' => '0',
        ], $override);
    }

    public function test_produto_aceita_preco_com_centavos_com_virgula_ou_ponto(): void
    {
        $this->actingAs($this->owner(), 'admin');

        // Exatamente como no print: "69.90".
        $this->post('/painel/produtos', $this->productPayload(['price' => '69.90', 'compare_price' => '149,90']))
            ->assertRedirect('/painel/produtos')->assertSessionHasNoErrors();

        $product = Product::where('slug', 'carro-quebrado')->firstOrFail();
        $this->assertSame(6990, $product->price_cents);
        $this->assertSame(14990, $product->compare_price_cents);

        // O formulário volta com "69,90" e aceita teclado decimal.
        $this->get("/painel/produtos/{$product->id}/edit")->assertOk()
            ->assertSee('value="69,90"', false)->assertSee('value="149,90"', false)->assertSee('inputmode="decimal"', false);

        $this->put("/painel/produtos/{$product->id}", $this->productPayload(['price' => '1.249,50']))->assertSessionHasNoErrors();
        $this->assertSame(124950, $product->fresh()->price_cents);

        // Inteiro continua valendo, e texto inválido / 3 casas são recusados.
        $this->put("/painel/produtos/{$product->id}", $this->productPayload(['price' => '90']))->assertSessionHasNoErrors();
        $this->assertSame(9000, $product->fresh()->price_cents);
        $this->put("/painel/produtos/{$product->id}", $this->productPayload(['price' => '69,999']))->assertSessionHasErrors('price_cents');
        $this->put("/painel/produtos/{$product->id}", $this->productPayload(['price' => 'abc']))->assertSessionHasErrors('price_cents');

        // Loja mostra com centavos.
        Product::whereKey($product->id)->update(['price_cents' => 6990, 'compare_price_cents' => 14990]);
        $this->get('/produtos/carro-quebrado')->assertOk()->assertSee('69,90 TPP')->assertSee('149,90 TPP');
        $this->getJson('/api/v1/products/carro-quebrado')->assertJsonPath('data.price.points', 69.9)->assertJsonPath('data.price.cents', 6990);
    }

    public function test_plano_vip_cupom_e_ajuste_de_saldo_aceitam_centavos(): void
    {
        $this->actingAs($this->owner(), 'admin');

        $this->post('/painel/planos', [
            'name' => 'VIP Bronze', 'tier' => 'silver', 'icon' => 'medal', 'price' => '39,90', 'duration_days' => 30,
            'benefits' => "A\nB", 'is_active' => '1',
        ])->assertRedirect('/painel/planos')->assertSessionHasNoErrors();
        $this->assertSame(3990, VipPlan::where('slug', 'vip-bronze')->value('price_cents'));
        $this->get('/vip')->assertSee('39,90 TPP');

        $this->post('/painel/cupons', ['code' => 'MEIO', 'percent' => '10', 'min_order' => '49,90', 'is_active' => '1'])
            ->assertRedirect('/painel/cupons')->assertSessionHasNoErrors();
        $this->assertSame(4990, Coupon::where('code', 'MEIO')->value('min_order_cents'));

        $customer = $this->makeCustomer(balance: 1000);
        $this->post("/painel/jogadores/{$customer->id}/ajustar-saldo", ['direction' => 'credit', 'amount' => '15,50', 'reason' => 'Acerto de centavos'])
            ->assertSessionHas('success');
        $this->assertSame(2550, $customer->fresh()->balance_cents);
        $this->get("/painel/jogadores/{$customer->id}")->assertSee('25,50 TPP');
    }

    public function test_compra_de_produto_com_centavos_e_cupom_desconta_no_centavo(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['price_cents' => 6990]);
        Coupon::create(['code' => 'TROPICAL10', 'percent' => 10, 'is_active' => true]);
        $customer = $this->loginCustomer(balance: 10000); // 100 TPP

        $this->post('/carrinho', ['produto' => 'vortex-gt-r', 'quantidade' => 1]);
        $this->get('/finalizar')->assertOk()->assertSee('Pagar 69,90 TPP');

        $this->post('/finalizar/cupom', ['coupon' => 'TROPICAL10']);
        $this->get('/finalizar')->assertSee('− 6,99 TPP', false)->assertSee('Pagar 62,91 TPP');

        $this->post('/finalizar', CartAndCheckoutTest::customer())->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame(6990, $order->subtotal_cents);
        $this->assertSame(699, $order->discount_cents);   // 10% de 69,90 = 6,99 TPP
        $this->assertSame(6291, $order->total_cents);
        $this->assertSame(10000 - 6291, $customer->fresh()->balance_cents); // sobra 37,09 TPP
        $this->assertSame(-6291, WalletTransaction::where('type', WalletTransaction::PURCHASE)->value('amount_cents'));

        $this->get('/minha-conta')->assertSee('37,09 TPP');
        $this->get("/pedido/{$order->code}")->assertSee('62,91 TPP');
    }

    public function test_doacoes_continuam_em_reais_inteiros(): void
    {
        $this->actingAs($this->owner(), 'admin');
        $this->put('/painel/creditos', ['min' => '5,50', 'max' => '100'])->assertSessionHasErrors('min');
        $this->put('/painel/creditos', ['min' => '5', 'max' => '100', 'packages' => ['25,50']])->assertSessionHasErrors('packages.0');
    }
}
