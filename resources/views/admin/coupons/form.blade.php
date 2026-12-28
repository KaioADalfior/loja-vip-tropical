@php
    $editing = $coupon->exists;
    $local = fn ($date) => $date?->format('Y-m-d\TH:i');
@endphp
<x-layouts.admin :title="$editing ? 'Editar cupom' : 'Novo cupom'">
    <x-admin.page-header :title="$editing ? 'Cupom '.$coupon->code : 'Novo cupom'" :back="route('admin.coupons.index')" />

    <form method="POST" class="admin-form admin-form--split" action="{{ $editing ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="admin-form__main">
            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="ticket" /> Cupom</h2>
                <div class="admin-grid-2">
                    <x-admin.field name="code" label="Código" required hint="O que o jogador digita. Letras, números, hífen e sublinhado. Ex.: TROPICAL10">
                        <input type="text" id="code" name="code" value="{{ old('code', $coupon->code) }}" required minlength="3" maxlength="30"
                               autocomplete="off" spellcheck="false" class="admin-input-code" aria-describedby="code-hint">
                    </x-admin.field>
                    <x-admin.field name="percent" label="Desconto (%)" required hint="De 1% a 100%, no centavo (10% de 69,90 TPP = 6,99 TPP). 100% deixa o pedido de graça.">
                        <input type="number" id="percent" name="percent" value="{{ old('percent', $coupon->percent) }}" required min="1" max="100" step="1" aria-describedby="percent-hint">
                    </x-admin.field>
                </div>
                <x-admin.field name="description" label="Anotação interna" hint="Só aparece no painel. Ex.: Inauguração, parceria com streamer…">
                    <input type="text" id="description" name="description" value="{{ old('description', $coupon->description) }}" maxlength="160" aria-describedby="description-hint">
                </x-admin.field>
            </section>

            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="shield-check" /> Regras de uso</h2>
                <p class="admin-card__text">Deixe vazio para não limitar. Pedidos estornados devolvem o uso do cupom.</p>
                <div class="admin-grid-3">
                    <x-admin.field name="max_uses" label="Limite de usos (total)" hint="Ex.: 100 primeiros pedidos.">
                        <input type="number" id="max_uses" name="max_uses" value="{{ old('max_uses', $coupon->max_uses) }}" min="1" max="1000000" placeholder="Sem limite" aria-describedby="max_uses-hint">
                    </x-admin.field>
                    <x-admin.field name="max_uses_per_customer" label="Usos por jogador" hint="1 = cada jogador usa uma vez.">
                        <input type="number" id="max_uses_per_customer" name="max_uses_per_customer" value="{{ old('max_uses_per_customer', $coupon->max_uses_per_customer) }}" min="1" max="1000" placeholder="Sem limite" aria-describedby="max_uses_per_customer-hint">
                    </x-admin.field>
                    <x-admin.field name="min_order_cents" for="min_order" label="Compra mínima (TPP)" hint="Valor do carrinho antes do desconto.">
                        <input type="text" id="min_order" name="min_order" value="{{ old('min_order', $coupon->min_order_cents ? \App\Support\Points::toInput($coupon->min_order_cents) : '') }}" inputmode="decimal" maxlength="10" placeholder="Ex.: 50" aria-describedby="min_order_cents-hint">
                    </x-admin.field>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="calendar" /> Validade</h2>
                <p class="admin-card__text">Horário de Brasília. Sem datas, o cupom vale enquanto estiver ativo.</p>
                <div class="admin-grid-2">
                    <x-admin.field name="starts_at" label="Começa em">
                        <input type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', $local($coupon->starts_at)) }}">
                    </x-admin.field>
                    <x-admin.field name="expires_at" label="Termina em">
                        <input type="datetime-local" id="expires_at" name="expires_at" value="{{ old('expires_at', $local($coupon->expires_at)) }}">
                    </x-admin.field>
                </div>
            </section>
        </div>

        <aside class="admin-form__side">
            <section class="admin-card">
                <h2 class="admin-card__title">Publicação</h2>
                <x-admin.toggle name="is_active" label="Ativo" :checked="$coupon->is_active" hint="Desativado, o cupom não pode ser usado." />
                @if ($editing)
                    <p class="admin-row-line admin-row-line--kv"><span>Situação</span> <span class="admin-badge {{ ['active' => 'tone-success', 'scheduled' => 'tone-info', 'exhausted' => 'tone-warning', 'expired' => 'tone-danger'][$coupon->state()] ?? '' }}">{{ $coupon->stateLabel() }}</span></p>
                    <p class="admin-row-line admin-row-line--kv"><span>Usos</span> <strong>{{ $coupon->usesCount() }}{{ $coupon->max_uses !== null ? ' / '.$coupon->max_uses : '' }}</strong></p>
                    <p class="admin-row-line admin-row-line--kv"><span>Criado em</span> <span class="admin-muted">{{ $coupon->created_at->format('d/m/Y H:i') }}{{ $coupon->creator ? ' por '.$coupon->creator->name : '' }}</span></p>
                @endif
            </section>
            <div class="admin-form__actions">
                <x-ui.button type="submit" icon="check">{{ $editing ? 'Salvar alterações' : 'Criar cupom' }}</x-ui.button>
                <x-ui.button :href="route('admin.coupons.index')" variant="ghost">Cancelar</x-ui.button>
            </div>

            @if ($editing)
                <section class="admin-card">
                    <h2 class="admin-card__title"><x-icon name="receipt" /> Últimos pedidos</h2>
                    @forelse ($orders as $order)
                        <p class="admin-row-line">
                            <a href="{{ route('admin.orders.show', $order) }}" class="admin-link"><strong>{{ $order->code }}</strong></a>
                            <span class="admin-muted">{{ $order->created_at->format('d/m H:i') }}</span>
                            <span class="admin-money">− {{ $order->formattedDiscount() }}</span>
                            <span class="admin-badge order-{{ $order->status }}">{{ $order->statusLabel() }}</span>
                        </p>
                    @empty
                        <p class="admin-card__text">Nenhum pedido usou este cupom ainda.</p>
                    @endforelse
                </section>
            @endif
        </aside>
    </form>
</x-layouts.admin>
