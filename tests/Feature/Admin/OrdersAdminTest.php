<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Order;
use App\Services\Orders\OrderPayments;
use Illuminate\Support\Facades\Http;
use Tests\Feature\CartAndCheckoutTest;

class OrdersAdminTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        config(['services.discord.enabled' => true, 'services.discord.queue' => false]);
        \App\Models\DiscordWebhook::create(['event' => 'paid', 'url' => 'https://discord.com/api/webhooks/111111111111111111/PagoPagoPagoPagoPagoPago0001']);
    }

    private function order(array $customer = []): Order
    {
        $this->post('/carrinho', ['produto' => 'vortex-gt-r']);
        $this->post('/finalizar', CartAndCheckoutTest::customer($customer));

        return Order::latest('id')->firstOrFail();
    }

    public function test_lista_e_busca_pedidos(): void
    {
        $a = $this->order();
        $b = $this->order(['customer_name' => 'Christopher Luz', 'discord_id' => '999999999999999999']);

        $this->asOwner();
        $this->get('/painel/pedidos')->assertOk()->assertSee($a->code)->assertSee($b->code)->assertSee('Aguardando pagamento');
        $this->get('/painel/pedidos?busca=christopher')->assertSee($b->code)->assertDontSee($a->code);
        $this->get('/painel/pedidos?busca=99999999')->assertSee($b->code)->assertDontSee($a->code);
        $this->get('/painel/pedidos?busca='.strtolower($a->code))->assertSee($a->code)->assertDontSee($b->code);
        $this->get('/painel/pedidos?status=paid')->assertDontSee($a->code);
        $this->get('/painel/pedidos?busca=%25')->assertOk()->assertDontSee($a->code);
    }

    public function test_detalhe_mostra_cpf_mascarado_e_dono_pode_revelar_com_log(): void
    {
        $order = $this->order();

        $this->asOwner();
        $this->get("/painel/pedidos/{$order->id}")
            ->assertOk()
            ->assertSee('***.982.247-**')
            ->assertDontSee('529.982.247-25')
            ->assertSee('gustavo@exemplo.com')
            ->assertSee('(11) 98765-4321')
            ->assertSee('Mostrar');

        $this->followingRedirects()->post("/painel/pedidos/{$order->id}/revelar-cpf")->assertSee('529.982.247-25');
        $this->assertSame(1, AuditLog::where('event', 'order.cpf_viewed')->count());

        // Ao recarregar, volta a ficar mascarado.
        $this->get("/painel/pedidos/{$order->id}")->assertDontSee('529.982.247-25');
    }

    public function test_administrador_comum_nao_ve_o_cpf_completo(): void
    {
        $order = $this->order();

        $this->actingAs($this->admin(), 'admin');
        $this->get("/painel/pedidos/{$order->id}")->assertOk()->assertDontSee('Mostrar');
        $this->post("/painel/pedidos/{$order->id}/revelar-cpf")->assertForbidden();
        $this->assertSame(0, AuditLog::where('event', 'order.cpf_viewed')->count());
    }

    public function test_cancelar_pedido_pendente(): void
    {
        $order = $this->order();

        $this->asOwner()->post("/painel/pedidos/{$order->id}/cancelar")->assertSessionHas('success');
        $this->assertSame(Order::STATUS_CANCELED, $order->fresh()->status);
        $this->assertSame(1, AuditLog::where('event', 'order.canceled')->count());

        $this->post("/painel/pedidos/{$order->id}/cancelar")->assertSessionHas('error');
    }

    public function test_painel_nao_confirma_pagamento(): void
    {
        // Não existe rota para marcar como pago: só a integração de pagamento faz isso.
        $order = $this->order();
        $this->asOwner();

        $this->post("/painel/pedidos/{$order->id}/pagar")->assertNotFound();
        $this->put("/painel/pedidos/{$order->id}", ['status' => 'paid'])->assertStatus(405);
        $this->assertTrue($order->fresh()->isPending());
    }

    public function test_reenviar_aviso_do_discord(): void
    {
        $order = $this->order();
        $this->asOwner();

        $this->post("/painel/pedidos/{$order->id}/reenviar-discord/paid")->assertSessionHas('error'); // ainda não pago
        $this->post("/painel/pedidos/{$order->id}/reenviar-discord/qualquer")->assertNotFound();

        app(OrderPayments::class)->markPaid($order, 'tebex');
        Http::assertSentCount(1);

        $this->post("/painel/pedidos/{$order->id}/reenviar-discord/paid")->assertSessionHas('success');
        Http::assertSentCount(2);
        $this->assertSame('sent', $order->notifications()->where('event', 'paid')->value('status'));
        $this->assertSame(1, AuditLog::where('event', 'order.discord_resent')->count());

        $this->get("/painel/pedidos/{$order->id}")->assertSee('Avisos no Discord')->assertSee('Enviado')->assertDontSee('PagoPagoPago');
    }

    public function test_dashboard_mostra_pedidos_aguardando(): void
    {
        $this->order();

        $this->asOwner()->get('/painel')->assertSee('Pedidos aguardando pagamento')->assertSee('Pedidos');
    }

    public function test_visitante_nao_acessa_pedidos_do_painel(): void
    {
        $order = $this->order();

        $this->get('/painel/pedidos')->assertRedirect('/painel/login');
        $this->get("/painel/pedidos/{$order->id}")->assertRedirect('/painel/login');
    }
}
