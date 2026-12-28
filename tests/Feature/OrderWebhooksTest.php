<?php

namespace Tests\Feature;

use App\Jobs\SendOrderNotification;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\DiscordWebhook;
use App\Models\Order;
use App\Models\Product;
use App\Services\Orders\OrderNotifier;
use App\Services\Orders\OrderPayments;
use App\Services\Orders\OrderPlacer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** Webhooks do Discord: pedido realizado, pedido cancelado, pedido pago (e recarga, em TopupTest). */
class OrderWebhooksTest extends TestCase
{
    private const PLACED = 'https://discord.com/api/webhooks/111111111111111111/RealizadoRealizadoRealizado01';
    private const CANCELED = 'https://discord.com/api/webhooks/222222222222222222/CanceladoCanceladoCancelado02';
    private const PAID = 'https://discord.com/api/webhooks/333333333333333333/PagoPagoPagoPagoPagoPagoPago03';

    private \Closure $responder;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.discord.enabled' => true, 'services.discord.queue' => false]);

        DiscordWebhook::create(['event' => DiscordWebhook::PLACED, 'url' => self::PLACED]);
        DiscordWebhook::create(['event' => DiscordWebhook::CANCELED, 'url' => self::CANCELED]);
        DiscordWebhook::create(['event' => DiscordWebhook::PAID, 'url' => self::PAID]);

        $this->responder = fn () => Http::response(null, 204);
        Http::fake(fn ($request) => ($this->responder)($request));
    }

    private function owner(): Admin
    {
        return Admin::firstOrCreate(['email' => 'dono@teste.com'], ['name' => 'Kaio Dono', 'password' => 'SenhaForte123', 'role' => 'owner', 'is_active' => true]);
    }

    /** Pedido "Aguardando pagamento" + aviso "Pedido realizado" (o mecanismo de avisos, sem a carteira). */
    private function placeOrder(array $items = ['vortex-gt-r' => 2], array $customer = []): Order
    {
        foreach ($items as $slug => $qty) {
            $this->post('/carrinho', ['produto' => $slug, 'quantidade' => $qty]);
        }

        $order = app(OrderPlacer::class)->place(CartAndCheckoutTest::placerData($customer), '127.0.0.1');
        app(OrderNotifier::class)->notify($order, DiscordWebhook::PLACED);

        return $order->fresh();
    }

    private function sentTo(string $url): array
    {
        return Http::recorded(fn (Request $r) => $r->url() === $url)->map(fn ($pair) => $pair[0]->data())->values()->all();
    }

    private function fields(array $payload): \Illuminate\Support\Collection
    {
        return collect($payload['embeds'][0]['fields'])->pluck('value', 'name');
    }

    // ------------------------------------------------------------- Os três eventos

    public function test_pedido_realizado_vai_para_o_webhook_de_pedido_realizado(): void
    {
        $order = $this->placeOrder(['vortex-gt-r' => 2, 'falcon-executivo' => 1]);

        $sent = $this->sentTo(self::PLACED);
        $this->assertCount(1, $sent);
        $this->assertEmpty($this->sentTo(self::CANCELED));
        $this->assertEmpty($this->sentTo(self::PAID));

        $embed = $sent[0]['embeds'][0];
        $fields = $this->fields($sent[0]);

        $this->assertSame("Pedido realizado · {$order->code}", $embed['title']);
        $this->assertStringContainsString('**Gustavo** fez um pedido de 3 itens. Aguardando pagamento.', $embed['description']);
        $this->assertSame(0x2F7BFF, $embed['color']);
        $this->assertSame('Gustavo Dias Vieira', $fields['Jogador']);
        $this->assertStringContainsString('<@123456789012345678>', $fields['Discord']);
        $this->assertSame('`***.982.247-**`', $fields['CPF']);
        $this->assertSame('`4521`', $fields['ID do personagem']);
        $this->assertSame('`gu***@exemplo.com`', $fields['E-mail']);
        $this->assertSame('`(11) *****-4321`', $fields['Telefone']);
        $this->assertStringContainsString('**2×** Vortex GT-R — 180 TPP · Carros › Carros VIP', $fields['Itens']);
        $this->assertStringContainsString('**1×** Falcon Executivo — 200 TPP · Helicópteros', $fields['Itens']);
        $this->assertSame('380 TPP', $fields['Total']);
        $this->assertArrayNotHasKey('Pagamento', $fields->all());
        $this->assertSame(['parse' => []], $sent[0]['allowed_mentions']);

        $this->assertSame('sent', $order->notifications()->where('event', 'placed')->value('status'));
    }

    public function test_pedido_cancelado_vai_para_o_webhook_de_cancelado_com_quem_cancelou(): void
    {
        $order = $this->placeOrder();

        $this->actingAs($this->owner(), 'admin')->post("/painel/pedidos/{$order->id}/cancelar")->assertSessionHas('success');

        $sent = $this->sentTo(self::CANCELED);
        $this->assertCount(1, $sent);
        $this->assertSame("Pedido cancelado · {$order->code}", $sent[0]['embeds'][0]['title']);
        $this->assertStringContainsString('cancelado por **Kaio Dono \(painel\)**', $sent[0]['embeds'][0]['description']);
        $this->assertSame(0xFF5D5D, $sent[0]['embeds'][0]['color']);
        $this->assertSame("Pedido {$order->code} · Cancelado", $sent[0]['embeds'][0]['footer']['text']);
        $this->assertEmpty($this->sentTo(self::PAID));
    }

    public function test_pedido_pago_vai_para_o_webhook_de_pago(): void
    {
        $order = $this->placeOrder();

        $this->assertTrue(app(OrderPayments::class)->markPaid($order, 'tebex', 'tbx-123'));

        $sent = $this->sentTo(self::PAID);
        $this->assertCount(1, $sent);
        $this->assertSame("Pedido pago · {$order->code}", $sent[0]['embeds'][0]['title']);
        $this->assertSame(0x3DD68C, $sent[0]['embeds'][0]['color']);
        $this->assertSame('tebex · tbx-123', $this->fields($sent[0])['Pagamento']);
        $this->assertCount(1, $this->sentTo(self::PLACED)); // só o "realizado" de antes
        $this->assertSame('sent', $order->notifications()->where('event', 'paid')->value('status'));
    }

    public function test_compra_com_creditos_avisa_realizado_e_pago(): void
    {
        $this->loginCustomer();
        $this->post('/carrinho', ['produto' => 'vortex-gt-r']);
        $this->post('/finalizar', CartAndCheckoutTest::customer())->assertRedirect();
        $order = Order::firstOrFail();

        $this->assertCount(1, $this->sentTo(self::PLACED));
        $paid = $this->sentTo(self::PAID);
        $this->assertCount(1, $paid);
        $this->assertSame("Pedido pago · {$order->code}", $paid[0]['embeds'][0]['title']);
        $this->assertSame('Tropical Points · '.$order->payment_ref, $this->fields($paid[0])['Pagamento']);
    }

    public function test_pagamento_confirmado_duas_vezes_avisa_uma_vez(): void
    {
        $order = $this->placeOrder();
        $payments = app(OrderPayments::class);

        $this->assertTrue($payments->markPaid($order, 'tebex'));
        $this->assertFalse($payments->markPaid($order, 'tebex'));

        $this->assertCount(1, $this->sentTo(self::PAID));
    }

    public function test_pode_usar_o_mesmo_canal_para_os_tres(): void
    {
        DiscordWebhook::query()->update(['url' => encrypt(self::PLACED, false)]);
        $order = $this->placeOrder();
        app(OrderPayments::class)->markPaid($order, 'tebex');

        $titles = collect($this->sentTo(self::PLACED))->pluck('embeds.0.title');
        $this->assertEquals(["Pedido realizado · {$order->code}", "Pedido pago · {$order->code}"], $titles->all());
    }

    // ------------------------------------------------------------- Dados pessoais

    public function test_dados_completos_nunca_vao_ao_discord(): void
    {
        $order = $this->placeOrder();
        app(OrderPayments::class)->markPaid($order, 'tebex');

        foreach (Http::recorded() as [$request]) {
            $json = json_encode($request->data(), JSON_UNESCAPED_UNICODE);
            $this->assertStringNotContainsString('52998224725', $json);
            $this->assertStringNotContainsString('529.982.247-25', $json);
            $this->assertStringNotContainsString('gustavo@exemplo.com', $json);
            $this->assertStringNotContainsString('98765', $json);
        }
    }

    public function test_textos_cadastrados_nao_quebram_a_formatacao_nem_criam_links(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['name' => '**Vortex** [clique](https://golpe.example) @everyone']);
        $this->placeOrder();

        $sent = $this->sentTo(self::PLACED)[0];
        $this->assertStringContainsString('\*\*Vortex\*\* \[clique\]\(https://golpe.example\)', $this->fields($sent)['Itens']);
        $this->assertSame([], $sent['allowed_mentions']['parse']);
    }

    // ------------------------------------------------------------- Falhas não afetam a loja

    public function test_sem_webhook_configurado_o_pedido_funciona_e_fica_nao_enviado(): void
    {
        DiscordWebhook::where('event', 'placed')->delete();

        $order = $this->placeOrder();

        $this->assertSame(Order::STATUS_PENDING, $order->status);
        Http::assertNothingSent();
        $n = $order->notifications()->where('event', 'placed')->first();
        $this->assertSame('skipped', $n->status);
        $this->assertStringContainsString('Pedido realizado', $n->error);
    }

    public function test_falha_do_discord_nao_impede_o_pedido(): void
    {
        $this->responder = fn () => Http::response(null, 404);

        $this->loginCustomer();
        $this->post('/carrinho', ['produto' => 'vortex-gt-r']);
        $order = null;
        $this->post('/finalizar', CartAndCheckoutTest::customer())->assertRedirect();
        $order = Order::firstOrFail();

        $n = $order->notifications()->where('event', 'placed')->first();
        $this->assertSame('failed', $n->status);
        $this->assertSame('Webhook não encontrado (foi excluído no Discord?)', $n->error);
        $this->get("/pedido/{$order->code}")->assertOk();
    }

    public function test_tempo_esgotado_e_tratado(): void
    {
        $this->responder = fn () => throw new ConnectionException('timeout');

        $order = $this->placeOrder();

        $this->assertSame('Sem conexão com o Discord (tempo esgotado)', $order->notifications()->value('error'));
    }

    public function test_limite_do_discord_429_tenta_novamente(): void
    {
        $calls = 0;
        $this->responder = function () use (&$calls) {
            return ++$calls === 1 ? Http::response(['retry_after' => 0.01], 429) : Http::response(null, 204);
        };

        $order = $this->placeOrder();

        $this->assertSame(2, $calls);
        $this->assertSame('sent', $order->notifications()->value('status'));
    }

    public function test_url_adulterada_no_banco_nao_e_chamada(): void
    {
        DiscordWebhook::where('event', 'placed')->update(['url' => encrypt('http://169.254.169.254/latest/meta-data', false)]);

        $order = $this->placeOrder();

        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '169.254'));
        $this->assertSame('URL de webhook inválida', $order->notifications()->value('error'));
    }

    public function test_envio_desativado_nao_envia_nada(): void
    {
        config(['services.discord.enabled' => false]);

        $order = $this->placeOrder();

        Http::assertNothingSent();
        $this->assertSame('skipped', $order->notifications()->value('status'));
    }

    public function test_fila_recebe_apenas_o_id(): void
    {
        config(['services.discord.queue' => true]);
        Queue::fake();

        $this->placeOrder();

        Queue::assertPushed(SendOrderNotification::class, function ($job) {
            $serialized = serialize($job);
            $this->assertStringNotContainsString('discord.com', $serialized);
            $this->assertStringNotContainsString('52998224725', $serialized);

            return true;
        });
    }

    public function test_sem_fila_envia_depois_da_resposta(): void
    {
        // Simula o servidor web (fora do terminal): o envio fica para DEPOIS da resposta.
        (new \ReflectionProperty($this->app, 'isRunningInConsole'))->setValue($this->app, false);
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class); // CSRF só é dispensado no modo console

        $this->loginCustomer();
        $this->post('/carrinho', ['produto' => 'vortex-gt-r']);
        $this->post('/finalizar', CartAndCheckoutTest::customer())->assertRedirect();

        // O teste HTTP do Laravel executa o "terminate" ao fim da requisição.
        $this->assertCount(1, $this->sentTo(self::PLACED));
        $this->assertSame('sent', Order::first()->notifications()->value('status'));
    }

    // ------------------------------------------------------------- Ações do painel não vão ao Discord

    public function test_acoes_do_painel_nao_sao_enviadas_ao_discord(): void
    {
        $this->post('/painel/login', ['email' => 'ninguem@teste.com', 'password' => 'errada']);
        $this->actingAs($this->owner(), 'admin');
        $product = Product::where('slug', 'vortex-gt-r')->first();
        $this->put("/painel/produtos/{$product->id}", [
            'category_id' => $product->category_id, 'name' => 'Vortex GT-R', 'slug' => 'vortex-gt-r',
            'summary' => 'x', 'description' => 'y', 'price' => '100', 'is_active' => '1',
        ]);

        Http::assertNothingSent();
        $this->assertGreaterThan(0, AuditLog::count()); // continuam em Painel → Logs
    }

    // ------------------------------------------------------------- Painel → Webhooks

    public function test_pagina_de_webhooks_e_so_do_dono_e_nunca_mostra_a_url(): void
    {
        $this->get('/painel/webhooks')->assertRedirect('/painel/login');

        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@teste.com', 'password' => 'SenhaForte123', 'role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin, 'admin')->get('/painel/webhooks')->assertForbidden();
        $this->put('/painel/webhooks', ['url_placed' => self::CANCELED])->assertForbidden();
        $this->post('/painel/webhooks/testar/placed')->assertForbidden();

        $html = $this->actingAs($this->owner(), 'admin')->get('/painel/webhooks')->assertOk()
            ->assertSee('Pedido realizado')->assertSee('Pedido cancelado')->assertSee('Pedido pago')
            ->assertSee('https://discord.com/api/webhooks/1111…/••••do01')
            ->getContent();

        foreach (['RealizadoRealizado', 'CanceladoCancelado', 'PagoPagoPago', '111111111111111111'] as $secret) {
            $this->assertStringNotContainsString($secret, $html);
        }
    }

    public function test_salvar_substituir_e_remover_webhooks(): void
    {
        DiscordWebhook::query()->delete();
        $this->actingAs($this->owner(), 'admin');
        $new = 'https://discord.com/api/webhooks/444444444444444444/NovoNovoNovoNovoNovoNovoNovo04';

        $this->put('/painel/webhooks', ['url_placed' => self::PLACED, 'url_paid' => self::PAID])->assertRedirect('/painel/webhooks')->assertSessionHas('success');
        $this->assertSame(self::PLACED, DiscordWebhook::urlFor('placed'));
        $this->assertNull(DiscordWebhook::urlFor('canceled'));

        // Criptografado no banco.
        $this->assertStringNotContainsString('Realizado', DB::table('discord_webhooks')->where('event', 'placed')->value('url'));

        // Campo vazio mantém; novo valor substitui; "remover" apaga.
        $this->put('/painel/webhooks', ['url_placed' => '', 'url_paid' => $new, 'remove_canceled' => '1']);
        $this->assertSame(self::PLACED, DiscordWebhook::urlFor('placed'));
        $this->assertSame($new, DiscordWebhook::urlFor('paid'));

        $this->put('/painel/webhooks', ['remove_placed' => '1']);
        $this->assertNull(DiscordWebhook::urlFor('placed'));

        // Logs de auditoria nunca guardam a URL.
        $logs = AuditLog::where('event', 'webhook.changed')->get();
        $this->assertCount(3, $logs);
        $this->assertSame(['Pedido realizado' => 'configurado', 'Pedido pago' => 'configurado'], $logs[0]->properties);
        $this->assertSame(['Pedido pago' => 'substituído'], $logs[1]->properties);
        $this->assertStringNotContainsString('discord.com', $logs->toJson());
    }

    public function test_url_que_nao_e_do_discord_e_recusada(): void
    {
        $this->actingAs($this->owner(), 'admin');

        foreach (['https://evil.example/api/webhooks/1/abc', 'http://discord.com/api/webhooks/123456/abcdefghijklmnopqrstuvwxyz', 'javascript:alert(1)'] as $url) {
            $this->from('/painel/webhooks')->put('/painel/webhooks', ['url_paid' => $url])->assertSessionHasErrors('url_paid');
        }

        $this->assertSame(self::PAID, DiscordWebhook::urlFor('paid'));
    }

    public function test_botao_de_teste(): void
    {
        $this->actingAs($this->owner(), 'admin');

        $this->post('/painel/webhooks/testar/paid')->assertSessionHas('success');
        $this->assertSame('Teste · Pedido pago', $this->sentTo(self::PAID)[0]['embeds'][0]['title']);

        $this->responder = fn () => Http::response(null, 401);
        $this->post('/painel/webhooks/testar/canceled')->assertSessionHas('error', 'Não foi possível enviar para “Pedido cancelado”: Webhook sem permissão.');

        DiscordWebhook::where('event', 'placed')->delete();
        $this->post('/painel/webhooks/testar/placed')->assertSessionHas('error');
        $this->post('/painel/webhooks/testar/outro')->assertNotFound();
    }

    public function test_dashboard_avisa_webhooks_faltando_e_falhas(): void
    {
        DiscordWebhook::where('event', 'canceled')->delete();
        $this->responder = fn () => Http::response(null, 404);
        $this->placeOrder();

        $this->actingAs($this->owner(), 'admin')->get('/painel')
            ->assertSee('não configurado(s):</strong> Pedido cancelado', false)
            ->assertSee('1 aviso(s) de pedido não chegaram ao Discord');
    }

    public function test_comando_de_simulacao(): void
    {
        $order = $this->placeOrder();

        $this->artisan('pedidos:simular-pagamento', ['codigo' => strtolower($order->code)])->assertSuccessful();
        $this->assertCount(1, $this->sentTo(self::PAID));

        $this->artisan('pedidos:simular-pagamento', ['codigo' => $order->code])->assertFailed();

        $other = $this->placeOrder();
        $this->app->detectEnvironment(fn () => 'production');
        $this->artisan('pedidos:simular-pagamento', ['codigo' => $other->code])->assertFailed();
        $this->assertTrue($other->fresh()->isPending());
    }

    public function test_nenhum_listener_automatico_esta_registrado(): void
    {
        // Arquivos antigos que sobrarem em app/Listeners não podem voltar a enviar nada.
        $this->assertFalse(\Illuminate\Support\Facades\Event::hasListeners(\App\Events\AuditLogRecorded::class));
        // OrderPaid tem um único ouvinte: o que cria as entregas no servidor FiveM (sem envio ao Discord).
        $this->assertCount(1, \Illuminate\Support\Facades\Event::getListeners(\App\Events\OrderPaid::class));
    }
}
