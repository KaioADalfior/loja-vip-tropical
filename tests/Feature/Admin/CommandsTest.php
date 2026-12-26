<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use Illuminate\Support\Facades\Hash;

class CommandsTest extends AdminTestCase
{
    public function test_admin_create_cria_o_primeiro_como_dono(): void
    {
        $this->artisan('admin:create', ['--name' => 'Kaio', '--email' => 'KAIO@Detroit.com'])
            ->expectsQuestion('Senha (mínimo 10 caracteres, com letras maiúsculas, minúsculas e números)', 'SenhaForte123')
            ->expectsQuestion('Confirme a senha', 'SenhaForte123')
            ->assertSuccessful();

        $admin = Admin::where('email', 'kaio@detroit.com')->firstOrFail();
        $this->assertSame('owner', $admin->role);
        $this->assertTrue(Hash::check('SenhaForte123', $admin->password));
        $this->assertDatabaseHas('audit_logs', ['event' => 'admin.created']);
    }

    public function test_segundo_admin_e_administrador_comum(): void
    {
        $this->owner();

        $this->artisan('admin:create', ['--name' => 'Equipe', '--email' => 'equipe@detroit.com'])
            ->expectsQuestion('Senha (mínimo 10 caracteres, com letras maiúsculas, minúsculas e números)', 'SenhaForte123')
            ->expectsQuestion('Confirme a senha', 'SenhaForte123')
            ->assertSuccessful();

        $this->assertSame('admin', Admin::where('email', 'equipe@detroit.com')->value('role'));
    }

    public function test_rejeita_senha_fraca_e_confirmacao_diferente(): void
    {
        $this->artisan('admin:create', ['--name' => 'X', '--email' => 'x@detroit.com'])
            ->expectsQuestion('Senha (mínimo 10 caracteres, com letras maiúsculas, minúsculas e números)', '123456')
            ->expectsQuestion('Confirme a senha', '123456')
            ->assertFailed();

        $this->artisan('admin:create', ['--name' => 'X', '--email' => 'x@detroit.com'])
            ->expectsQuestion('Senha (mínimo 10 caracteres, com letras maiúsculas, minúsculas e números)', 'SenhaForte123')
            ->expectsQuestion('Confirme a senha', 'OutraSenha123')
            ->assertFailed();

        $this->assertSame(0, Admin::count());
    }

    public function test_rejeita_email_duplicado_ou_invalido(): void
    {
        $this->owner();

        $this->artisan('admin:create', ['--name' => 'X', '--email' => 'dono@teste.com'])->assertFailed();
        $this->artisan('admin:create', ['--name' => 'X', '--email' => 'nao-e-email'])->assertFailed();
    }

    public function test_admin_password_redefine_a_senha(): void
    {
        $admin = $this->owner();

        $this->artisan('admin:password', ['email' => 'dono@teste.com'])
            ->expectsQuestion('Nova senha', 'NovaSenha12345')
            ->expectsQuestion('Confirme a nova senha', 'NovaSenha12345')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('NovaSenha12345', $admin->fresh()->password));
        $this->artisan('admin:password', ['email' => 'ninguem@x.com'])->assertFailed();
    }
}
