@php use App\Models\Topup; @endphp
<x-layouts.admin title="Recargas">
    <x-admin.page-header title="Recargas de créditos" subtitle="Pagamentos dos jogadores pela InfinitePay (Pix ou cartão). Os créditos só entram depois da confirmação na API da InfinitePay." />

    <section class="admin-stats admin-stats--2" aria-label="Resumo">
        <div class="admin-stat"><span class="admin-stat__value admin-money">{{ \App\Support\Money::brl($paidTotal) }}</span><span class="admin-stat__label">Recebido em recargas pagas</span></div>
        <div class="admin-stat"><span class="admin-stat__value">{{ $counts[Topup::STATUS_PAID] ?? 0 }}</span><span class="admin-stat__label">Recargas pagas</span></div>
    </section>

    <nav class="admin-status-tabs" aria-label="Filtrar por situação">
        <a href="{{ route('admin.topups.index', array_filter(['busca' => $filters['search']])) }}" @class(['is-active' => ! $filters['status']])>
            Todas <span>{{ $counts->sum() }}</span>
        </a>
        @foreach (Topup::STATUSES as $value => $label)
            <a href="{{ route('admin.topups.index', array_filter(['status' => $value, 'busca' => $filters['search']])) }}" @class(['is-active' => $filters['status'] === $value])>
                {{ $label }} <span>{{ $counts[$value] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <form method="GET" class="admin-filters" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div class="field field--search">
            <x-icon name="search" class="field__icon" />
            <label for="busca" class="visually-hidden">Buscar</label>
            <input type="search" id="busca" name="busca" value="{{ $filters['search'] }}" placeholder="Código ou ID/nome do Discord" maxlength="60">
        </div>
        <x-ui.button type="submit" variant="ghost" size="sm" icon="search">Buscar</x-ui.button>
    </form>

    @if ($topups->isEmpty())
        <div class="admin-card admin-empty-state">
            <x-icon name="wallet" />
            <p>Nenhuma recarga encontrada.</p>
        </div>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Recarga</th>
                        <th scope="col">Jogador</th>
                        <th scope="col" class="num">Valor</th>
                        <th scope="col" class="num">Bônus</th>
                        <th scope="col">Forma</th>
                        <th scope="col">Situação</th>
                        <th scope="col" class="actions"><span class="visually-hidden">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($topups as $topup)
                        <tr>
                            <td>
                                <a href="{{ route('admin.topups.show', $topup) }}" class="admin-link"><strong>{{ $topup->code }}</strong></a>
                                <small class="admin-muted admin-block">{{ $topup->created_at->format('d/m/Y H:i') }}</small>
                            </td>
                            <td>
                                @if ($topup->customer)
                                    <a href="{{ route('admin.customers.show', $topup->customer) }}" class="admin-link">{{ $topup->customer->displayName() }}</a>
                                    <small class="admin-muted admin-block">{{ $topup->customer->discord_id }}</small>
                                @endif
                            </td>
                            <td class="num admin-money">{{ $topup->formattedAmount() }}</td>
                            <td class="num">{{ $topup->bonus_cents ? '+ '.$topup->formattedBonus() : '—' }}</td>
                            <td>{{ $topup->paymentMethodLabel() ?? '—' }}</td>
                            <td><span class="admin-badge topup-{{ $topup->status }}">{{ $topup->statusLabel() }}</span></td>
                            <td class="actions">
                                <a href="{{ route('admin.topups.show', $topup) }}" class="admin-icon-btn" title="Ver recarga"><x-icon name="eye" /><span class="visually-hidden">Ver recarga {{ $topup->code }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $topups->onEachSide(1)->links('components.ui.pagination') }}
    @endif
</x-layouts.admin>
