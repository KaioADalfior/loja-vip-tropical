<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Aba Equipe: o Dono cria usuários do painel e escolhe, área por área, o que cada um acessa.
 */
class TeamTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('admin-login-ip:127.0.0.1');
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Suporte Ana', 'email' => 'ana@tropical.com', 'role' => 'admin',
            'password' => 'SenhaDaAna2027', 'password_confirmation' => 'SenhaDaAna2027',
            'permissions' => ['orders', 'customers', 'products'], 'is_active' => '1',
        ], $override);
    }

    private function member(array $permissions, array $attrs = []): Admin
    {
        return Admin::create(array_merge([
            'name' => 'Membro', 'email' => 'membro@teste.com', 'password' => 'SenhaForte123',
            'role' => 'admin', 'is_active' => true, 'permissions' => $permissions,
        ], $attrs));
    }

    public function test_so_o_dono_acessa_a_equipe(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->get('/painel/equipe')->assertForbidden();
        $this->get('/painel/equipe/create')->assertForbidden();
        $this->post('/painel/equipe', $this->payload())->assertForbidden();
        $this->get('/painel')->assertOk()->assertDontSee('Equipe');

        // Nem dando todas as áreas: a Equipe não é delegável.
        $this->actingAs($this->member(array_keys(Admin::AREAS)), 'admin');
        $this->get('/painel/equipe')->assertForbidden();

        $this->asOwner()->get('/painel/equipe')->assertOk()
            ->assertSee('Dono Teste')->assertSee('Acesso total');
    }

    public function test_dono_cria_usuario_que_entra_e_ve_so_as_areas_marcadas(): void
    {
        $this->asOwner();

        $this->post('/painel/equipe', $this->payload())->assertRedirect('/painel/equipe')->assertSessionHasNoErrors();

        $ana = Admin::where('email', 'ana@tropical.com')->firstOrFail();
        $this->assertSame('admin', $ana->role);
        $this->assertSame(['orders', 'customers', 'products'], $ana->permissions);
        $this->assertTrue(Hash::check('SenhaDaAna2027', $ana->password));
        $this->assertDatabaseHas('audit_logs', ['event' => 'admin.created', 'subject_id' => $ana->id]);
        $this->get('/painel/equipe')->assertSee('ana@tropical.com')->assertSee('3 áreas');

        // A Ana entra com a senha que o Dono definiu.
        $this->post('/painel/logout');
        $this->post('/painel/login', ['email' => 'ana@tropical.com', 'password' => 'SenhaDaAna2027'])->assertRedirect('/painel');

        $this->get('/painel')->assertOk()
            ->assertSee('Pedidos')->assertSee('Jogadores')->assertSee('Produtos')
            ->assertDontSee('href="'.route('admin.banners.index').'"', false)
            ->assertDontSee('href="'.route('admin.logs.index').'"', false)
            ->assertDontSee('href="'.route('admin.settings.edit').'"', false)
            ->assertDontSee('Atividade recente'); // sem a área Logs

        $this->get('/painel/pedidos')->assertOk();
        $this->get('/painel/jogadores')->assertOk();
        $this->get('/painel/produtos')->assertOk();
        $this->get('/painel/produtos/create')->assertOk();

        foreach (['/painel/banners', '/painel/categorias', '/painel/planos', '/painel/recargas', '/painel/logs',
            '/painel/cupons', '/painel/creditos', '/painel/webhooks', '/painel/configuracoes', '/painel/equipe'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_sub_permissoes_dependem_da_area_principal(): void
    {
        $member = $this->member(['orders', 'orders.cpf', 'customers.balance']);

        $this->assertTrue($member->canAccess('orders.cpf'));
        $this->assertFalse($member->canAccess('orders.refund'));
        $this->assertFalse($member->canAccess('customers.balance')); // sem "Jogadores", não vale
        $this->assertFalse($member->canAccess('qualquer-coisa'));
        $this->assertTrue($this->owner()->canAccess('orders.refund'));

        // Ao salvar, sub-permissão sem a área principal é descartada.
        $this->asOwner()->post('/painel/equipe', $this->payload(['permissions' => ['orders', 'orders.refund', 'customers.block']]))->assertSessionHasNoErrors();
        $this->assertSame(['orders', 'orders.refund'], Admin::where('email', 'ana@tropical.com')->value('permissions'));
    }

    public function test_area_delegada_abre_o_que_antes_era_so_do_dono(): void
    {
        $this->actingAs($this->member(['settings', 'coupons', 'credits', 'webhooks']), 'admin');

        $this->get('/painel/configuracoes')->assertOk();
        $this->get('/painel/cupons')->assertOk();
        $this->get('/painel/creditos')->assertOk();
        $this->get('/painel/webhooks')->assertOk();
        $this->get('/painel/produtos')->assertForbidden();
    }

    public function test_acoes_sensiveis_respeitam_a_sub_permissao(): void
    {
        $customer = $this->makeCustomer(balance: 1000);
        $adjust = ['direction' => 'credit', 'amount' => '10', 'reason' => 'Evento'];

        $this->actingAs($this->member(['customers']), 'admin');
        $this->get("/painel/jogadores/{$customer->id}")->assertOk()->assertDontSee('Ajustar saldo')->assertDontSee('Bloquear jogador');
        $this->post("/painel/jogadores/{$customer->id}/ajustar-saldo", $adjust)->assertForbidden();
        $this->post("/painel/jogadores/{$customer->id}/bloquear", ['block_reason' => 'x'])->assertForbidden();

        $this->actingAs($this->member(['customers', 'customers.balance'], ['email' => 'saldo@teste.com']), 'admin');
        $this->get("/painel/jogadores/{$customer->id}")->assertSee('Ajustar saldo')->assertDontSee('Bloquear jogador');
        $this->post("/painel/jogadores/{$customer->id}/ajustar-saldo", $adjust)->assertSessionHas('success');
        $this->assertSame(2000, $customer->fresh()->balance_cents);
    }

    public function test_validacoes_do_cadastro(): void
    {
        $this->asOwner();

        $this->post('/painel/equipe', $this->payload(['email' => 'dono@teste.com']))->assertSessionHasErrors('email');
        $this->post('/painel/equipe', $this->payload(['password' => 'fraca', 'password_confirmation' => 'fraca']))->assertSessionHasErrors('password');
        $this->post('/painel/equipe', $this->payload(['password_confirmation' => 'OutraSenha2027']))->assertSessionHasErrors('password');
        $this->post('/painel/equipe', $this->payload(['permissions' => []]))->assertSessionHasErrors(['permissions' => 'Marque pelo menos uma área que este usuário pode acessar.']);
        $this->post('/painel/equipe', $this->payload(['permissions' => ['orders', 'hack']]))->assertSessionHasErrors('permissions.1');
        $this->post('/painel/equipe', $this->payload(['role' => 'root']))->assertSessionHasErrors('role');
        $this->assertSame(1, Admin::count());

        // Dono não precisa marcar áreas (tem acesso a tudo).
        $this->post('/painel/equipe', $this->payload(['role' => 'owner', 'permissions' => []]))->assertSessionHasNoErrors();
        $this->assertTrue(Admin::where('email', 'ana@tropical.com')->firstOrFail()->isOwner());
    }

    public function test_editar_troca_areas_e_senha_e_desativa(): void
    {
        $member = $this->member(['orders']);
        $oldHash = $member->password;
        $this->asOwner();

        $this->get("/painel/equipe/{$member->id}/edit")->assertOk()
            ->assertSee('value="membro@teste.com"', false)
            ->assertSee('Deixe em branco para manter a senha atual');

        // Sem senha: mantém a atual.
        $this->put("/painel/equipe/{$member->id}", $this->payload(['name' => 'Membro', 'email' => 'membro@teste.com', 'password' => '', 'password_confirmation' => '', 'permissions' => ['orders', 'logs']]))
            ->assertRedirect('/painel/equipe')->assertSessionHasNoErrors();
        $member->refresh();
        $this->assertSame($oldHash, $member->password);
        $this->assertSame(['orders', 'logs'], $member->permissions);
        $this->assertDatabaseHas('audit_logs', ['event' => 'admin.updated', 'subject_id' => $member->id]);

        // Com senha: troca e registra.
        $this->put("/painel/equipe/{$member->id}", $this->payload(['email' => 'membro@teste.com', 'password' => 'NovaSenha2027', 'password_confirmation' => 'NovaSenha2027']))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NovaSenha2027', $member->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['event' => 'admin.password_reset', 'subject_id' => $member->id]);

        // Desativar.
        $this->put("/painel/equipe/{$member->id}", $this->payload(['email' => 'membro@teste.com', 'password' => '', 'password_confirmation' => '', 'is_active' => '0']))->assertSessionHasNoErrors();
        $this->assertFalse($member->fresh()->is_active);
        $this->get('/painel/equipe')->assertSee('Desativado');
    }

    public function test_dono_nao_se_rebaixa_nem_se_desativa_e_sempre_sobra_um_dono(): void
    {
        $owner = $this->owner();
        $this->asOwner();
        $self = ['name' => 'Dono Teste', 'email' => 'dono@teste.com', 'password' => '', 'password_confirmation' => ''];

        $this->put("/painel/equipe/{$owner->id}", $self + ['role' => 'admin', 'permissions' => ['orders'], 'is_active' => '1'])
            ->assertSessionHasErrors(['role' => 'Você não pode tirar o seu próprio acesso de Dono.']);
        $this->put("/painel/equipe/{$owner->id}", $self + ['role' => 'owner', 'is_active' => '0'])
            ->assertSessionHasErrors(['is_active' => 'Você não pode desativar a sua própria conta.']);
        $this->assertTrue($owner->fresh()->isOwner());
        $this->assertTrue($owner->fresh()->is_active);

        // Outro Dono pode ser rebaixado (ainda sobra este).
        $second = $this->owner(['email' => 'socio@teste.com', 'name' => 'Sócio']);
        $this->put("/painel/equipe/{$second->id}", ['name' => 'Sócio', 'email' => 'socio@teste.com', 'role' => 'admin', 'permissions' => ['orders'], 'is_active' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertFalse($second->fresh()->isOwner());
    }

    public function test_trocar_a_senha_de_alguem_encerra_a_sessao_dele(): void
    {
        $member = $this->member(['orders']);

        $this->post('/painel/login', ['email' => 'membro@teste.com', 'password' => 'SenhaForte123'])->assertRedirect('/painel');
        $this->get('/painel/pedidos')->assertOk();

        $member->update(['password' => 'TrocadaPeloDono2027']); // o Dono redefiniu em outra sessão
        $this->app['auth']->forgetGuards(); // próxima requisição lê o usuário do banco, como no servidor real

        $this->get('/painel/pedidos')->assertRedirect('/painel/login');
        $this->get('/painel/login')->assertSee('Sua senha foi alterada. Entre novamente.');
    }

    public function test_desativar_encerra_a_sessao(): void
    {
        $member = $this->member(['orders']);
        $this->actingAs($member, 'admin')->get('/painel/pedidos')->assertOk();

        $member->update(['is_active' => false]);
        $this->get('/painel/pedidos')->assertRedirect('/painel/login');
        $this->post('/painel/login', ['email' => 'membro@teste.com', 'password' => 'SenhaForte123'])->assertSessionHasErrors('email');
    }

    public function test_qualquer_usuario_troca_a_propria_senha(): void
    {
        $member = $this->member(['orders']);
        $this->post('/painel/login', ['email' => 'membro@teste.com', 'password' => 'SenhaForte123']);

        $this->get('/painel/minha-senha')->assertOk()->assertSee('Senha atual');

        $this->put('/painel/minha-senha', ['current_password' => 'errada', 'password' => 'MinhaNova2027', 'password_confirmation' => 'MinhaNova2027'])
            ->assertSessionHasErrors('current_password');
        $this->put('/painel/minha-senha', ['current_password' => 'SenhaForte123', 'password' => 'curta', 'password_confirmation' => 'curta'])
            ->assertSessionHasErrors('password');

        $this->put('/painel/minha-senha', ['current_password' => 'SenhaForte123', 'password' => 'MinhaNova2027', 'password_confirmation' => 'MinhaNova2027'])
            ->assertRedirect('/painel/minha-senha')->assertSessionHas('success');
        $this->assertTrue(Hash::check('MinhaNova2027', $member->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['event' => 'admin.password_changed', 'admin_id' => $member->id]);

        // Continua logado nesta sessão.
        $this->get('/painel/pedidos')->assertOk();
    }

    public function test_administrador_antigo_sem_areas_salvas_mantem_o_acesso_de_antes(): void
    {
        $legacy = $this->admin(); // criado pelo terminal, sem permissões gravadas
        $this->assertNull($legacy->permissions);

        foreach (Admin::DEFAULT_PERMISSIONS as $area) {
            $this->assertTrue($legacy->canAccess($area), $area);
        }
        foreach (['coupons', 'credits', 'webhooks', 'settings', 'orders.refund', 'orders.cpf', 'customers.balance', 'customers.block'] as $area) {
            $this->assertFalse($legacy->canAccess($area), $area);
        }

        $this->asOwner()->get("/painel/equipe/{$legacy->id}/edit")->assertOk()
            ->assertSee('name="permissions[]" value="products" checked', false)
            ->assertDontSee('name="permissions[]" value="settings" checked', false);
    }

    public function test_dashboard_mostra_so_o_que_o_usuario_pode_ver(): void
    {
        $this->actingAs($this->member(['orders']), 'admin');

        $this->get('/painel')->assertOk()
            ->assertSee('Pedidos pagos')
            ->assertDontSee('Produtos ativos')
            ->assertDontSee('Novo produto')
            ->assertDontSee('Produtos atualizados')
            ->assertDontSee('Atividade recente');
    }
}
