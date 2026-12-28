<x-layouts.admin title="Jogadores">
    <x-admin.page-header title="Jogadores" subtitle="Contas criadas com o login do Discord. Tropical Points, extrato, pedidos e doações de cada jogador." />

    <section class="admin-stats admin-stats--2" aria-label="Resumo">
        <div class="admin-stat"><span class="admin-stat__value">{{ $totals['count'] }}</span><span class="admin-stat__label">Jogadores cadastrados</span></div>
        <div class="admin-stat"><span class="admin-stat__value admin-money">{{ \App\Support\Points::format($totals['balance']) }}</span><span class="admin-stat__label">TPP em saldo (todos os jogadores)</span></div>
    </section>

    <nav class="admin-status-tabs" aria-label="Filtrar">
        <a href="{{ route('admin.customers.index', array_filter(['busca' => $filters['search']])) }}" @class(['is-active' => ! $filters['blocked']])>Todos</a>
        <a href="{{ route('admin.customers.index', array_filter(['situacao' => 'bloqueados', 'busca' => $filters['search']])) }}" @class(['is-active' => $filters['blocked']])>Bloqueados</a>
    </nav>

    <form method="GET" class="admin-filters" role="search">
        @if ($filters['blocked'])<input type="hidden" name="situacao" value="bloqueados">@endif
        <div class="field field--search">
            <x-icon name="search" class="field__icon" />
            <label for="busca" class="visually-hidden">Buscar</label>
            <input type="search" id="busca" name="busca" value="{{ $filters['search'] }}" placeholder="ID ou nome do Discord, nome completo" maxlength="60">
        </div>
        <x-ui.button type="submit" variant="ghost" size="sm" icon="search">Buscar</x-ui.button>
    </form>

    @if ($customers->isEmpty())
        <div class="admin-card admin-empty-state">
            <x-icon name="users" />
            <p>Nenhum jogador encontrado.</p>
        </div>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Jogador</th>
                        <th scope="col">ID do Discord</th>
                        <th scope="col" class="num">Saldo</th>
                        <th scope="col" class="num">Pedidos</th>
                        <th scope="col" class="num">Doações pagas</th>
                        <th scope="col">Último acesso</th>
                        <th scope="col" class="actions"><span class="visually-hidden">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($customers as $customer)
                        <tr>
                            <td>
                                <a href="{{ route('admin.customers.show', $customer) }}" class="admin-link"><strong>{{ $customer->displayName() }}</strong></a>
                                <small class="admin-muted admin-block">{{ '@'.$customer->discord_username }}@if ($customer->name) · {{ $customer->name }}@endif</small>
                                @if ($customer->is_blocked)<span class="admin-badge discord-failed">Bloqueado</span>@endif
                            </td>
                            <td class="admin-muted nowrap">{{ $customer->discord_id }}</td>
                            <td class="num admin-money">{{ $customer->formattedBalance() }}</td>
                            <td class="num">{{ $customer->orders_count }}</td>
                            <td class="num">{{ $customer->topups_count }}</td>
                            <td class="admin-muted nowrap">{{ $customer->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="actions">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="admin-icon-btn" title="Ver jogador"><x-icon name="eye" /><span class="visually-hidden">Ver {{ $customer->displayName() }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $customers->onEachSide(1)->links('components.ui.pagination') }}
    @endif
</x-layouts.admin>
