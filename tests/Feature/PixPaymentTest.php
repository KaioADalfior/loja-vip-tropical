<?php

namespace Tests\Feature;

use App\Contracts\Integrations\PaymentGateway;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\DiscordWebhook;
use App\Models\Order;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Pix pelo Mercado Pago (API de Orders), com a API simulada. */
class PixPaymentTest extends TestCase
{
    private const TOKEN = 'APP_USR-1234567890123456-110400-abcdefabcdefabcdefabcdefabcdef12-123456789';
    private const SECRET = 'segredo-do-webhook-de-teste';
    private const MP_ID = 'ORD01JD2P9GGXAPBDGG6YT90N77M3';
    private const QR = '00020126580014br.gov.bcb.pix0136123e4567-e12b-12d1-a456-4266554400005204000053039865802BR5913DETROIT6009SAO PAULO62070503***6304ABCD';
    private const PAID_HOOK = 'https://discord.com/api/webhooks/333333333333333333/PagoPagoPagoPagoPagoPagoPago03';
    private const CANCEL_HOOK = 'https://discord.com/api/webhooks/222222222222222222/CanceladoCanceladoCancelado02';

    /** Situação que a API simulada devolve ao consultar o pedido. */
    private array $remote = ['status' => 'action_required', 'status_detail' => 'waiting_transfer'];

    private int $createStatus = 201;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.mercadopago.access_token' => self::TOKEN,
            'services.mercadopago.webhook_secret' => self::SECRET,
            'services.mercadopago.pix_expiration' => 30,
            'services.discord.enabled' => true,
            'services.discord.queue' => false,
        ]);
        $this->app->forgetInstance(PaymentGateway::class);
        DiscordWebhook::create(['event' => 'paid', 'url' => self::PAID_HOOK]);
        DiscordWebhook::create(['event' => 'canceled', 'url' => self::CANCEL_HOOK]);

        Http::fake(function (Request $request) {
            $url = $request->url();

            if (str_starts_with($url, 'https://discord.com')) {
                return Http::response(null, 204);
            }
            if ($request->method() === 'POST' && $url === 'https://api.mercadopago.com/v1/orders') {
                return $this->createStatus === 201
                    ? Http::response($this->createdOrder($request->data()), 201)
                    : Http::response(['message' => 'internal_error'], $this->createStatus);
            }
            if ($request->method() === 'GET' && str_starts_with($url, 'https://api.mercadopago.com/v1/orders/')) {
                return is_int($this->remote['http'] ?? null)
                    ? Http::response([], $this->remote['http'])
                    : Http::response(array_merge(['id' => self::MP_ID, 'external_reference' => Order::latest('id')->value('code'), 'total_amount' => '179.80', 'total_paid_amount' => '0.00'], $this->remote));
            }
            if (str_ends_with($url, '/cancel')) {
                return Http::response(['id' => self::MP_ID, 'status' => 'canceled']);
            }

            return Http::response([], 404);
        });
    }

    private function createdOrder(array $body): array
    {
        return [
            'id' => self::MP_ID,
            'status' => 'action_required',
            'status_detail' => 'waiting_transfer',
            'external_reference' => $body['external_reference'],
            'total_amount' => $body['total_amount'],
            'transactions' => ['payments' => [[
                'id' => 'PAY01JD2P9GGXAPBDGG6YT92J5305',
                'status' => 'action_required',
                'amount' => $body['total_amount'],
                'payment_method' => [
                    'id' => 'pix', 'type' => 'bank_transfer',
                    'qr_code' => self::QR,
                    'qr_code_base64' => base64_encode('PNG-FAKE-IMAGE'),
                    'ticket_url' => 'https://www.mercadopago.com.br/sandbox/payments/123/ticket',
                ],
            ]]],
        ];
    }

    private function checkout(): Order
    {
        $this->post('/carrinho', ['produto' => 'vortex-gt-r', 'quantidade' => 2]); // 2 × 89,90 = 179,80
        $this->post('/finalizar', CartAndCheckoutTest::customer());

        return Order::latest('id')->firstOrFail();
    }

    /** Envia uma notificação assinada como o Mercado Pago faria. */
    private function webhook(string $dataId = self::MP_ID, ?string $secret = self::SECRET, array $body = [], string $requestId = 'req-123', ?string $ts = null)
    {
        $ts ??= (string) (time() * 1000);
        $manifest = 'id:'.strtolower($dataId).';request-id:'.$requestId.';ts:'.$ts.';';
        $signature = 'ts='.$ts.',v1='.hash_hmac('sha256', $manifest, (string) $secret);

        return $this->postJson('/api/webhooks/mercadopago?data.id='.$dataId.'&type=order', $body ?: [
            'action' => 'order.processed', 'type' => 'order', 'data' => ['id' => $dataId, 'status' => 'processed'],
        ], ['x-signature' => $signature, 'x-request-id' => $requestId]);
    }

    private function sentTo(string $prefix, string $method = null): array
    {
        return Http::recorded(fn (Request $r) => str_starts_with($r->url(), $prefix) && ($method === null || $r->method() === $method))
            ->map(fn ($pair) => $pair[0])->values()->all();
    }

    // ------------------------------------------------------------- Criação do Pix

    public function test_finalizar_gera_o_pix_no_mercado_pago(): void
    {
        $order = $this->checkout();

        $calls = $this->sentTo('https://api.mercadopago.com/v1/orders', 'POST');
        $this->assertCount(1, $calls);
        $request = $calls[0];
        $body = $request->data();

        $this->assertSame('Bearer '.self::TOKEN, $request->header('Authorization')[0]);
        $this->assertMatchesRegularExpression('/^pix-'.$order->code.'-[0-9a-f-]{36}$/', $request->header('X-Idempotency-Key')[0]);
        $this->assertSame('online', $body['type']);
        $this->assertSame('automatic', $body['processing_mode']);
        $this->assertSame($order->code, $body['external_reference']);
        $this->assertSame('179.80', $body['total_amount']);
        $this->assertSame(['id' => 'pix', 'type' => 'bank_transfer'], $body['transactions']['payments'][0]['payment_method']);
        $this->assertSame('179.80', $body['transactions']['payments'][0]['amount']);
        $this->assertSame('PT30M', $body['transactions']['payments'][0]['expiration_time']);
        $this->assertSame('gustavo@exemplo.com', $body['payer']['email']);
        $this->assertSame(['type' => 'CPF', 'number' => '52998224725'], $body['payer']['identification']);
        $this->assertSame([['title' => 'Vortex GT-R', 'unit_price' => '89.90', 'quantity' => 2]], $body['items']);

        $order->refresh();
        $this->assertSame('mercadopago', $order->payment_provider);
        $this->assertSame(self::MP_ID, $order->payment_ref);
        $this->assertSame(self::QR, $order->pix_qr_code);
        $this->assertTrue($order->hasActivePix());
        $this->assertEqualsWithDelta(now()->addMinutes(30)->timestamp, $order->pix_expires_at->timestamp, 5);

        $html = $this->get("/pedido/{$order->code}")->assertOk()
            ->assertSee('Pague com Pix')
            ->assertSee(self::QR)
            ->assertSee('data:image/png;base64,'.base64_encode('PNG-FAKE-IMAGE'), false)
            ->assertSee('Aguardando pagamento')
            ->getContent();

        // O Access Token nunca vai para a página.
        $this->assertStringNotContainsString(self::TOKEN, $html);
        $this->assertStringNotContainsString('APP_USR', $html);
    }

    public function test_falha_do_mercado_pago_nao_perde_o_pedido_e_permite_gerar_de_novo(): void
    {
        $this->createStatus = 500;
        $order = $this->checkout();

        $this->assertTrue($order->isPending());
        $this->assertNull($order->pix_qr_code);
        $this->assertSame('Não foi possível gerar o Pix agora. Tente novamente em instantes.', $order->payment_error);
        $this->get("/pedido/{$order->code}")->assertSee('Gerar Pix novamente');

        $this->createStatus = 201;
        $this->post("/pedido/{$order->code}/pix")->assertRedirect("/pedido/{$order->code}");
        $this->assertTrue($order->fresh()->hasActivePix());
        $this->assertNull($order->fresh()->payment_error);
    }

    public function test_credencial_invalida_mostra_mensagem_clara(): void
    {
        $this->createStatus = 401;
        $order = $this->checkout();

        $this->assertSame('Pagamento indisponível no momento (credenciais do Mercado Pago inválidas).', $order->payment_error);
    }

    public function test_outro_visitante_nao_gera_pix_nem_ve_situacao_do_pedido(): void
    {
        $order = $this->checkout();
        $this->flushSession();
        session()->flush();

        $this->post("/pedido/{$order->code}/pix")->assertNotFound();
        $this->getJson("/pedido/{$order->code}/situacao")->assertNotFound();
    }

    // ------------------------------------------------------------- Webhook

    public function test_webhook_valido_confirma_o_pagamento_consultando_a_api(): void
    {
        $order = $this->checkout();
        $this->remote = ['status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => '179.80'];

        $this->webhook()->assertOk()->assertJsonPath('result', 'paid');

        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertSame('mercadopago', $order->payment_provider);
        $this->assertCount(1, $this->sentTo('https://api.mercadopago.com/v1/orders/'.self::MP_ID, 'GET'));
        $this->assertCount(1, $this->sentTo(self::PAID_HOOK)); // Discord: "Pedido pago"
        $this->get("/pedido/{$order->code}")->assertSee('Pagamento confirmado!')->assertDontSee('Pague com Pix');
    }

    public function test_webhook_repetido_confirma_uma_unica_vez(): void
    {
        $this->checkout();
        $this->remote = ['status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => '179.80'];

        $this->webhook()->assertOk();
        $this->webhook()->assertOk();

        $this->assertCount(1, $this->sentTo(self::PAID_HOOK));
    }

    public function test_assinatura_invalida_e_recusada(): void
    {
        $order = $this->checkout();
        $this->remote = ['status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => '179.80'];

        $this->webhook(secret: 'chave-errada')->assertUnauthorized();
        $this->postJson('/api/webhooks/mercadopago?data.id='.self::MP_ID.'&type=order', ['type' => 'order'])->assertUnauthorized(); // sem assinatura

        // Assinatura de outro pedido não vale para este.
        $ts = (string) (time() * 1000);
        $sig = 'ts='.$ts.',v1='.hash_hmac('sha256', 'id:outro;request-id:req-1;ts:'.$ts.';', self::SECRET);
        $this->postJson('/api/webhooks/mercadopago?data.id='.self::MP_ID.'&type=order', [], ['x-signature' => $sig, 'x-request-id' => 'req-1'])->assertUnauthorized();

        $this->assertTrue($order->fresh()->isPending());
        $this->assertEmpty($this->sentTo('https://api.mercadopago.com/v1/orders/'.self::MP_ID, 'GET'));
    }

    public function test_sem_chave_secreta_configurada_nenhum_webhook_e_aceito(): void
    {
        $this->checkout();
        config(['services.mercadopago.webhook_secret' => null]);
        $this->app->forgetInstance(PaymentGateway::class);

        $this->webhook()->assertUnauthorized();
    }

    public function test_corpo_da_notificacao_nao_vale_como_prova_de_pagamento(): void
    {
        $order = $this->checkout();
        // A notificação diz "processed", mas a API (fonte da verdade) diz que ainda não foi pago.
        $this->remote = ['status' => 'action_required', 'status_detail' => 'waiting_transfer'];

        $this->webhook(body: ['type' => 'order', 'data' => ['id' => self::MP_ID, 'status' => 'processed', 'total_paid_amount' => '179.80']])->assertOk();

        $this->assertTrue($order->fresh()->isPending());
        $this->assertEmpty($this->sentTo(self::PAID_HOOK));
    }

    public function test_valor_pago_menor_nao_confirma_e_avisa_nos_logs(): void
    {
        $order = $this->checkout();
        $this->remote = ['status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => '1.00'];

        $this->webhook()->assertOk();

        $this->assertTrue($order->fresh()->isPending());
        $this->assertSame(1, AuditLog::where('event', 'order.payment_mismatch')->count());
    }

    public function test_cobranca_de_outro_pedido_nao_confirma(): void
    {
        $order = $this->checkout();
        $this->remote = ['status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => '179.80', 'external_reference' => 'DTR-OUTRO1'];

        $this->webhook()->assertOk();

        $this->assertTrue($order->fresh()->isPending());
    }

    public function test_pix_expirado_cancela_o_pedido_e_avisa_o_discord(): void
    {
        $order = $this->checkout();
        $this->remote = ['status' => 'expired', 'status_detail' => 'expired'];

        $this->webhook()->assertOk()->assertJsonPath('result', 'canceled');

        $this->assertSame(Order::STATUS_CANCELED, $order->fresh()->status);
        $discord = $this->sentTo(self::CANCEL_HOOK);
        $this->assertCount(1, $discord);
        $this->assertStringContainsString('Mercado Pago', $discord[0]->data()['embeds'][0]['description']);
    }

    public function test_mercado_pago_fora_do_ar_pede_reenvio_da_notificacao(): void
    {
        $order = $this->checkout();
        $this->remote = ['http' => 500];

        $this->webhook()->assertStatus(503);
        $this->assertTrue($order->fresh()->isPending());
    }

    public function test_cobranca_desconhecida_e_ignorada(): void
    {
        $this->checkout();

        $this->webhook('ORDDESCONHECIDO123')->assertOk()->assertJsonPath('message', 'Ignorado.');
    }

    public function test_pago_depois_de_cancelado_fica_registrado_para_a_equipe(): void
    {
        $order = $this->checkout();
        $order->forceFill(['status' => Order::STATUS_CANCELED, 'canceled_at' => now()])->save();
        $this->remote = ['status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => '179.80'];

        $this->webhook()->assertOk();

        $this->assertSame(Order::STATUS_CANCELED, $order->fresh()->status);
        $this->assertSame(1, AuditLog::where('event', 'order.paid_after_cancel')->count());
        $this->assertEmpty($this->sentTo(self::PAID_HOOK));
    }

    // ------------------------------------------------------------- Página atualiza sozinha

    public function test_situacao_do_pedido_confere_no_mercado_pago_no_maximo_a_cada_10_segundos(): void
    {
        $order = $this->checkout();

        $this->getJson("/pedido/{$order->code}/situacao")->assertOk()->assertJsonPath('status', 'pending_payment');
        $this->getJson("/pedido/{$order->code}/situacao")->assertOk();
        $this->assertCount(1, $this->sentTo('https://api.mercadopago.com/v1/orders/'.self::MP_ID, 'GET'));

        // Webhook não chegou (ex.: computador local): a consulta da página confirma o pagamento.
        Cache::forget("pix-sync:{$order->id}");
        $this->remote = ['status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => '179.80'];
        $this->getJson("/pedido/{$order->code}/situacao")->assertJsonPath('status', 'paid');
    }

    // ------------------------------------------------------------- Cancelamento e expiração

    public function test_cancelar_no_painel_cancela_o_pix_no_mercado_pago(): void
    {
        $order = $this->checkout();
        $owner = Admin::create(['name' => 'Dono', 'email' => 'dono@teste.com', 'password' => 'SenhaForte123', 'role' => 'owner', 'is_active' => true]);

        $this->actingAs($owner, 'admin')->post("/painel/pedidos/{$order->id}/cancelar")->assertSessionHas('success');

        $this->assertCount(1, $this->sentTo('https://api.mercadopago.com/v1/orders/'.self::MP_ID.'/cancel', 'POST'));
        $this->assertSame(Order::STATUS_CANCELED, $order->fresh()->status);
    }

    public function test_conferir_pagamento_pelo_painel(): void
    {
        $order = $this->checkout();
        $owner = Admin::create(['name' => 'Dono', 'email' => 'dono@teste.com', 'password' => 'SenhaForte123', 'role' => 'owner', 'is_active' => true]);
        $this->remote = ['status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => '179.80'];

        $this->actingAs($owner, 'admin')->post("/painel/pedidos/{$order->id}/conferir-pagamento")
            ->assertSessionHas('success', 'Pagamento confirmado pelo Mercado Pago.');
        $this->assertTrue($order->fresh()->isPaid());
    }

    public function test_comando_cancela_pix_vencidos(): void
    {
        $order = $this->checkout();
        $order->forceFill(['pix_expires_at' => now()->subMinutes(10)])->save();
        // O Mercado Pago ainda não fechou a cobrança: o comando cancela lá e aqui.
        $this->remote = ['status' => 'action_required', 'status_detail' => 'waiting_transfer'];

        $this->artisan('pedidos:expirar-pix')->assertSuccessful();

        $this->assertSame(Order::STATUS_CANCELED, $order->fresh()->status);
        $this->assertCount(1, $this->sentTo('https://api.mercadopago.com/v1/orders/'.self::MP_ID.'/cancel', 'POST'));
        $this->assertCount(1, $this->sentTo(self::CANCEL_HOOK));
    }

    public function test_comando_confirma_pix_pago_que_o_webhook_perdeu(): void
    {
        $order = $this->checkout();
        $order->forceFill(['pix_expires_at' => now()->subMinutes(10)])->save();
        $this->remote = ['status' => 'processed', 'status_detail' => 'accredited', 'total_paid_amount' => '179.80'];

        $this->artisan('pedidos:expirar-pix')->assertSuccessful();

        $this->assertTrue($order->fresh()->isPaid());
    }

    public function test_comando_esta_agendado(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('pedidos:expirar-pix')->assertSuccessful();
    }

    // ------------------------------------------------------------- Sem credenciais

    public function test_sem_credenciais_a_loja_continua_em_modo_demonstrativo(): void
    {
        config(['services.mercadopago.access_token' => '']);
        $this->app->forgetInstance(PaymentGateway::class);

        $order = $this->checkout();

        $this->assertEmpty($this->sentTo('https://api.mercadopago.com'));
        $this->assertNull($order->payment_ref);
        $this->get("/pedido/{$order->code}")->assertSee('O pagamento online ainda não está disponível');
        $this->get('/')->assertSee('Versão demonstrativa');
        $this->webhook()->assertNotFound();
    }

    public function test_com_credenciais_a_loja_sai_do_modo_demonstrativo(): void
    {
        $this->get('/')->assertDontSee('Versão demonstrativa');
        $this->get('/produtos/vortex-gt-r')->assertSee('À vista no Pix')->assertDontSee('Preço demonstrativo');
    }
}
