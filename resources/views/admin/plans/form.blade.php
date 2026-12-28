@php
    $editing = $plan->exists;
    $benefits = old('benefits', implode("\n", $plan->benefits ?? []));
    if (is_array($benefits)) { $benefits = implode("\n", $benefits); }
@endphp
<x-layouts.admin :title="$editing ? 'Editar plano' : 'Novo plano'">
    <x-admin.page-header :title="$editing ? 'Editar plano' : 'Novo plano'" :subtitle="$editing ? $plan->name : null" :back="route('admin.plans.index')" />

    <form method="POST" class="admin-form admin-form--split" action="{{ $editing ? route('admin.plans.update', $plan) : route('admin.plans.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="admin-form__main">
            <section class="admin-card">
                <h2 class="admin-card__title">Informações</h2>
                <div class="admin-row">
                    <x-admin.field name="name" label="Nome" required>
                        <input type="text" id="name" name="name" value="{{ old('name', $plan->name) }}" required maxlength="80" data-slug-source>
                    </x-admin.field>
                    <x-admin.field name="slug" label="Identificador">
                        <input type="text" id="slug" name="slug" value="{{ old('slug', $plan->slug) }}" maxlength="60" pattern="[a-z0-9\-]+" data-slug-target>
                    </x-admin.field>
                </div>
                <x-admin.field name="tagline" label="Frase de apresentação">
                    <input type="text" id="tagline" name="tagline" value="{{ old('tagline', $plan->tagline) }}" maxlength="255">
                </x-admin.field>
                <x-admin.field name="benefits" label="Benefícios" required hint="Um por linha. Aparecem no card do plano.">
                    <textarea id="benefits" name="benefits" rows="7" required>{{ $benefits }}</textarea>
                </x-admin.field>
                <x-admin.field name="icon" label="Ícone" required for="icon-picker">
                    <x-admin.icon-picker name="icon" :value="$plan->icon" :options="['medal', 'crown', 'gem', 'star', 'shield-check', 'sparkles', 'zap', 'badge-check', 'key-round']" />
                </x-admin.field>
            </section>
        </div>

        <aside class="admin-form__side">
            <section class="admin-card">
                <h2 class="admin-card__title">Publicação</h2>
                <x-admin.toggle name="is_active" label="Ativo na loja" :checked="$plan->is_active" />
                <x-admin.toggle name="is_recommended" label="Plano recomendado" :checked="$plan->is_recommended" hint="Recebe o destaque dourado. Desmarca os demais." />

                <x-admin.field name="tier" label="Nível visual" required>
                    <div class="field field--select">
                        <x-icon name="crown" class="field__icon" />
                        <select id="tier" name="tier" required>
                            @foreach (\App\Models\VipPlan::TIERS as $value => $label)
                                <option value="{{ $value }}" @selected(old('tier', $plan->tier) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-admin.field>

                <div class="admin-row">
                    <x-admin.field name="price" label="Preço (Tropical Points)" required hint="Pode ter centavos. Ex.: 40 ou 39,90">
                        <div class="admin-input-prefix"><span>TPP</span><input type="text" id="price" name="price" inputmode="decimal" value="{{ old('price', $editing ? \App\Support\Points::toInput($plan->price_cents) : '') }}" required maxlength="10" placeholder="0"></div>
                    </x-admin.field>
                    <x-admin.field name="duration_days" label="Duração (dias)" required>
                        <input type="number" id="duration_days" name="duration_days" value="{{ old('duration_days', $plan->duration_days) }}" required min="1" max="365">
                    </x-admin.field>
                </div>
                @error('price_cents')<p class="admin-field__error">{{ $message }}</p>@enderror

                <x-admin.field name="sort_order" label="Ordem de exibição">
                    <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $plan->sort_order) }}" min="0" max="65535">
                </x-admin.field>
            </section>
            <div class="admin-form__actions">
                <x-ui.button type="submit" icon="check">{{ $editing ? 'Salvar alterações' : 'Criar plano' }}</x-ui.button>
                <x-ui.button :href="route('admin.plans.index')" variant="ghost">Cancelar</x-ui.button>
            </div>
        </aside>
    </form>
</x-layouts.admin>
