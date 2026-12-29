@php
    use App\Models\Admin;
    $editing = $member->exists;
    $isMe = $editing && $member->is(auth('admin')->user());
    $lockOwner = $isMe && $member->isOwner(); // o Dono não tira o próprio acesso
    $role = old('role', $member->role);
    // Depois de um erro, vale o que foi marcado no formulário; senão, o que está salvo.
    $checked = $errors->any() ? (array) old('permissions', []) : $member->permissionList();
    $groups = collect(Admin::AREAS)->groupBy('group', preserveKeys: true);
@endphp
<x-layouts.admin :title="$editing ? 'Editar usuário' : 'Novo usuário'">
    <x-admin.page-header :title="$editing ? $member->name : 'Novo usuário do painel'" :back="route('admin.team.index')"
        :subtitle="$editing ? null : 'Ele entra em '.route('admin.login').' com o e-mail e a senha definidos aqui e pode trocar a senha depois, em Minha senha.'" />

    <form method="POST" class="admin-form admin-form--split" action="{{ $editing ? route('admin.team.update', $member) : route('admin.team.store') }}" data-team-form>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="admin-form__main">
            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="user" /> Dados de acesso</h2>
                <div class="admin-grid-2">
                    <x-admin.field name="name" label="Nome" required>
                        <input type="text" id="name" name="name" value="{{ old('name', $member->name) }}" required maxlength="80" autocomplete="off">
                    </x-admin.field>
                    <x-admin.field name="email" label="E-mail (login)" required>
                        <input type="email" id="email" name="email" value="{{ old('email', $member->email) }}" required maxlength="160" autocomplete="off" spellcheck="false">
                    </x-admin.field>
                </div>
                <div class="admin-grid-2">
                    <x-admin.field name="password" :label="$editing ? 'Nova senha' : 'Senha'" :required="! $editing"
                        :hint="($editing ? 'Deixe em branco para manter a senha atual. ' : '').'Mínimo 10 caracteres, com maiúsculas, minúsculas e números.'">
                        <input type="password" id="password" name="password" @required(! $editing) maxlength="200" autocomplete="new-password" aria-describedby="password-hint">
                    </x-admin.field>
                    <x-admin.field name="password_confirmation" label="Confirmar senha" :required="! $editing">
                        <input type="password" id="password_confirmation" name="password_confirmation" @required(! $editing) maxlength="200" autocomplete="new-password">
                    </x-admin.field>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="shield" /> Nível</h2>
                @if ($lockOwner)
                    <input type="hidden" name="role" value="owner">
                    <p class="admin-card__text"><span class="admin-badge is-gold">Dono</span> Você é Dono: acessa tudo, inclusive esta aba. Para deixar de ser Dono, outro Dono precisa mudar o seu nível.</p>
                @else
                    <div class="admin-team-roles" role="radiogroup" aria-label="Nível">
                        <label class="admin-team-role">
                            <input type="radio" name="role" value="admin" @checked($role !== 'owner') data-role-input>
                            <span><strong>Administrador</strong><small>Acessa só as áreas marcadas abaixo.</small></span>
                        </label>
                        <label class="admin-team-role">
                            <input type="radio" name="role" value="owner" @checked($role === 'owner') data-role-input>
                            <span><strong>Dono</strong><small>Acessa tudo, inclusive a Equipe (criar usuários e dar acessos).</small></span>
                        </label>
                    </div>
                    @error('role')<p class="admin-field__error" role="alert">{{ $message }}</p>@enderror
                @endif
            </section>

            <section class="admin-card" data-permissions @if ($role === 'owner') hidden @endif>
                <h2 class="admin-card__title"><x-icon name="key-round" /> Áreas que pode acessar</h2>
                <p class="admin-card__text">O início do painel abre para todos, mostrando só os quadros das áreas marcadas. As opções recuadas só valem junto com a área de cima.</p>
                @error('permissions')<p class="admin-field__error" role="alert">{{ $message }}</p>@enderror
                @error('permissions.*')<p class="admin-field__error" role="alert">{{ $message }}</p>@enderror

                @foreach ($groups as $group => $areas)
                    <fieldset class="admin-perm-group">
                        <legend>{{ $group }}</legend>
                        <div class="admin-perm-list">
                            @foreach ($areas as $key => $area)
                                @php $parent = $area['parent'] ?? null; @endphp
                                <label @class(['admin-toggle', 'admin-perm', 'is-sub' => $parent]) @if ($parent) data-parent="{{ $parent }}" @endif>
                                    <input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $checked, true)) id="perm-{{ str_replace('.', '-', $key) }}" data-perm="{{ $key }}">
                                    <span class="admin-toggle__track" aria-hidden="true"><span></span></span>
                                    <span class="admin-toggle__text"><strong>{{ $area['label'] }}</strong><small>{{ $area['hint'] }}</small></span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </section>
            <p class="admin-card admin-card__text" data-owner-note @if ($role !== 'owner') hidden @endif>
                <x-icon name="circle-check" /> Dono acessa todas as áreas: não é preciso marcar nada.
            </p>
        </div>

        <aside class="admin-form__side">
            <section class="admin-card">
                <h2 class="admin-card__title">Situação</h2>
                @if ($isMe)
                    <input type="hidden" name="is_active" value="1">
                    <p class="admin-card__text">Esta é a sua conta: ela não pode ser desativada por você.</p>
                @else
                    <x-admin.toggle name="is_active" label="Ativo" :checked="$member->is_active" hint="Desativado, não entra no painel. Se estiver logado, sai na hora." />
                    @error('is_active')<p class="admin-field__error" role="alert">{{ $message }}</p>@enderror
                @endif
                @if ($editing)
                    <p class="admin-row-line admin-row-line--kv"><span>Último acesso</span> <span class="admin-muted">{{ $member->last_login_at?->format('d/m/Y H:i') ?? 'Nunca entrou' }}</span></p>
                    <p class="admin-row-line admin-row-line--kv"><span>Criado em</span> <span class="admin-muted">{{ $member->created_at?->format('d/m/Y H:i') }}</span></p>
                @endif
            </section>
            <div class="admin-form__actions">
                <x-ui.button type="submit" icon="check">{{ $editing ? 'Salvar alterações' : 'Criar usuário' }}</x-ui.button>
                <x-ui.button :href="route('admin.team.index')" variant="ghost">Cancelar</x-ui.button>
            </div>
        </aside>
    </form>
</x-layouts.admin>
