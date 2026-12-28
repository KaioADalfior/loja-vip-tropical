<?php

namespace Tests\Feature;

use App\Contracts\Integrations\PaymentGateway;
use App\Http\Controllers\Store\TopupController;
use App\Livewire\TopupForm;
use App\Livewire\TopupStatus;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\DiscordWebhook;
use App\Models\Topup;
use App\Models\WalletTransaction;
use App\Services\Payments\OnlinePayments;
use App\Services\Wallet\CreditSettings;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Doações pela InfinitePay (Checkout Integrado) que viram Tropical Points, com a API simulada. */
class InfinitePayTest extends TestCase
{
    private const HANDLE = 'tropicalrp';
    private const API = 'https://api.checkout.infinitepay.io';
    private const LINK = 'https://checkout.infinitepay.io/tropicalrp/AbC123xYz';
    private const NSU = '7f4e2b1c-0a9d-4e7f-9c3b-1d2e3f4a5b6c';
    private const SLUG = 'AbC123xYz';
    private const RECEIPT = 'https://recibo.infinitepay.io/7f4e2b1c';
    private const TOPUP_HOOK = 'https://discord.com/api/webhooks/555555555555555555/RecargaRecargaRecargaRecarga05';

    private int $linkStatus = 200;
    private array $linkBody = ['url' => self::LINK];

    /** Resposta simulada do /payment_check (http = erro do servidor). */
    private array $check = ['success' => true, 'paid' => true, 'amount' => 5000, 'paid_amount' => 5000, 'installments' => 1, 'capture_method' => 'pix'];

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.infinitepay.enabled' => true,
            'services.infinitepay.handle' => '$'.self::HANDLE,
            'services.infinitepay.api_key' => null,
            'services.infinitepay.base_url' => self::API,
            'services.infinitepay.public_url' => 'https://loja.exemplo.com', // endereço público para os avisos
            'services.infinitepay.expiration_hours' => 24,
            'services.discord.enabled' => true,
            'services.discord.queue' => false,
        ]);
        $this->app->forgetInstance(PaymentGateway::class);
        DiscordWebhook::create(['event' => DiscordWebhook::TOPUP, 'url' => self::TOPUP_HOOK]);

        Http::fake(function (Request $request) {
            $url = $request->url();

            if (str_starts_with($url, 'https://discord.com')) {
                return Http::response(null, 204);
            }
            if ($url === self::API.'/links') {
                return Http::response($this->linkBody, $this->linkStatus);
            }
            if ($url === self::API.'/payment_check') {
                return is_int($this->check['http'] ?? null)
                    ? Http::response(['success' => false, 'message' => 'erro'], $this->check['http'])
                    : Http::response($this->check);
            }

            return Http::response([], 404);
        });

        $this->customer = $this->loginCustomer($this->makeCustomer(['name' => 'Gustavo Dias Vieira', 'email' => 'gustavo@exemplo.com']));
    }

    private function topup(string $amount = '50,00'): Topup
    {
        Livewire::test(TopupForm::class)->set('amount', $amount)->call('create');

        return Topup::latest('id')->firstOrFail();
    }

    private function sentTo(string $prefix): array
    {
        return Http::recorded(fn (Request $r) => str_starts_with($r->url(), $prefix))->map(fn ($pair) => $pair[0])->values()->all();
    }

    private function webhook(Topup $topup, array $body = [], ?string $token = null)
    {
        $token ??= OnlinePayments::token($topup->code);

        return $this->postJson("/api/webhooks/infinitepay/{$topup->code}/{$token}", $body ?: [
            'invoice_slug' => self::SLUG, 'amount' => 5000, 'paid_amount' => 5000, 'installments' => 1,
            'capture_method' => 'pix', 'transaction_nsu' => self::NSU, 'order_nsu' => $topup->code, 'receipt_url' => self::RECEIPT,
        ]);
    }

    private function returnUrl(Topup $topup, ?string $token = null): string
    {
        $token ??= OnlinePayments::token($topup->code);

        return "/creditos/recarga/{$topup->code}/retorno/{$token}?".http_build_query([
            'receipt_url' => self::RECEIPT, 'order_nsu' => $topup->code, 'slug' => self::SLUG,
            'capture_method' => 'pix', 'transaction_nsu' => self::NSU,
        ]);
    }

    private function owner(): Admin
    {
        return Admin::firstOrCreate(['email' => 'dono@teste.com'], ['name' => 'Dono', 'password' => 'SenhaForte123', 'role' => 'owner', 'is_active' => true]);
    }

    // ------------------------------------------------------------- Criar a recarga

    public function test_recarga_gera_o_link_de_pagamento_na_infinitepay(): void
    {
        $this->get('/creditos')->assertRedirect('/doar'); // endereço antigo
        $this->get('/doar')->assertOk()->assertSee('Doe e ganhe Tropical Points')->assertSee('R$ 25')->assertSee('R$ 100')->assertSee('25 TPP');

        Livewire::test(TopupForm::class)
            ->set('amount', '50')
            ->call('create')
            ->assertRedirect(route('topups.show', Topup::firstOrFail()->code));

        $topup = Topup::firstOrFail();
        $this->assertMatchesRegularExpression('/^REC-[2-9A-HJ-NP-Z]{6}$/', $topup->code);

        $calls = $this->sentTo(self::API.'/links');
        $this->assertCount(1, $calls);
        $body = $calls[0]->data();
        $this->assertSame(self::HANDLE, $body['handle']); // sem o "$"
        $this->assertSame($topup->code, $body['order_nsu']);
        $this->assertSame([['description' => 'Doação TROPICAL — 50 TPP', 'price' => 5000, 'quantity' => 1]], $body['items']);
        $this->assertSame(['name' => 'Gustavo Dias Vieira', 'email' => 'gustavo@exemplo.com'], $body['customer']);
        $this->assertSame(url("/creditos/recarga/{$topup->code}/retorno/".OnlinePayments::token($topup->code)), $body['redirect_url']);
        $this->assertSame("https://loja.exemplo.com/api/webhooks/infinitepay/{$topup->code}/".OnlinePayments::token($topup->code), $body['webhook_url']);
        $this->assertFalse($calls[0]->hasHeader('X-Api-Key'));

        $this->assertSame('infinitepay', $topup->payment_provider);
        $this->assertSame(self::LINK, $topup->payment_url);
        $this->assertSame(5000, $topup->amount_cents);
        $this->assertTrue($topup->hasPaymentLink());
        $this->assertEqualsWithDelta(now()->addHours(24)->timestamp, $topup->payment_expires_at->timestamp, 5);
        $this->assertSame(0, $this->customer->fresh()->balance_cents); // nada creditado antes do pagamento

        $this->get("/creditos/recarga/{$topup->code}")->assertOk()
            ->assertSee('Pague com Pix ou cartão')
            ->assertSee('href="'.self::LINK.'"', false)
            ->assertSee('wire:poll.5s="check"', false);
    }

    public function test_sem_endereco_https_o_link_sai_sem_aviso_e_o_painel_explica(): void
    {
        config(['services.infinitepay.public_url' => null, 'app.url' => 'http://127.0.0.1:8000']);

        $topup = $this->topup();

        $body = $this->sentTo(self::API.'/links')[0]->data();
        $this->assertArrayNotHasKey('webhook_url', $body); // a InfinitePay só avisa endereços HTTPS
        $this->assertArrayHasKey('redirect_url', $body);   // a confirmação vem pelo retorno do jogador
        $this->assertTrue($topup->hasPaymentLink());

        $this->actingAs($this->owner(), 'admin')->get('/painel')->assertSee('não tem endereço público HTTPS');
    }

    public function test_resposta_com_checkout_url_tambem_e_aceita(): void
    {
        $this->linkBody = ['checkout_url' => self::LINK];

        $this->assertSame(self::LINK, $this->topup()->payment_url);
    }

    public function test_pacotes_e_bonus_aparecem_e_ficam_gravados_na_doacao(): void
    {
        app(CreditSettings::class)->save([1000, 5000], 500, 50000, [['min' => 5000, 'percent' => 10]]);

        $this->get('/doar')->assertSee('Doando a partir de')->assertSee('+10%');

        Livewire::test(TopupForm::class)
            ->call('pick', 5000)
            ->assertSet('amount', '50')
            ->assertSee('+ 5 TPP')
            ->assertSee('55 TPP')
            ->call('pick', 777) // valor que não é pacote: ignorado
            ->assertSet('amount', '50');

        $topup = $this->topup('50');
        $this->assertSame(500, $topup->bonus_cents);

        // Mudar as faixas depois não muda o bônus da recarga já criada.
        app(CreditSettings::class)->save([1000], 500, 50000, []);
        $this->get($this->returnUrl($topup));
        $this->assertSame(5500, $this->customer->fresh()->balance_cents);
        $this->assertSame([5000, 500], WalletTransaction::orderBy('id')->pluck('amount_cents')->all());
        $this->assertSame([WalletTransaction::TOPUP, WalletTransaction::BONUS], WalletTransaction::orderBy('id')->pluck('type')->all());
    }

    public function test_valor_fora_dos_limites_e_recusado(): void
    {
        Livewire::test(TopupForm::class)->set('amount', '2,00')->call('create')->assertHasErrors('amount');
        Livewire::test(TopupForm::class)->set('amount', '999999')->call('create')->assertHasErrors('amount');
        Livewire::test(TopupForm::class)->set('amount', 'abc')->call('create')->assertHasErrors('amount');
        // Doações só em reais inteiros (1 R$ = 1 TPP): centavos são recusados, com aviso já ao digitar.
        Livewire::test(TopupForm::class)->set('amount', '25,50')->assertSee('reais inteiros')
            ->call('create')->assertHasErrors('amount');

        $this->assertSame(0, Topup::count());
        $this->assertEmpty($this->sentTo(self::API));
    }

    public function test_limite_de_recargas_por_jogador(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->topup('10,00');
        }

        Livewire::test(TopupForm::class)->set('amount', '10,00')->call('create')->assertHasErrors('amount');
        $this->assertSame(10, Topup::count());
    }

    public function test_chave_de_api_vai_no_cabecalho_e_nunca_aparece_na_loja(): void
    {
        config(['services.infinitepay.api_key' => 'inchk_chave_secreta_de_teste']);
        $this->app->forgetInstance(PaymentGateway::class);

        $topup = $this->topup();

        $this->assertSame('inchk_chave_secreta_de_teste', $this->sentTo(self::API.'/links')[0]->header('X-Api-Key')[0]);
        $this->assertStringNotContainsString('inchk_', $this->get("/creditos/recarga/{$topup->code}")->getContent());
    }

    public function test_falha_da_infinitepay_nao_perde_a_recarga_e_permite_gerar_de_novo(): void
    {
        $this->linkStatus = 500;
        $topup = $this->topup();

        $this->assertTrue($topup->isPending());
        $this->assertNull($topup->payment_url);
        $this->assertSame('Não foi possível gerar o link de pagamento agora. Tente novamente em instantes.', $topup->payment_error);
        $this->get("/creditos/recarga/{$topup->code}")->assertSee('Gerar link novamente');

        $this->linkStatus = 200;
        $this->post("/creditos/recarga/{$topup->code}/pagamento")->assertRedirect("/creditos/recarga/{$topup->code}");
        $this->assertTrue($topup->fresh()->hasPaymentLink());
    }

    public function test_checkout_integrado_desativado_mostra_mensagem_clara(): void
    {
        $this->linkStatus = 400;
        $this->linkBody = ['message' => 'external_checkout_not_enabled'];

        $this->assertStringContainsString('checkout integrado desativado na InfinitePay', $this->topup()->payment_error);
    }

    public function test_link_fora_da_infinitepay_e_recusado(): void
    {
        $this->linkBody = ['url' => 'https://golpe.exemplo.com/pagar'];

        $topup = $this->topup();

        $this->assertNull($topup->payment_url);
        $this->assertNotNull($topup->payment_error);
    }

    public function test_outro_jogador_nao_ve_nem_mexe_na_recarga(): void
    {
        $topup = $this->topup();
        $this->actingAs($this->makeCustomer(['discord_id' => '876543210987654321', 'discord_username' => 'outro']), 'customer');

        $this->get("/creditos/recarga/{$topup->code}")->assertNotFound();
        $this->post("/creditos/recarga/{$topup->code}/pagamento")->assertNotFound();
        Livewire::test(TopupStatus::class, ['code' => $topup->code])->assertStatus(404);
    }

    public function test_paginas_de_credito_exigem_login(): void
    {
        auth('customer')->logout();

        $this->get('/doar')->assertRedirect(route('auth.discord', ['voltar' => '/doar']));
        $this->get('/minha-conta')->assertRedirect(route('auth.discord', ['voltar' => '/minha-conta']));
    }

    // ------------------------------------------------------------- Confirmação

    public function test_retorno_do_jogador_confere_na_api_e_credita(): void
    {
        $topup = $this->topup();

        $this->get($this->returnUrl($topup))->assertRedirect("/creditos/recarga/{$topup->code}");

        $check = $this->sentTo(self::API.'/payment_check');
        $this->assertCount(1, $check);
        $this->assertSame(['handle' => self::HANDLE, 'order_nsu' => $topup->code, 'transaction_nsu' => self::NSU, 'slug' => self::SLUG], $check[0]->data());

        $topup->refresh();
        $this->assertTrue($topup->isPaid());
        $this->assertSame(self::NSU, $topup->payment_nsu);
        $this->assertSame('pix', $topup->payment_method);
        $this->assertSame(self::RECEIPT, $topup->payment_receipt_url);
        $this->assertSame(5000, $this->customer->fresh()->balance_cents);
        $this->assertSame(1, WalletTransaction::where('type', WalletTransaction::TOPUP)->where('topup_id', $topup->id)->count());

        // Aviso "Doações" no Discord (sem dados pessoais).
        $discord = $this->sentTo(self::TOPUP_HOOK);
        $this->assertCount(1, $discord);
        $embed = $discord[0]->data()['embeds'][0];
        $this->assertSame("Nova doação · {$topup->code}", $embed['title']);
        $this->assertStringContainsString('doou R$ 50,00 e recebeu 50 TPP', $embed['description']);
        $this->assertStringContainsString('<@123456789012345678>', json_encode($embed));
        $this->assertStringNotContainsString('gustavo@exemplo.com', json_encode($discord[0]->data()));
        $this->assertSame('sent', $topup->fresh()->discord_status);

        $this->actingAs($this->customer->fresh(), 'customer'); // como numa nova requisição
        $this->get("/creditos/recarga/{$topup->code}")->assertSee('Obrigado pela doação!')->assertDontSee('Pagar agora');
        $this->get('/')->assertSee('wallet-chip', false)->assertSee('50 TPP'); // saldo no topo
    }

    public function test_retorno_com_endereco_adulterado_e_recusado(): void
    {
        $topup = $this->topup();

        $this->get($this->returnUrl($topup, str_repeat('a', 40)))->assertNotFound();
        $this->assertEmpty($this->sentTo(self::API.'/payment_check'));
        $this->assertTrue($topup->fresh()->isPending());
    }

    public function test_transacao_que_nao_confere_nao_credita(): void
    {
        $this->check = ['success' => false, 'paid' => false];
        $topup = $this->topup();

        $this->get($this->returnUrl($topup));
        $this->webhook($topup)->assertOk();

        $this->assertTrue($topup->fresh()->isPending());
        $this->assertSame(0, $this->customer->fresh()->balance_cents);
    }

    public function test_aviso_valido_credita_e_repetido_credita_uma_unica_vez(): void
    {
        $topup = $this->topup();

        $this->webhook($topup)->assertOk()->assertJsonPath('credited', true);
        $this->webhook($topup)->assertOk()->assertJsonPath('credited', false);
        $this->get($this->returnUrl($topup));

        $this->assertSame(5000, $this->customer->fresh()->balance_cents);
        $this->assertSame(1, WalletTransaction::where('type', WalletTransaction::TOPUP)->count());
        $this->assertCount(1, $this->sentTo(self::TOPUP_HOOK));
    }

    public function test_aviso_em_endereco_sem_assinatura_valida_e_recusado(): void
    {
        $topup = $this->topup();

        $this->webhook($topup, token: str_repeat('0', 40))->assertUnauthorized();
        $this->webhook($topup, token: OnlinePayments::token('REC-OUTRO1'))->assertUnauthorized();

        $this->assertTrue($topup->fresh()->isPending());
        $this->assertEmpty($this->sentTo(self::API.'/payment_check'));
    }

    public function test_corpo_do_aviso_nao_vale_como_prova_de_pagamento(): void
    {
        $this->check = ['success' => true, 'paid' => false];
        $topup = $this->topup();

        $this->webhook($topup)->assertOk(); // diz "pago", mas a API diz que não

        $this->assertSame(0, $this->customer->fresh()->balance_cents);
    }

    public function test_transacao_nao_encontrada_conta_como_nao_paga(): void
    {
        $this->check = ['http' => 404];
        $topup = $this->topup();

        $this->webhook($topup)->assertOk();

        $this->assertTrue($topup->fresh()->isPending());
    }

    public function test_valor_menor_nao_credita_e_avisa_nos_logs(): void
    {
        $this->check['amount'] = 1000;
        $topup = $this->topup();

        $this->webhook($topup)->assertOk();

        $this->assertSame(0, $this->customer->fresh()->balance_cents);
        $this->assertSame(1, AuditLog::where('event', 'topup.payment_mismatch')->count());
    }

    public function test_cartao_parcelado_com_juros_credita_o_valor_da_recarga(): void
    {
        $this->check = ['success' => true, 'paid' => true, 'amount' => 5000, 'paid_amount' => 5600, 'installments' => 6, 'capture_method' => 'credit_card'];
        $topup = $this->topup();

        $this->webhook($topup)->assertOk()->assertJsonPath('credited', true);

        $this->assertSame(5000, $this->customer->fresh()->balance_cents); // juros ficam com a operadora
        $this->actingAs($this->owner(), 'admin')->get("/painel/recargas/{$topup->id}")
            ->assertSee('InfinitePay · Cartão de crédito')->assertSee(self::NSU)->assertSee(self::RECEIPT);
    }

    public function test_aviso_de_outra_cobranca_e_ignorado(): void
    {
        $topup = $this->topup();

        $this->webhook($topup, ['invoice_slug' => self::SLUG, 'transaction_nsu' => self::NSU, 'order_nsu' => 'REC-OUTRO1'])
            ->assertOk()->assertJsonPath('message', 'Ignorado.');

        $this->assertEmpty($this->sentTo(self::API.'/payment_check'));
    }

    public function test_infinitepay_fora_do_ar_pede_reenvio_e_o_comando_confere_depois(): void
    {
        $this->check = ['http' => 503];
        $topup = $this->topup();

        $this->webhook($topup)->assertStatus(400); // a InfinitePay reenvia avisos com erro
        $this->assertSame(self::NSU, $topup->fresh()->payment_nsu);
        $this->assertSame(0, $this->customer->fresh()->balance_cents);

        $this->check = ['success' => true, 'paid' => true, 'amount' => 5000, 'paid_amount' => 5000, 'capture_method' => 'pix'];
        $this->artisan('pedidos:conferir-pagamentos')->assertSuccessful();

        $this->assertTrue($topup->fresh()->isPaid());
        $this->assertSame(5000, $this->customer->fresh()->balance_cents);
    }

    public function test_retorno_com_infinitepay_fora_do_ar_e_conferido_pela_pagina_da_recarga(): void
    {
        $this->check = ['http' => 503];
        $topup = $this->topup();

        $this->get($this->returnUrl($topup))->assertRedirect("/creditos/recarga/{$topup->code}")
            ->assertSessionHas(TopupController::SESSION_PENDING_CHECK.'.'.$topup->code);

        $this->check = ['success' => true, 'paid' => true, 'amount' => 5000, 'paid_amount' => 5000, 'capture_method' => 'pix'];
        Cache::flush();

        Livewire::test(TopupStatus::class, ['code' => $topup->code])
            ->call('check')
            ->assertRedirect(route('topups.show', $topup->code));

        $this->assertSame(5000, $this->customer->fresh()->balance_cents);
    }

    public function test_pago_depois_de_cancelado_fica_registrado_para_a_equipe(): void
    {
        $topup = $this->topup();
        $this->travel(25)->hours();
        $this->artisan('pedidos:conferir-pagamentos')->assertSuccessful();
        $this->assertSame(Topup::STATUS_CANCELED, $topup->fresh()->status);

        $this->webhook($topup)->assertOk();

        $this->assertSame(0, $this->customer->fresh()->balance_cents);
        $this->assertSame(1, AuditLog::where('event', 'topup.paid_after_cancel')->count());
        $this->assertEmpty($this->sentTo(self::TOPUP_HOOK));
    }

    public function test_conferir_pagamento_pelo_painel(): void
    {
        $this->check = ['http' => 503];
        $topup = $this->topup();
        $this->webhook($topup)->assertStatus(400);

        $this->check = ['success' => true, 'paid' => true, 'amount' => 5000, 'paid_amount' => 5000, 'capture_method' => 'pix'];
        $this->actingAs($this->owner(), 'admin');

        $this->get("/painel/recargas/{$topup->id}")->assertSee('Conferir na InfinitePay');
        $this->post("/painel/recargas/{$topup->id}/conferir")->assertSessionHas('success', 'Pagamento confirmado pela InfinitePay: Tropical Points adicionados ao jogador.');
        $this->assertSame(5000, $this->customer->fresh()->balance_cents);
        $this->get('/painel/recargas')->assertSee($topup->code)->assertSee('Paga');
    }

    // ------------------------------------------------------------- Prazo e agendamento

    public function test_comando_cancela_recargas_com_prazo_vencido(): void
    {
        $topup = $this->topup();
        $this->travel(25)->hours();

        $this->get("/creditos/recarga/{$topup->code}")->assertSee('Prazo de pagamento encerrado')->assertDontSee('Pagar agora');
        $this->artisan('pedidos:conferir-pagamentos')->assertSuccessful();

        $this->assertSame(Topup::STATUS_CANCELED, $topup->fresh()->status);
        $this->get("/creditos/recarga/{$topup->code}")->assertSee('Doação cancelada');
    }

    public function test_comando_esta_agendado(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('pedidos:conferir-pagamentos')->assertSuccessful();
    }

    // ------------------------------------------------------------- Ligada / desligada

    public function test_desligada_nao_permite_doacao_e_a_loja_fica_demonstrativa(): void
    {
        config(['services.infinitepay.enabled' => false]); // InfiniteTag preenchida, mas desligada
        $this->app->forgetInstance(PaymentGateway::class);

        $this->get('/doar')->assertSee('Doações em breve')->assertDontSee('wire:submit="create"', false);
        Livewire::test(TopupForm::class)->set('amount', '50')->call('create')->assertHasErrors('amount');

        $this->assertSame(0, Topup::count());
        $this->assertEmpty($this->sentTo(self::API));
        $this->get('/')->assertSee('Versão demonstrativa');
        $topup = Topup::create(['code' => 'REC-TESTE2', 'customer_id' => $this->customer->id, 'amount_cents' => 5000, 'status' => 'pending']);
        $this->webhook($topup)->assertNotFound();
    }

    public function test_ligada_sem_infinitetag_continua_desligada_e_avisa_no_painel(): void
    {
        config(['services.infinitepay.handle' => '']);
        $this->app->forgetInstance(PaymentGateway::class);

        $this->get('/')->assertSee('Versão demonstrativa');
        $this->actingAs($this->owner(), 'admin')->get('/painel')->assertSee('INFINITEPAY_HANDLE');
    }

    public function test_ligada_a_loja_sai_do_modo_demonstrativo(): void
    {
        $this->get('/')->assertDontSee('Versão demonstrativa')->assertSee('Tropical Points na hora');
        $this->get('/produtos/vortex-gt-r')->assertSee('em Tropical Points')->assertSee('pela InfinitePay');
    }
}
