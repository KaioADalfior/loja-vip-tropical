<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Product;
use App\Support\DeliveryCode;
use InvalidArgumentException;
use Tests\TestCase;

/** Entrega automática no servidor FiveM: criação ao pagar, API do servidor, estorno e painel. */
class FivemDeliveryTest extends TestCase
{
    private const TOKEN = 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2';

    protected function setUp(): void
    {
        parent::setUp();
        config(['store.fivem.token' => self::TOKEN, 'store.fivem.allowed_ips' => []]);
    }

    private function owner(): Admin
    {
        return Admin::firstOrCreate(['email' => 'dono@teste.com'], ['name' => 'Kaio Dono', 'password' => 'SenhaForte123', 'role' => 'owner', 'is_active' => true]);
    }

    private function api(): array
    {
        return ['Authorization' => 'Bearer '.self::TOKEN, 'Accept' => 'application/json'];
    }

    /** Compra pelo site, como o jogador faz. */
    private function buy(string $slug = 'vortex-gt-r', int $qty = 1, array $data = []): Order
    {
        $this->loginCustomer();
        $this->post('/carrinho', ['produto' => $slug, 'quantidade' => $qty]);
        $this->post('/finalizar', CartAndCheckoutTest::customer($data))->assertSessionHasNoErrors();

        return Order::latest('id')->firstOrFail();
    }

    // ---------------------------------------------------------------- código de entrega

    public function test_codigo_de_entrega_valido_e_normalizado(): void
    {
        $this->assertSame('vip:Ouro:30;diamantes:500;veiculo:adder', DeliveryCode::normalize(' VIP:Ouro:30 ; diamantes:500 ;veiculo:ADDER '));
        $this->assertSame([], DeliveryCode::parse(''));
        $this->assertSame('VIP Ouro (60 dias) + 1.000 diamantes', DeliveryCode::describe('vip:Ouro:30;diamantes:500', 2));
        $this->assertSame([['type' => 'item', 'target' => 'dollar', 'amount' => 5000]], DeliveryCode::parse('item:dollar:5000'));
    }

    public function test_codigos_invalidos_sao_recusados(): void
    {
        foreach (['carro:adder', 'veiculo:', 'veiculo:add er', 'vip:Ouro', 'vip:Ouro:0', 'vip:Ouro:abc', 'diamantes:-5', 'dinheiro:1:2', 'item:dollar', "veiculo:adder'--", 'vip:Ouro:99999'] as $bad) {
            try {
                DeliveryCode::parse($bad);
                $this->fail("Deveria recusar {$bad}");
            } catch (InvalidArgumentException) {
                $this->assertFalse(DeliveryCode::isValid($bad));
            }
        }
    }

    public function test_painel_salva_e_valida_o_codigo_do_produto(): void
    {
        $product = Product::where('slug', 'vortex-gt-r')->firstOrFail();
        $this->actingAs($this->owner(), 'admin');

        $this->get("/painel/produtos/{$product->id}/edit")->assertOk()->assertSee('Código de entrega');

        $base = [
            'category_id' => $product->category_id, 'name' => $product->name, 'slug' => $product->slug, 'summary' => $product->summary,
            'description' => $product->description, 'price' => '90', 'is_active' => '1',
        ];

        $this->put("/painel/produtos/{$product->id}", $base + ['delivery_code' => 'carro:adder'])->assertSessionHasErrors('delivery_code');
        $this->assertNull($product->fresh()->delivery_code);

        $this->put("/painel/produtos/{$product->id}", $base + ['delivery_code' => ' veiculo:ADDER ; diamantes:100'])->assertSessionHasNoErrors();
        $this->assertSame('veiculo:adder;diamantes:100', $product->fresh()->delivery_code);
    }

    // ---------------------------------------------------------------- compra

    public function test_compra_cria_entrega_com_passaporte_e_discord(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['delivery_code' => 'veiculo:adder;diamantes:100']);

        $order = $this->buy(qty: 2);

        $this->assertTrue($order->isPaid());
        $delivery = Delivery::sole();
        $this->assertSame($order->id, $delivery->order_id);
        $this->assertSame('4521', $delivery->character_id);
        $this->assertSame('123456789012345678', $delivery->discord_id);
        $this->assertSame(2, $delivery->quantity);
        $this->assertSame(Delivery::PENDING, $delivery->status);

        $this->get("/pedido/{$order->code}")->assertOk()->assertSee('Entrega na cidade')->assertSee('A caminho');
    }

    public function test_produto_sem_codigo_nao_gera_entrega_e_passaporte_segue_opcional(): void
    {
        $this->loginCustomer();
        $this->post('/carrinho', ['produto' => 'vortex-gt-r']);
        $this->post('/finalizar', CartAndCheckoutTest::customer(['character_id' => '']))->assertSessionHasNoErrors();

        $this->assertSame(0, Delivery::count());
    }

    public function test_passaporte_e_obrigatorio_e_numerico_quando_ha_entrega(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['delivery_code' => 'veiculo:adder']);
        $this->loginCustomer();
        $this->post('/carrinho', ['produto' => 'vortex-gt-r']);

        $this->get('/finalizar')->assertOk()->assertSee('Os itens são entregues nele automaticamente.');
        $this->post('/finalizar', CartAndCheckoutTest::customer(['character_id' => '']))->assertSessionHasErrors('character_id');
        $this->post('/finalizar', CartAndCheckoutTest::customer(['character_id' => 'abc12']))->assertSessionHasErrors('character_id');
        $this->post('/finalizar', CartAndCheckoutTest::customer(['character_id' => '0']))->assertSessionHasErrors('character_id');
        $this->assertSame(0, Order::count());

        $this->post('/finalizar', CartAndCheckoutTest::customer(['character_id' => '77']))->assertSessionHasNoErrors();
        $this->assertSame('77', Delivery::sole()->character_id);
    }

    public function test_agendar_duas_vezes_nao_duplica(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['delivery_code' => 'veiculo:adder']);
        $order = $this->buy();

        $this->assertSame(0, app(\App\Services\Delivery\DeliveryScheduler::class)->schedule($order));
        $this->assertSame(1, Delivery::count());
    }

    // ---------------------------------------------------------------- API do servidor

    public function test_api_exige_token_e_ip(): void
    {
        $this->getJson('/api/fivem/entregas')->assertStatus(401);
        $this->getJson('/api/fivem/entregas', ['Authorization' => 'Bearer errado'])->assertStatus(401);
        $this->getJson('/api/fivem/entregas', $this->api())->assertOk();

        config(['store.fivem.allowed_ips' => ['10.0.0.9']]);
        $this->getJson('/api/fivem/entregas', $this->api())->assertStatus(403);
        config(['store.fivem.allowed_ips' => ['127.0.0.1']]);
        $this->getJson('/api/fivem/entregas', $this->api())->assertOk();

        config(['store.fivem.token' => '']);
        $this->getJson('/api/fivem/entregas', ['Authorization' => 'Bearer '])->assertStatus(503);
        config(['store.fivem.token' => 'curto']);
        $this->getJson('/api/fivem/entregas', ['Authorization' => 'Bearer curto'])->assertStatus(503);
    }

    public function test_fluxo_completo_da_api(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['delivery_code' => 'vip:Ouro:30']);
        $order = $this->buy();
        $id = Delivery::sole()->id;

        $this->getJson('/api/fivem/entregas', $this->api())->assertOk()
            ->assertJsonPath('data.0.id', $id)
            ->assertJsonPath('data.0.pedido', $order->code)
            ->assertJsonPath('data.0.passaporte', '4521')
            ->assertJsonPath('data.0.acoes.0', ['type' => 'vip', 'target' => 'Ouro', 'amount' => 30])
            ->assertJsonMissingPath('data.0.customer_cpf');

        // Reserva: só uma vez.
        $this->postJson("/api/fivem/entregas/{$id}/iniciar", [], $this->api())->assertOk()->assertJsonPath('data.status', 'processing');
        $this->postJson("/api/fivem/entregas/{$id}/iniciar", [], $this->api())->assertStatus(409);
        $this->getJson('/api/fivem/entregas', $this->api())->assertJsonCount(0, 'data');

        // Jogador fora da cidade: volta para a fila.
        $this->postJson("/api/fivem/entregas/{$id}/resultado", ['status' => 'retry', 'mensagem' => 'Jogador offline'], $this->api())->assertOk()->assertJsonPath('status', 'pending');
        $this->assertSame('Jogador offline', Delivery::find($id)->last_error);

        $this->postJson("/api/fivem/entregas/{$id}/iniciar", [], $this->api())->assertOk();
        $this->postJson("/api/fivem/entregas/{$id}/resultado", ['status' => 'delivered'], $this->api())->assertOk()->assertJsonPath('status', 'delivered');
        // Confirmar de novo não muda nada.
        $this->postJson("/api/fivem/entregas/{$id}/resultado", ['status' => 'delivered'], $this->api())->assertOk();

        $d = Delivery::find($id);
        $this->assertSame(Delivery::DELIVERED, $d->status);
        $this->assertSame(2, $d->attempts);
        $this->assertNotNull($d->delivered_at);
        $this->assertNull($d->last_error);

        // Entregue: não pode mais virar falha.
        $this->postJson("/api/fivem/entregas/{$id}/resultado", ['status' => 'failed'], $this->api())->assertStatus(409);
        $this->postJson("/api/fivem/entregas/{$id}/resultado", ['status' => 'qualquer'], $this->api())->assertStatus(422);
        $this->postJson('/api/fivem/entregas/999999/iniciar', [], $this->api())->assertStatus(404);
    }

    public function test_entrega_presa_em_andamento_volta_a_ser_oferecida(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['delivery_code' => 'diamantes:10']);
        $this->buy();
        $id = Delivery::sole()->id;

        $this->postJson("/api/fivem/entregas/{$id}/iniciar", [], $this->api())->assertOk();
        $this->getJson('/api/fivem/entregas', $this->api())->assertJsonCount(0, 'data');

        $this->travel(6)->minutes();
        $this->getJson('/api/fivem/entregas', $this->api())->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'processing');
        $this->postJson("/api/fivem/entregas/{$id}/iniciar", [], $this->api())->assertOk();
    }

    // ---------------------------------------------------------------- estorno e painel

    public function test_estorno_cancela_entregas_que_nao_aconteceram(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['delivery_code' => 'veiculo:adder']);
        $order = $this->buy();

        $this->actingAs($this->owner(), 'admin')->post("/painel/pedidos/{$order->id}/estornar")->assertSessionHas('success');

        $this->assertSame(Delivery::CANCELED, Delivery::sole()->status);
        $this->getJson('/api/fivem/entregas', $this->api())->assertJsonCount(0, 'data');
        $this->postJson('/api/fivem/entregas/'.Delivery::sole()->id.'/iniciar', [], $this->api())->assertStatus(409);
    }

    public function test_estorno_avisa_quando_o_item_ja_foi_entregue(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['delivery_code' => 'veiculo:adder']);
        $order = $this->buy();
        $id = Delivery::sole()->id;
        $this->postJson("/api/fivem/entregas/{$id}/iniciar", [], $this->api());
        $this->postJson("/api/fivem/entregas/{$id}/resultado", ['status' => 'delivered'], $this->api());

        $this->actingAs($this->owner(), 'admin')->post("/painel/pedidos/{$order->id}/estornar")
            ->assertSessionHas('success', fn (string $m) => str_contains($m, 'já foi entregue'));
        $this->assertSame(Delivery::DELIVERED, Delivery::sole()->status);
    }

    public function test_painel_mostra_reenvia_e_cancela_entregas(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['delivery_code' => 'veiculo:adder']);
        $order = $this->buy();
        $delivery = Delivery::sole();
        $this->actingAs($this->owner(), 'admin');

        $this->get("/painel/pedidos/{$order->id}")->assertOk()->assertSee('Entrega na cidade')->assertSee('Aguardando entrega')->assertSee('veiculo:adder');

        // Reenviar só vale para falha/cancelada.
        $this->post("/painel/pedidos/{$order->id}/entregas/{$delivery->id}/reenviar")->assertSessionHas('error');

        $this->post("/painel/pedidos/{$order->id}/entregas/{$delivery->id}/cancelar")->assertSessionHas('success');
        $this->assertSame(Delivery::CANCELED, $delivery->fresh()->status);

        $this->post("/painel/pedidos/{$order->id}/entregas/{$delivery->id}/reenviar")->assertSessionHas('success');
        $this->assertSame(Delivery::PENDING, $delivery->fresh()->status);

        // Entrega de outro pedido pelo endereço deste: 404.
        $other = Order::create(['code' => Order::newCode(), 'status' => Order::STATUS_PAID, 'customer_name' => 'X Y', 'customer_cpf' => '52998224725', 'cpf_last_digits' => '25', 'discord_id' => '1', 'subtotal_cents' => 0, 'total_cents' => 0, 'consented_at' => now()]);
        $this->post("/painel/pedidos/{$other->id}/entregas/{$delivery->id}/cancelar")->assertNotFound();
    }

    public function test_entregas_no_painel_respeitam_a_permissao_da_equipe(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['delivery_code' => 'veiculo:adder']);
        $order = $this->buy();
        $delivery = Delivery::sole();

        // Só "Pedidos": acompanha a entrega, mas não reenvia nem cancela.
        $viewer = Admin::create(['name' => 'Suporte', 'email' => 'suporte@teste.com', 'password' => 'SenhaForte123', 'role' => 'admin', 'is_active' => true, 'permissions' => ['orders']]);
        $this->actingAs($viewer, 'admin');
        $this->get("/painel/pedidos/{$order->id}")->assertOk()->assertSee('Aguardando entrega')->assertDontSee('Cancelar entrega');
        $this->post("/painel/pedidos/{$order->id}/entregas/{$delivery->id}/cancelar")->assertForbidden();
        $this->assertSame(Delivery::PENDING, $delivery->fresh()->status);

        // Com "Entregas na cidade": pode cancelar.
        $viewer->update(['permissions' => ['orders', 'orders.deliveries']]);
        $this->get("/painel/pedidos/{$order->id}")->assertSee('Cancelar entrega');
        $this->post("/painel/pedidos/{$order->id}/entregas/{$delivery->id}/cancelar")->assertSessionHas('success');
        $this->assertSame(Delivery::CANCELED, $delivery->fresh()->status);
    }

    public function test_reenviar_nao_funciona_em_pedido_estornado(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['delivery_code' => 'veiculo:adder']);
        $order = $this->buy();
        $this->actingAs($this->owner(), 'admin')->post("/painel/pedidos/{$order->id}/estornar");

        $this->post("/painel/pedidos/{$order->id}/entregas/".Delivery::sole()->id.'/reenviar')->assertSessionHas('error');
        $this->assertSame(Delivery::CANCELED, Delivery::sole()->status);
    }
}
