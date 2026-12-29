<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureAdminIsActive;
use App\Models\Admin;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Minha senha: qualquer usuário do painel troca a própria senha.
 * As outras sessões dele (outro computador, celular) são encerradas.
 */
class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('admin.password');
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string', 'current_password:admin'],
            'password' => ['required', 'string', 'max:200', 'confirmed', 'different:current_password', Admin::passwordRule()],
        ], [
            'current_password.current_password' => 'A senha atual está incorreta.',
            'password.confirmed' => 'A confirmação não é igual à nova senha.',
            'password.different' => 'A nova senha precisa ser diferente da atual.',
        ], ['current_password' => 'senha atual', 'password' => 'nova senha']);

        /** @var Admin $admin */
        $admin = $request->user('admin');
        $admin->forceFill(['password' => $request->input('password'), 'remember_token' => null])->save();

        EnsureAdminIsActive::rememberPassword($request, $admin);
        $request->session()->regenerate();

        $audit->record('admin.password_changed', "{$admin->name} trocou a própria senha", $admin, admin: $admin);

        return redirect()->route('admin.password.edit')->with('success', 'Senha alterada. Se você estava logado em outro aparelho, vai precisar entrar de novo lá.');
    }
}
