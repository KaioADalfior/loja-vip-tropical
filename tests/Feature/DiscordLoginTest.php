<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Login dos jogadores com o Discord (OAuth2), com a API do Discord simulada. */
class DiscordLoginTest extends TestCase
{
    private array $me = [
        'id' => '123456789012345678', 'username' => 'gustavo.dias', 'global_name' => 'Gustavo',
        'avatar' => 'a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4', 'email' => 'gustavo@exemplo.com', 'verified' => true,
    ];

    private int $tokenStatus = 200;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.discord_oauth.client_id' => '111222333444555666',
            'services.discord_oauth.client_secret' => 'segredo-do-app',
            'services.discord_oauth.api_url' => 'https://discord.com/api/v10',
            'services.discord_oauth.authorize_url' => 'https://discord.com/oauth2/authorize',
        ]);

        Http::fake(function (Request $request) {
            return match (true) {
                str_ends_with($request->url(), '/oauth2/token') => Http::response($this->tokenStatus === 200 ? ['access_token' => 'token-de-teste', 'token_type' => 'Bearer'] : ['error' => 'invalid_grant'], $this->tokenStatus),
                str_ends_with($request->url(), '/users/@me') => Http::response($this->me),
                default => Http::response([], 404),
            };
        });
    }

    /** Começa o login e devolve o "state" guardado na sessão. */
    private function start(string $back = '/creditos'): string
    {
        $response = $this->get('/entrar?voltar='.urlencode($back));
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://discord.com/oauth2/authorize?', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame('111222333444555666', $query['client_id']);
        $this->assertSame(route('auth.discord.callback'), $query['redirect_uri']);
        $this->assertSame('identify email', $query['scope']);
        $this->assertArrayNotHasKey('client_secret', $query);

        return $query['state'];
    }

    public function test_login_cria_a_conta_e_volta_para_a_pagina_de_origem(): void
    {
        $state = $this->start('/creditos');

        $this->get("/entrar/discord/retorno?code=codigo-123&state={$state}")
            ->assertRedirect('/creditos')
            ->assertSessionHas('notice');

        $customer = Customer::firstOrFail();
        $this->assertSame('123456789012345678', $customer->discord_id);
        $this->assertSame('gustavo.dias', $customer->discord_username);
        $this->assertSame('Gustavo', $customer->discord_name);
        $this->assertSame('gustavo@exemplo.com', $customer->email);
        $this->assertSame(0, $customer->balance_cents);
        $this->assertNotNull($customer->last_login_at);
        $this->assertAuthenticatedAs($customer, 'customer');
        $this->assertGuest('admin');

        // O segredo vai só para o Discord, no servidor.
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/oauth2/token') && $r['client_secret'] === 'segredo-do-app' && $r['code'] === 'codigo-123');
    }

    public function test_segundo_login_atualiza_o_perfil_sem_trocar_o_email_salvo(): void
    {
        $existing = $this->makeCustomer(['email' => 'outro@exemplo.com'], 2500);
        $this->me['username'] = 'novo.nome';

        $state = $this->start();
        $this->get("/entrar/discord/retorno?code=x&state={$state}");

        $this->assertSame(1, Customer::count());
        $existing->refresh();
        $this->assertSame('novo.nome', $existing->discord_username);
        $this->assertSame('outro@exemplo.com', $existing->email);
        $this->assertSame(2500, $existing->balance_cents);
    }

    public function test_state_diferente_e_recusado(): void
    {
        $this->start();

        $this->get('/entrar/discord/retorno?code=x&state=forjado')->assertRedirect('/')->assertSessionHas('cart_error');
        $this->get('/entrar/discord/retorno?code=x')->assertRedirect('/');

        $this->assertSame(0, Customer::count());
        $this->assertGuest('customer');
        Http::assertNothingSent();
    }

    public function test_state_so_vale_uma_vez(): void
    {
        $state = $this->start();
        $this->get("/entrar/discord/retorno?code=x&state={$state}");
        auth('customer')->logout();

        $this->get("/entrar/discord/retorno?code=x&state={$state}")->assertSessionHas('cart_error');
        $this->assertGuest('customer');
    }

    public function test_discord_recusando_o_codigo_mostra_mensagem(): void
    {
        $this->tokenStatus = 400;
        $state = $this->start();

        $this->get("/entrar/discord/retorno?code=x&state={$state}")
            ->assertRedirect('/')
            ->assertSessionHas('cart_error', 'O Discord não confirmou o login. Tente entrar de novo.');
        $this->assertGuest('customer');
    }

    public function test_email_nao_verificado_nao_e_salvo(): void
    {
        $this->me['verified'] = false;
        $state = $this->start();
        $this->get("/entrar/discord/retorno?code=x&state={$state}");

        $this->assertNull(Customer::firstOrFail()->email);
    }

    public function test_jogador_bloqueado_nao_entra(): void
    {
        $this->makeCustomer()->forceFill(['is_blocked' => true])->save();
        $state = $this->start();

        $this->get("/entrar/discord/retorno?code=x&state={$state}")->assertRedirect('/')->assertSessionHas('cart_error');
        $this->assertGuest('customer');
    }

    public function test_sem_aplicativo_configurado_o_login_fica_indisponivel(): void
    {
        config(['services.discord_oauth.client_secret' => '']);

        $this->get('/entrar')->assertRedirect('/')->assertSessionHas('cart_error', 'O login com Discord ainda não está disponível nesta loja.');
    }

    public function test_voltar_so_aceita_enderecos_desta_loja(): void
    {
        $state = $this->start('https://golpe.example/roubo');
        $this->get("/entrar/discord/retorno?code=x&state={$state}")->assertRedirect(route('account.show'));

        auth('customer')->logout();
        $state = $this->start('//golpe.example');
        $this->get("/entrar/discord/retorno?code=x&state={$state}")->assertRedirect(route('account.show'));
    }

    public function test_cabecalho_mostra_entrar_ou_saldo_e_sair_encerra_a_sessao(): void
    {
        $this->get('/')->assertSee('Entrar com Discord')->assertDontSee('class="wallet-chip', false);

        $customer = $this->loginCustomer($this->makeCustomer(['discord_avatar' => str_repeat('a', 32)], 4250));
        $this->get('/')->assertSee('class="wallet-chip', false)->assertSee('R$ 42,50')
            ->assertSee('https://cdn.discordapp.com/avatars/', false)
            ->assertDontSee('Entrar com Discord');

        $this->post('/sair')->assertRedirect('/');
        $this->assertGuest('customer');
    }

    public function test_avatar_com_formato_invalido_nao_vira_url(): void
    {
        $customer = $this->makeCustomer(['discord_avatar' => '"><script>alert(1)</script>']);

        $this->assertNull($customer->avatarUrl());
        $this->assertSame('https://cdn.discordapp.com/avatars/123456789012345678/a_'.str_repeat('f', 32).'.png?size=64',
            $customer->forceFill(['discord_avatar' => 'a_'.str_repeat('f', 32)])->avatarUrl());
    }

    public function test_csp_libera_somente_o_cdn_de_avatares_do_discord(): void
    {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("img-src 'self' data: blob: https://cdn.discordapp.com", $csp);
        $this->assertStringNotContainsString('discord.com/api', $csp);
    }
}
