@php
    use App\Models\Coupon;
    $tones = [
        Coupon::STATE_ACTIVE => 'tone-success',
        Coupon::STATE_SCHEDULED => 'tone-info',
        Coupon::STATE_EXHAUSTED => 'tone-warning',
        Coupon::STATE_EXPIRED => 'tone-danger',
        Coupon::STATE_INACTIVE => '',
    ];
@endphp
<x-layouts.admin title="Cupons">
    <x-admin.page-header title="Cupons de desconto" subtitle="Desconto em porcentagem nos pedidos pagos com Tropical Points. O jogador digita o código na finalização do pedido. Um cupom por pedido.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.coupons.create')" size="sm" icon="plus">Novo cupom</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    <section class="admin-stats admin-stats--3" aria-label="Resumo">
        <div class="admin-stat"><span class="admin-stat__value">{{ $stats['active'] }}</span><span class="admin-stat__label">Cupons valendo agora</span></div>
        <div class="admin-stat"><span class="admin-stat__value">{{ $stats['orders'] }}</span><span class="admin-stat__label">Pedidos pagos com cupom</span></div>
        <div class="admin-stat"><span class="admin-stat__value admin-money">{{ \App\Support\Points::format($stats['discount']) }}</span><span class="admin-stat__label">Descontos concedidos</span></div>
    </section>

    @if ($coupons->isEmpty())
        <div class="admin-card admin-empty-state">
            <x-icon name="ticket" />
            <p>Nenhum cupom cadastrado.</p>
            <x-ui.button :href="route('admin.coupons.create')" size="sm" icon="plus">Criar o primeiro cupom</x-ui.button>
        </div>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Cupom</th>
                        <th scope="col" class="num">Desconto</th>
                        <th scope="col" class="num">Usos</th>
                        <th scope="col">Regras</th>
                        <th scope="col">Validade</th>
                        <th scope="col">Situação</th>
                        <th scope="col" class="actions"><span class="visually-hidden">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($coupons as $coupon)
                        @php $state = $coupon->state(); @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.coupons.edit', $coupon) }}" class="admin-link admin-coupon-code">{{ $coupon->code }}</a>
                                @if ($coupon->description)<small class="admin-muted admin-block">{{ $coupon->description }}</small>@endif
                            </td>
                            <td class="num"><strong>{{ $coupon->percent }}%</strong></td>
                            <td class="num nowrap">{{ $coupon->usesCount() }}@if ($coupon->max_uses !== null)<span class="admin-muted"> / {{ $coupon->max_uses }}</span>@endif</td>
                            <td class="admin-muted">
                                {{ $coupon->max_uses_per_customer ? $coupon->max_uses_per_customer.'× por jogador' : 'Sem limite por jogador' }}
                                @if ($coupon->min_order_cents)<span class="admin-block">a partir de {{ $coupon->formattedMinOrder() }}</span>@endif
                            </td>
                            <td class="admin-muted nowrap">
                                @if ($coupon->starts_at || $coupon->expires_at)
                                    @if ($coupon->starts_at)<span class="admin-block">de {{ $coupon->starts_at->format('d/m/Y H:i') }}</span>@endif
                                    @if ($coupon->expires_at)<span class="admin-block">até {{ $coupon->expires_at->format('d/m/Y H:i') }}</span>@endif
                                @else
                                    Sem prazo
                                @endif
                            </td>
                            <td><span class="admin-badge {{ $tones[$state] }}">{{ $coupon->stateLabel() }}</span></td>
                            <td class="actions">
                                <a href="{{ route('admin.coupons.edit', $coupon) }}" class="admin-icon-btn" title="Editar"><x-icon name="pencil" /><span class="visually-hidden">Editar cupom {{ $coupon->code }}</span></a>
                                @if ($coupon->usesCount() === 0 && ! $coupon->orders()->exists())
                                    <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" data-confirm="Excluir o cupom {{ $coupon->code }}?" class="admin-inline-form">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="admin-icon-btn is-danger" title="Excluir"><x-icon name="trash-2" /><span class="visually-hidden">Excluir cupom {{ $coupon->code }}</span></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.admin>
