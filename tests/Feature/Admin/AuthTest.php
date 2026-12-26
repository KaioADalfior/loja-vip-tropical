<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use Illuminate\Support\Facades\RateLimiter;

class AuthTest extends AdminTestCase
{
    public function test_visitante_e_redirecionado_para_o_login(): void
    {
        foreach (['/painel', '/painel/produtos', '/painel/categorias/create', '/painel/configuracoes', '/painel/logs'] as $uri) {
            $this->get($uri)->assertRedirect('/painel/login');
        }
        $this->post('/painel/produtos', [])->assertRedirect('/painel/login');
        $this->delete('/painel/produtos/1')->assertRedirect('/painel/login');
    }

    public function test_login_com_sucesso_registra_log_e_ultimo_acesso(): void
    {
        $admin = $this->owner();

        $this->post('/painel/login', ['email' => 'dono@teste.com', 'password' => 'SenhaForte123'])
            ->assertRedirect('/painel');

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertNotNull($admin->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', ['event' => 'admin.login', 'admin_id' => $admin->id]);
    }

    public function test_senha_errada_mostra_mensagem_generica_e_registra_tentativa(): void
    {
        $this->owner();

        $this->from('/painel/login')->post('/painel/login', ['email' => 'dono@teste.com', 'password' => 'errada'])
            ->assertRedirect('/painel/login')
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);

        $this->from('/painel/login')->post('/painel/login', ['email' => 'naoexiste@teste.com', 'password' => 'x'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);

        $this->assertGuest('admin');
        $this->assertSame(2, AuditLog::where('event', 'admin.login_failed')->count());
        $this->assertStringNotContainsString('errada', json_encode(AuditLog::pluck('properties')));
    }

    public function test_bloqueia_apos_cinco_tentativas(): void
    {
        RateLimiter::clear('admin-login:dono@teste.com|127.0.0.1');
        $this->owner();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/painel/login', ['email' => 'dono@teste.com', 'password' => 'errada']);
        }

        // Mesmo com a senha certa, fica bloqueado.
        $this->post('/painel/login', ['email' => 'dono@teste.com', 'password' => 'SenhaForte123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest('admin');
        $this->assertStringContainsString('Muitas tentativas', session('errors')->first('email'));
    }

    public function test_admin_desativado_nao_entra_e_e_expulso_se_estiver_logado(): void
    {
        $admin = $this->owner(['is_active' => false]);

        $this->post('/painel/login', ['email' => 'dono@teste.com', 'password' => 'SenhaForte123'])->assertSessionHasErrors('email');
        $this->assertGuest('admin');

        $this->actingAs($admin, 'admin')->get('/painel')->assertRedirect('/painel/login');
        $this->assertGuest('admin');
    }

    public function test_logout_encerra_a_sessao(): void
    {
        $this->asOwner()->post('/painel/logout')->assertRedirect('/painel/login');
        $this->assertGuest('admin');
        $this->assertDatabaseHas('audit_logs', ['event' => 'admin.logout']);
    }

    public function test_admin_logado_nao_ve_tela_de_login(): void
    {
        $this->asOwner()->get('/painel/login')->assertRedirect('/painel');
    }

    public function test_paginas_do_painel_tem_cabecalhos_de_seguranca(): void
    {
        $this->get('/painel/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('noindex, nofollow', false);

        $this->assertStringContainsString('no-store', $this->asOwner()->get('/painel')->headers->get('Cache-Control'));
    }

    public function test_loja_publica_nao_carrega_arquivos_do_painel(): void
    {
        $this->get('/')->assertDontSee('admin.css', false)->assertDontSee('admin.js', false)->assertDontSee('/painel', false);
    }

    public function test_senha_e_armazenada_com_hash(): void
    {
        $admin = $this->owner();
        $this->assertNotSame('SenhaForte123', $admin->getRawOriginal('password'));
        $this->assertStringStartsWith('$2y$', $admin->getRawOriginal('password'));
    }
}
