<x-layouts.admin title="Planos VIP">
    <x-admin.page-header title="Planos VIP" subtitle="Planos exibidos na página /vip. Apenas um pode ser o recomendado.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.plans.create')" size="sm" icon="plus">Novo plano</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="admin-plan-grid">
        @forelse ($plans as $plan)
            <article class="admin-card admin-plan tier-{{ $plan->tier }}">
                <header class="admin-plan__head">
                    <span class="admin-plan__icon"><x-icon :name="$plan->icon" /></span>
                    <div>
                        <h2>{{ $plan->name }}</h2>
                        <small>{{ \App\Models\VipPlan::TIERS[$plan->tier] ?? $plan->tier }} · {{ $plan->duration_days }} dias</small>
                    </div>
                </header>
                <p class="admin-plan__price admin-money">{{ \App\Support\Points::format($plan->price_cents) }}</p>
                <div class="admin-plan__badges">
                    <span @class(['admin-badge', 'is-on' => $plan->is_active])>{{ $plan->is_active ? 'Ativo' : 'Inativo' }}</span>
                    @if ($plan->is_recommended)<span class="admin-badge is-gold"><x-icon name="star" /> Recomendado</span>@endif
                </div>
                <p class="admin-plan__count">{{ count($plan->benefits ?? []) }} benefício(s)</p>
                <footer class="admin-plan__actions">
                    <x-ui.button :href="route('admin.plans.edit', $plan)" variant="ghost" size="sm" icon="pencil">Editar</x-ui.button>
                    <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" data-confirm="Excluir o plano “{{ $plan->name }}”?">
                        @csrf @method('DELETE')
                        <button type="submit" class="admin-icon-btn is-danger" title="Excluir"><x-icon name="trash-2" /><span class="visually-hidden">Excluir {{ $plan->name }}</span></button>
                    </form>
                </footer>
            </article>
        @empty
            <div class="admin-card admin-empty-state"><x-icon name="crown" /><p>Nenhum plano cadastrado.</p></div>
        @endforelse
    </div>
</x-layouts.admin>
