<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\DiscordWebhook;
use App\Models\Order;
use App\Models\WalletTransaction;
use App\Services\Coupons\AppliedCoupon;
use App\Services\Discord\OrderEmbed;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Cupons de desconto: cadastro no painel (Dono) e uso na finalização do pedido com Tropical Points. */
class CouponTest extends TestCase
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
        return Admin::firstOrCreate(['email' => 'dono@teste.com'], ['name' => 'Kaio Dono', 'password' => 'SenhaForte123', 'role' => 'owner', 'is_active' => true]);
    }

    private function coupon(array $attributes = []): Coupon
    {
        return Coupon::create(array_merge(['code' => 'TROPICAL10', 'percent' => 10, 'is_active' => true], $attributes));
    }

    private function addToCart(string $slug = 'vortex-gt-r', int $qty = 1): void
    {
        $this->post('/carrinho', ['produto' => $slug, 'quantidade' => $qty]);
    }

    private function apply(string $code, array $extra = [])
    {
        return $this->post('/finalizar/cupom', ['coupon' => $code] + $extra);
    }

    private function pay(array $extra = [])
    {
        return $this->post('/finalizar', CartAndCheckoutTest::customer($extra));
    }

    private function otherCustomer(int $balance = 100000): Customer
    {
        return $this->makeCustomer(['discord_id' => '876543210987654321', 'discord_username' => 'outro'], $balance);
    }

    // ------------------------------------------------------------- Painel

    public function test_dono_cria_cupom_com_codigo_normalizado(): void
    {
        $this->actingAs($this->owner(), 'admin');

        $this->post('/painel/cupons', [
            'code' => ' tropical 10 ', 'percent' => '15', 'description' => 'Inauguração', 'is_active' => '1',
            'max_uses' => '100', 'max_uses_per_customer' => '1', 'min_order' => '50,00',
            'starts_at' => '', 'expires_at' => '2027-01-31T23:59',
        ])->assertRedirect('/painel/cupons')->assertSessionHas('success');

        $coupon = Coupon::firstOrFail();
        $this->assertSame('TROPICAL10', $coupon->code);
        $this->assertSame(15, $coupon->percent);
        $this->assertSame(100, $coupon->max_uses);
        $this->assertSame(1, $coupon->max_uses_per_customer);
        $this->assertSame(5000, $coupon->min_order_cents);
        $this->assertNull($coupon->starts_at);
        $this->assertSame('2027-01-31 23:59', $coupon->expires_at->format('Y-m-d H:i'));
        $this->assertSame($this->owner()->id, $coupon->created_by);
        $this->assertSame(1, AuditLog::where('event', 'coupon.created')->count());

        $this->get('/painel/cupons')->assertOk()->assertSee('TROPICAL10')->assertSee('15%')->assertSee('a partir de 50 TPP')->assertSee('Ativo');
    }

    public function test_validacoes_do_cadastro(): void
    {
        $this->actingAs($this->owner(), 'admin');
        $this->coupon(['code' => 'JAEXISTE']);

        $this->from('/painel/cupons/create')->post('/painel/cupons', [
            'code' => 'jaexiste', 'percent' => '150', 'min_order' => 'abc',
            'starts_at' => '2027-02-01T10:00', 'expires_at' => '2027-01-01T10:00',
        ])->assertSessionHasErrors(['code', 'percent', 'min_order_cents', 'expires_at']);

        $this->post('/painel/cupons', ['code' => 'DESCONTO 10%', 'percent' => '10'])->assertSessionHasErrors('code');
        $this->post('/painel/cupons', ['code' => 'AB', 'percent' => '0'])->assertSessionHasErrors(['code', 'percent']);
        $this->assertSame(1, Coupon::count());
    }

    public function test_administrador_comum_nao_mexe_em_cupons(): void
    {
        $coupon = $this->coupon();
        $admin = Admin::create(['name' => 'Moderador', 'email' => 'mod@teste.com', 'password' => 'SenhaForte123', 'role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin, 'admin');

        $this->get('/painel/cupons')->assertForbidden();
        $this->get('/painel/cupons/create')->assertForbidden();
        $this->post('/painel/cupons', ['code' => 'HACK100', 'percent' => '100'])->assertForbidden();
        $this->put("/painel/cupons/{$coupon->id}", ['code' => 'HACK100', 'percent' => '100'])->assertForbidden();
        $this->delete("/painel/cupons/{$coupon->id}")->assertForbidden();
        $this->get('/painel')->assertOk()->assertDontSee('/painel/cupons');

        $this->assertSame(10, $coupon->fresh()->percent);
        $this->assertSame(1, Coupon::count());
    }

    public function test_situacao_de_cada_cupom_no_painel(): void
    {
        $this->actingAs($this->owner(), 'admin');
        $this->coupon(['code' => 'VALENDO']);
        $this->coupon(['code' => 'DESLIGADO', 'is_active' => false]);
        $this->coupon(['code' => 'VENCIDO', 'expires_at' => now()->subDay()]);
        $this->coupon(['code' => 'FUTURO', 'starts_at' => now()->addDay()]);
        $esgotado = $this->coupon(['code' => 'ESGOTADO', 'max_uses' => 1]);
        $order = Order::create(CartAndCheckoutTest::placerData() + ['code' => 'DTR-AAAAAA', 'status' => Order::STATUS_PAID, 'cpf_last_digits' => '25', 'total_cents' => 100, 'coupon_id' => $esgotado->id, 'coupon_code' => 'ESGOTADO', 'coupon_percent' => 10, 'discount_cents' => 10, 'consented_at' => now()]);

        $states = Coupon::withUses()->get()->mapWithKeys(fn (Coupon $c) => [$c->code => $c->state()]);
        $this->assertSame([
            'VALENDO' => Coupon::STATE_ACTIVE, 'DESLIGADO' => Coupon::STATE_INACTIVE, 'VENCIDO' => Coupon::STATE_EXPIRED,
            'FUTURO' => Coupon::STATE_SCHEDULED, 'ESGOTADO' => Coupon::STATE_EXHAUSTED,
        ], $states->all());

        $this->get('/painel/cupons')->assertOk()
            ->assertSee('Desativado')->assertSee('Agendado')->assertSee('Expirado')
            ->assertSee('Esgotado')->assertSee('Cupons valendo agora');

        // Estorno devolve o uso: deixa de estar esgotado.
        $order->forceFill(['status' => Order::STATUS_REFUNDED])->save();
        $this->assertSame(Coupon::STATE_ACTIVE, $esgotado->fresh()->state());
    }

    public function test_cupom_usado_nao_pode_ser_excluido_mas_pode_ser_desativado(): void
    {
        $this->actingAs($this->owner(), 'admin');
        $novo = $this->coupon(['code' => 'NOVO']);
        $usado = $this->coupon(['code' => 'USADO']);
        Order::create(CartAndCheckoutTest::placerData() + ['code' => 'DTR-BBBBBB', 'status' => Order::STATUS_PAID, 'cpf_last_digits' => '25', 'total_cents' => 100, 'coupon_id' => $usado->id, 'coupon_code' => 'USADO', 'coupon_percent' => 10, 'consented_at' => now()]);

        $this->delete("/painel/cupons/{$novo->id}")->assertRedirect('/painel/cupons');
        $this->assertNull($novo->fresh());

        $this->from('/painel/cupons')->delete("/painel/cupons/{$usado->id}")->assertSessionHas('error');
        $this->assertNotNull($usado->fresh());

        $this->put("/painel/cupons/{$usado->id}", ['code' => 'USADO', 'percent' => '10', 'is_active' => '0'])->assertRedirect('/painel/cupons');
        $this->assertFalse($usado->fresh()->is_active);
        $this->assertSame(1, AuditLog::where('event', 'coupon.updated')->count());

        $this->get("/painel/cupons/{$usado->id}/edit")->assertOk()->assertSee('DTR-BBBBBB')->assertSee('Desativado');
    }

    // ------------------------------------------------------------- Finalização

    public function test_aplicar_cupom_mostra_o_desconto_e_o_novo_total(): void
    {
        $this->loginCustomer();
        $this->coupon();
        $this->addToCart('vortex-gt-r', 2); // 180 TPP

        $this->get('/finalizar')->assertOk()->assertSee('Cupom de desconto')->assertSee('Pagar 180 TPP');

        $this->apply(' tropical10 ', ['customer_name' => 'Nome Digitado Agora', 'consent' => '1'])
            ->assertRedirect('/finalizar')
            ->assertSessionHas(AppliedCoupon::SESSION_KEY, 'TROPICAL10')
            ->assertSessionHasInput('customer_name', 'Nome Digitado Agora'); // o que foi digitado não se perde

        $this->get('/finalizar')->assertOk()
            ->assertSee('TROPICAL10')->assertSee('10% de desconto')
            ->assertSee('Subtotal')->assertSee('180 TPP')
            ->assertSee('− 18 TPP', false)
            ->assertSee('Pagar 162 TPP')
            ->assertSee('Remover');
    }

    public function test_codigo_invalido_mostra_erro_e_limita_tentativas(): void
    {
        $customer = $this->loginCustomer();
        RateLimiter::clear('coupon-failures:'.$customer->id);
        $this->addToCart();

        $this->apply('NAOEXISTE')->assertRedirect('/finalizar');
        $this->get('/finalizar')->assertSee('Cupom inválido. Confira o código.')->assertSee('value="NAOEXISTE"', false);
        $this->assertNull(session(AppliedCoupon::SESSION_KEY));

        for ($i = 0; $i < 9; $i++) {
            $this->apply('CHUTE'.$i);
        }

        // Mesmo um cupom válido fica bloqueado por alguns minutos depois de muitas tentativas erradas.
        $this->coupon();
        $this->apply('TROPICAL10')->assertSessionHasErrorsIn('coupon', 'coupon');
        $this->assertNull(session(AppliedCoupon::SESSION_KEY));
        $this->assertStringContainsString('Muitas tentativas', session('errors')->getBag('coupon')->first('coupon'));

        RateLimiter::clear('coupon-failures:'.$customer->id);
    }

    public function test_compra_com_cupom_desconta_o_valor_certo_e_registra_no_pedido(): void
    {
        config(['services.discord.enabled' => true, 'services.discord.queue' => false]);
        DiscordWebhook::create(['event' => DiscordWebhook::PAID, 'url' => 'https://discord.com/api/webhooks/333333333333333333/PagoPagoPagoPagoPagoPagoPago03']);

        $customer = $this->loginCustomer();
        $coupon = $this->coupon(['percent' => 15]);
        $this->addToCart('vortex-gt-r');      // 90 TPP
        $this->addToCart('falcon-executivo'); // 199,90 → subtotal 289,80
        $this->apply('TROPICAL10');

        $this->pay()->assertRedirect()->assertSessionHas('notice');

        $order = Order::firstOrFail();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame(29000, $order->subtotal_cents);
        $this->assertSame(4350, $order->discount_cents);           // 15% de 290 = 43,50 TPP
        $this->assertSame(29000 - 4350, $order->total_cents);
        $this->assertSame($coupon->id, $order->coupon_id);
        $this->assertSame('TROPICAL10', $order->coupon_code);
        $this->assertSame(15, $order->coupon_percent);

        $this->assertSame(100000 - 24650, $customer->fresh()->balance_cents);
        $this->assertSame(-24650, WalletTransaction::where('type', WalletTransaction::PURCHASE)->value('amount_cents'));
        $this->assertNull(session(AppliedCoupon::SESSION_KEY)); // cupom sai da sessão depois da compra

        $this->get("/pedido/{$order->code}")->assertOk()
            ->assertSee('Cupom TROPICAL10 (15%)')->assertSee('− 43,50 TPP', false)->assertSee('246,50 TPP');

        $embed = OrderEmbed::make($order->fresh(), DiscordWebhook::PAID);
        $fields = collect($embed['embeds'][0]['fields']);
        $cupom = $fields->firstWhere('name', 'Cupom');
        $this->assertNotNull($cupom);
        $this->assertStringContainsString('TROPICAL10 (15%)', $cupom['value']);
        $this->assertSame('246,50 TPP', $fields->firstWhere('name', 'Total')['value']);

        $this->actingAs($this->owner(), 'admin')->get("/painel/pedidos/{$order->id}")
            ->assertSee('Subtotal')->assertSee('TROPICAL10 (15%)')->assertSee('− 43,50 TPP', false);
        $this->get('/painel/pedidos')->assertSee('cupom TROPICAL10');
        $this->get('/painel/cupons')->assertSee('43,50 TPP'); // descontos concedidos
    }

    public function test_limite_por_jogador_e_estorno_devolve_o_uso(): void
    {
        $customer = $this->loginCustomer();
        $this->coupon(['max_uses_per_customer' => 1]);

        $this->addToCart();
        $this->apply('TROPICAL10');
        $this->pay();
        $first = Order::firstOrFail();
        $this->assertSame('TROPICAL10', $first->coupon_code);

        $this->addToCart();
        $this->apply('TROPICAL10')->assertSessionHasErrorsIn('coupon', ['coupon' => 'Você já usou este cupom.']);

        // O Dono estorna o primeiro pedido: o jogador pode usar o cupom de novo.
        $this->actingAs($this->owner(), 'admin')->post("/painel/pedidos/{$first->id}/estornar")->assertSessionHas('success');
        $this->actingAs($customer->fresh(), 'customer');
        $this->apply('TROPICAL10')->assertSessionHasNoErrors()->assertSessionHas(AppliedCoupon::SESSION_KEY, 'TROPICAL10');
    }

    public function test_limite_total_de_usos(): void
    {
        $this->coupon(['max_uses' => 1, 'max_uses_per_customer' => null]);

        $this->loginCustomer();
        $this->addToCart();
        $this->apply('TROPICAL10');
        $this->pay();
        $this->assertSame(1, Order::whereNotNull('coupon_id')->count());

        $this->actingAs($this->otherCustomer(), 'customer');
        $this->addToCart();
        $this->apply('TROPICAL10')->assertSessionHasErrorsIn('coupon', ['coupon' => 'Este cupom já atingiu o limite de usos.']);
    }

    public function test_regras_de_validade_e_compra_minima(): void
    {
        $this->loginCustomer();
        $this->addToCart(); // 90 TPP

        $this->coupon(['code' => 'MINIMO', 'min_order_cents' => 10000]);
        $this->coupon(['code' => 'VENCIDO', 'expires_at' => now()->subMinute()]);
        $this->coupon(['code' => 'FUTURO', 'starts_at' => now()->addHour()]);
        $this->coupon(['code' => 'DESLIGADO', 'is_active' => false]);

        $this->apply('MINIMO')->assertSessionHasErrorsIn('coupon', ['coupon' => 'Este cupom vale para compras a partir de 100 TPP.']);
        $this->apply('VENCIDO')->assertSessionHasErrorsIn('coupon', ['coupon' => 'Este cupom expirou.']);
        $this->apply('FUTURO')->assertSessionHasErrorsIn('coupon', ['coupon' => 'Este cupom ainda não está valendo.']);
        $this->apply('DESLIGADO')->assertSessionHasErrorsIn('coupon', ['coupon' => 'Cupom inválido. Confira o código.']);

        // Com mais itens, o mínimo é atingido.
        $this->addToCart('vortex-gt-r');
        $this->apply('MINIMO')->assertSessionHasNoErrors();
    }

    public function test_cupom_que_deixa_de_valer_antes_do_pagamento_nao_cobra_nada(): void
    {
        $customer = $this->loginCustomer();
        $coupon = $this->coupon();
        $this->addToCart();
        $this->apply('TROPICAL10');

        $coupon->update(['is_active' => false]); // desativado no painel enquanto o jogador está na tela

        $this->pay()->assertRedirect('/finalizar')
            ->assertSessionHas('cart_error')
            ->assertSessionHasErrorsIn('coupon', ['coupon' => 'Cupom inválido. Confira o código.']);

        $this->assertSame(0, Order::count());
        $this->assertSame(100000, $customer->fresh()->balance_cents);
        $this->assertNull(session(AppliedCoupon::SESSION_KEY));
        $this->get('/finalizar')->assertOk()->assertSee('Pagar 90 TPP'); // carrinho mantido, preço cheio
    }

    public function test_cupom_guardado_que_expirou_sai_da_tela_com_aviso(): void
    {
        $this->loginCustomer();
        $coupon = $this->coupon();
        $this->addToCart();
        $this->apply('TROPICAL10');

        $coupon->update(['expires_at' => now()->subMinute()]);

        $this->get('/finalizar')->assertOk()
            ->assertSee('O cupom TROPICAL10 foi removido: Este cupom expirou.')
            ->assertSee('Pagar 90 TPP');
        $this->assertNull(session(AppliedCoupon::SESSION_KEY));
    }

    public function test_remover_cupom(): void
    {
        $this->loginCustomer();
        $this->coupon();
        $this->addToCart();
        $this->apply('TROPICAL10');

        $this->post('/finalizar/cupom/remover', ['customer_name' => 'Fulano Digitado'])
            ->assertRedirect('/finalizar')->assertSessionHasInput('customer_name', 'Fulano Digitado');
        $this->assertNull(session(AppliedCoupon::SESSION_KEY));
        $this->get('/finalizar')->assertSee('Pagar 90 TPP');
    }

    public function test_desconto_permite_pagar_com_saldo_menor_que_o_preco_cheio(): void
    {
        $customer = $this->loginCustomer(balance: 8000); // 80 TPP
        $this->coupon(['code' => 'METADE', 'percent' => 50]);
        $this->addToCart(); // 90 TPP

        $this->get('/finalizar')->assertSee('Tropical Points insuficientes');

        $this->apply('METADE');
        $this->get('/finalizar')->assertDontSee('Tropical Points insuficientes')->assertSee('Pagar 45 TPP');

        $this->pay()->assertRedirect();
        $this->assertSame(8000 - 4500, $customer->fresh()->balance_cents);
    }

    public function test_cupom_de_100_por_cento_e_estorno_sem_valor(): void
    {
        $customer = $this->loginCustomer(balance: 1000);
        $this->coupon(['code' => 'GRATIS', 'percent' => 100]);
        $this->addToCart();
        $this->apply('GRATIS');

        $this->get('/finalizar')->assertSee('Confirmar pedido')->assertSee('0 TPP');
        $this->pay()->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame(0, $order->total_cents);
        $this->assertSame(9000, $order->discount_cents);
        $this->assertNull($order->payment_ref);
        $this->assertSame(1000, $customer->fresh()->balance_cents);
        $this->assertSame(0, WalletTransaction::where('type', WalletTransaction::PURCHASE)->count());

        $this->actingAs($this->owner(), 'admin')->post("/painel/pedidos/{$order->id}/estornar")->assertSessionHas('success');
        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $this->assertSame(1000, $customer->fresh()->balance_cents);
    }

    public function test_arredondamento_a_favor_da_loja(): void
    {
        $coupon = new Coupon(['percent' => 15]);

        // Desconto exato no centavo de TPP, arredondado para baixo.
        $this->assertSame(495, $coupon->discountFor(3300));   // 15% de 33 TPP = 4,95 TPP
        $this->assertSame(75, $coupon->discountFor(500));     // 15% de 5 TPP = 0,75 TPP
        $this->assertSame(1500, $coupon->discountFor(10000)); // 15% de 100 TPP = 15 TPP
        $this->assertSame(1048, $coupon->discountFor(6990));  // 15% de 69,90 = 10,485 → 10,48 TPP
        $this->assertSame(699, (new Coupon(['percent' => 10]))->discountFor(6990)); // 6,99 TPP
        $this->assertSame(3300, (new Coupon(['percent' => 100]))->discountFor(3300));
    }

    public function test_visitante_sem_login_nao_aplica_cupom(): void
    {
        $this->coupon();
        $this->addToCart();

        $this->post('/finalizar/cupom', ['coupon' => 'TROPICAL10'])->assertRedirect();
        $this->assertNull(session(AppliedCoupon::SESSION_KEY));
    }
}
