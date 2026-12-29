<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Cadastro e edição de usuários do painel (aba Equipe, somente Dono).
 */
class TeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('manage-team');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        /** @var Admin|null $member */
        $member = $this->route('member');
        $creating = $member === null;

        return [
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'email:rfc', 'max:160', Rule::unique('admins', 'email')->ignore($member?->id)],
            'role' => ['required', Rule::in(array_keys(Admin::ROLES))],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(Admin::AREAS))],
            'password' => [$creating ? 'required' : 'nullable', 'string', 'max:200', 'confirmed', Admin::passwordRule()],
            'is_active' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Admin|null $member */
            $member = $this->route('member');
            $me = $this->user('admin');
            $role = $this->input('role');

            if ($role === 'admin' && Admin::normalizePermissions((array) $this->input('permissions', [])) === []) {
                $validator->errors()->add('permissions', 'Marque pelo menos uma área que este usuário pode acessar.');
            }

            if ($member === null) {
                return;
            }

            // Ninguém tranca a si mesmo do lado de fora.
            if ($member->is($me) && $member->isOwner() && $role !== 'owner') {
                $validator->errors()->add('role', 'Você não pode tirar o seu próprio acesso de Dono.');
            }
            if ($member->is($me) && ! $this->boolean('is_active')) {
                $validator->errors()->add('is_active', 'Você não pode desativar a sua própria conta.');
            }

            // Sempre sobra pelo menos um Dono ativo.
            $losesOwner = $member->isOwner() && $member->is_active && ($role !== 'owner' || ! $this->boolean('is_active'));
            if ($losesOwner && ! Admin::where('role', 'owner')->where('is_active', true)->whereKeyNot($member->id)->exists()) {
                $validator->errors()->add('role', 'A loja precisa de pelo menos um Dono ativo.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Já existe um usuário do painel com este e-mail.',
            'password.required' => 'Defina uma senha para o primeiro acesso.',
            'password.confirmed' => 'A confirmação não é igual à senha.',
            'permissions.*.in' => 'Área inválida.',
            'role.in' => 'Escolha Dono ou Administrador.',
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nome', 'email' => 'e-mail', 'password' => 'senha', 'role' => 'nível'];
    }
}
