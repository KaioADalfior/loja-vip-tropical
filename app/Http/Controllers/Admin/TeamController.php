<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureAdminIsActive;
use App\Http\Requests\Admin\TeamMemberRequest;
use App\Models\Admin;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Aba Equipe: o Dono cria os usuários do painel e escolhe as áreas que cada um acessa.
 * Não há exclusão: desativar tira o acesso na hora e mantém o histórico nos Logs.
 */
class TeamController extends Controller
{
    public function index(): View
    {
        return view('admin.team.index', [
            'members' => Admin::orderByDesc('is_active')
                ->orderByRaw("case when role = 'owner' then 0 else 1 end")
                ->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.team.form', ['member' => new Admin(['role' => 'admin', 'is_active' => true, 'permissions' => []])]);
    }

    public function store(TeamMemberRequest $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();

        $member = Admin::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
            'permissions' => $data['role'] === 'owner' ? null : Admin::normalizePermissions($data['permissions'] ?? []),
            'is_active' => $data['is_active'] ?? true,
        ]);

        $audit->record('admin.created', "Usuário do painel {$member->name} criado", $member, [
            'e-mail' => $member->email,
            'nível' => Admin::ROLES[$member->role],
            'áreas' => $member->isOwner() ? 'Acesso total' : implode(', ', $member->permissionLabels()),
        ]);

        return redirect()->route('admin.team.index')->with('success', "Usuário {$member->name} criado. Passe o e-mail e a senha para ele entrar em ".route('admin.login').'.');
    }

    public function edit(Admin $member): View
    {
        return view('admin.team.form', ['member' => $member]);
    }

    public function update(TeamMemberRequest $request, Admin $member, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $before = ['nível' => Admin::ROLES[$member->role], 'áreas' => $this->areasText($member), 'situação' => $member->is_active ? 'Ativo' : 'Desativado', 'e-mail' => $member->email];

        $member->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'permissions' => $data['role'] === 'owner' ? null : Admin::normalizePermissions($data['permissions'] ?? []),
            'is_active' => $data['is_active'] ?? false,
        ]);

        $passwordChanged = filled($data['password'] ?? null);
        if ($passwordChanged) {
            $member->password = $data['password'];
            $member->remember_token = null;
        }

        DB::transaction(fn () => $member->save());

        $after = ['nível' => Admin::ROLES[$member->role], 'áreas' => $this->areasText($member), 'situação' => $member->is_active ? 'Ativo' : 'Desativado', 'e-mail' => $member->email];
        $changes = [];
        foreach ($after as $key => $value) {
            if ($before[$key] !== $value) {
                $changes[$key] = "{$before[$key]} → {$value}";
            }
        }

        $audit->record('admin.updated', "Usuário do painel {$member->name} editado", $member, $changes);

        if ($passwordChanged) {
            $audit->record('admin.password_reset', "Senha de {$member->name} redefinida na Equipe", $member);

            // Trocando a própria senha por aqui, continua logado nesta sessão.
            if ($member->is($request->user('admin'))) {
                EnsureAdminIsActive::rememberPassword($request, $member);
            }
        }

        $message = "Usuário {$member->name} atualizado.";
        if ($passwordChanged && ! $member->is($request->user('admin'))) {
            $message .= ' Se ele estava no painel, vai precisar entrar de novo com a nova senha.';
        }

        return redirect()->route('admin.team.index')->with('success', $message);
    }

    private function areasText(Admin $member): string
    {
        return $member->isOwner() ? 'Acesso total' : (implode(', ', $member->permissionLabels()) ?: 'nenhuma');
    }
}
