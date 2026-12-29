<x-layouts.admin title="Equipe">
    <x-admin.page-header title="Equipe" subtitle="Quem acessa o painel e o que cada um pode ver. Só o Dono vê esta aba. Para tirar o acesso de alguém, edite e desative: o histórico dele continua nos Logs.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.team.create')" size="sm" icon="plus">Novo usuário</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Usuário</th>
                    <th scope="col">Nível</th>
                    <th scope="col">Acesso</th>
                    <th scope="col">Situação</th>
                    <th scope="col">Último acesso</th>
                    <th scope="col" class="actions"><span class="visually-hidden">Ações</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($members as $member)
                    @php $isMe = $member->is(auth('admin')->user()); @endphp
                    <tr @class(['is-muted' => ! $member->is_active])>
                        <td>
                            <a href="{{ route('admin.team.edit', $member) }}" class="admin-link"><strong>{{ $member->name }}</strong></a>
                            @if ($isMe)<span class="admin-muted">(você)</span>@endif
                            <small class="admin-muted admin-block">{{ $member->email }}</small>
                        </td>
                        <td><span @class(['admin-badge', 'is-gold' => $member->isOwner()])>{{ \App\Models\Admin::ROLES[$member->role] ?? $member->role }}</span></td>
                        <td>
                            <strong>{{ $member->accessSummary() }}</strong>
                            @unless ($member->isOwner())
                                <small class="admin-muted admin-block admin-team-areas">{{ implode(' · ', $member->permissionLabels()) }}</small>
                            @endunless
                        </td>
                        <td><span class="admin-badge {{ $member->is_active ? 'tone-success' : 'tone-danger' }}">{{ $member->is_active ? 'Ativo' : 'Desativado' }}</span></td>
                        <td class="admin-muted nowrap">{{ $member->last_login_at?->format('d/m/Y H:i') ?? 'Nunca entrou' }}</td>
                        <td class="actions">
                            <a href="{{ route('admin.team.edit', $member) }}" class="admin-icon-btn" title="Editar"><x-icon name="pencil" /><span class="visually-hidden">Editar {{ $member->name }}</span></a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.admin>
