@php use App\Models\Order; @endphp
<x-layouts.admin title="Pedidos">
    <x-admin.page-header title="Pedidos" subtitle="Compras registradas pelos jogadores. Cada pedido realizado, cancelado ou pago gera um aviso no Discord." />

    <nav class="admin-status-tabs" aria-label="Filtrar por situação">
        <a href="{{ route('admin.orders.index', array_filter(['busca' => $filters['search']])) }}" @class(['is-active' => ! $filters['status']])>
            Todos <span>{{ $counts->sum() }}</span>
        </a>
        @foreach (Order::STATUSES as $value => $label)
            <a href="{{ route('admin.orders.index', array_filter(['status' => $value, 'busca' => $filters['search']])) }}" @class(['is-active' => $filters['status'] === $value])>
                {{ $label }} <span>{{ $counts[$value] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <form method="GET" class="admin-filters" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div class="field field--search">
            <x-icon name="search" class="field__icon" />
            <label for="busca" class="visually-hidden">Buscar</label>
            <input type="search" id="busca" name="busca" value="{{ $filters['search'] }}" placeholder="Código, nome ou ID do Discord" maxlength="60">
        </div>
        <x-ui.button type="submit" variant="ghost" size="sm" icon="search">Buscar</x-ui.button>
    </form>

    @if ($orders->isEmpty())
        <div class="admin-card admin-empty-state">
            <x-icon name="receipt" />
            <p>Nenhum pedido encontrado.</p>
        </div>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Pedido</th>
                        <th scope="col">Jogador</th>
                        <th scope="col">ID do Discord</th>
                        <th scope="col" class="num">Itens</th>
                        <th scope="col" class="num">Total</th>
                        <th scope="col">Situação</th>
                        <th scope="col">Avisos</th>
                        <th scope="col" class="actions"><span class="visually-hidden">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td>
                                <a href="{{ route('admin.orders.show', $order) }}" class="admin-link"><strong>{{ $order->code }}</strong></a>
                                <small class="admin-muted admin-block">{{ $order->created_at->format('d/m/Y H:i') }}</small>
                            </td>
                            <td>{{ $order->customer_name }}</td>
                            <td class="admin-muted nowrap">{{ $order->discord_id }}</td>
                            <td class="num">{{ $order->items_count }}</td>
                            <td class="num admin-money">
                                {{ $order->formattedTotal() }}
                                @if ($order->coupon_code)<small class="admin-muted admin-block" title="Cupom {{ $order->couponLabel() }}">cupom {{ $order->coupon_code }}</small>@endif
                            </td>
                            <td><span class="admin-badge order-{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
                            <td class="admin-badge-stack">
                                @forelse ($order->notifications->sortBy(fn ($n) => array_search($n->event, array_keys(\App\Models\DiscordWebhook::EVENTS))) as $n)
                                    <span class="admin-badge discord-{{ $n->status }}" title="{{ \App\Models\DiscordWebhook::label($n->event) }}: {{ $n->statusLabel() }}{{ $n->error ? ' — '.$n->error : '' }}">
                                        {{ ucfirst(str_replace('Pedido ', '', \App\Models\DiscordWebhook::label($n->event))) }}: {{ $n->statusLabel() }}
                                    </span>
                                @empty
                                    <span class="admin-muted">—</span>
                                @endforelse
                            </td>
                            <td class="actions">
                                <a href="{{ route('admin.orders.show', $order) }}" class="admin-icon-btn" title="Ver pedido"><x-icon name="eye" /><span class="visually-hidden">Ver pedido {{ $order->code }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $orders->onEachSide(1)->links('components.ui.pagination') }}
    @endif
</x-layouts.admin>
