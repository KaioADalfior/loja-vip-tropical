@php
    $packages = old('packages', array_map(fn ($c) => \App\Support\Money::toInput($c), $credits->packages()));
    $packages = array_pad($packages, \App\Http\Controllers\Admin\CreditSettingsController::MAX_PACKAGES, '');
    $tiers = old('bonus', array_map(fn ($t) => ['min' => \App\Support\Money::toInput($t['min']), 'percent' => $t['percent']], $credits->bonusTiers()));
    $tiers = array_pad($tiers, \App\Http\Controllers\Admin\CreditSettingsController::MAX_TIERS, ['min' => '', 'percent' => '']);
@endphp
<x-layouts.admin title="Créditos e bônus">
    <x-admin.page-header title="Créditos e bônus" subtitle="Valores que os jogadores podem carregar e o bônus de cada faixa. Acesso exclusivo do Dono." />

    <form method="POST" class="admin-form admin-form--split" action="{{ route('admin.credits.update') }}">
        @csrf @method('PUT')

        <div class="admin-form__main">
            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="wallet" /> Pacotes de recarga</h2>
                <p class="admin-card__text">Botões prontos na página de recarga. Campos vazios são ignorados. O jogador também pode digitar outro valor dentro do mínimo e do máximo.</p>
                <div class="admin-grid-3">
                    @foreach ($packages as $i => $value)
                        <x-admin.field :name="'packages['.$i.']'" :for="'package-'.$i" :label="'Pacote '.($i + 1).' (R$)'">
                            <input type="text" id="package-{{ $i }}" name="packages[{{ $i }}]" value="{{ $value }}" inputmode="decimal" maxlength="12" placeholder="Ex.: 25,00">
                        </x-admin.field>
                    @endforeach
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="gift" /> Bônus por faixa</h2>
                <p class="admin-card__text">Ex.: a partir de R$ 50,00, +10% → carregou R$ 50,00, recebe R$ 55,00. Vale a maior faixa alcançada. Deixe tudo vazio para não dar bônus. O bônus fica gravado na recarga no momento em que ela é criada.</p>
                @foreach ($tiers as $i => $tier)
                    <div class="admin-grid-2">
                        <x-admin.field :name="'bonus['.$i.'][min]'" :for="'bonus-min-'.$i" :label="'A partir de (R$)'">
                            <input type="text" id="bonus-min-{{ $i }}" name="bonus[{{ $i }}][min]" value="{{ $tier['min'] }}" inputmode="decimal" maxlength="12" placeholder="Ex.: 50,00">
                        </x-admin.field>
                        <x-admin.field :name="'bonus['.$i.'][percent]'" :for="'bonus-percent-'.$i" :label="'Bônus (%)'">
                            <input type="number" id="bonus-percent-{{ $i }}" name="bonus[{{ $i }}][percent]" value="{{ $tier['percent'] }}" min="1" max="100" placeholder="Ex.: 10">
                        </x-admin.field>
                    </div>
                @endforeach
            </section>
        </div>

        <aside class="admin-form__side">
            <section class="admin-card">
                <h2 class="admin-card__title">Limites por recarga</h2>
                <x-admin.field name="min" label="Valor mínimo (R$)" required hint="Mínimo da InfinitePay: R$ 1,00.">
                    <input type="text" id="min" name="min" value="{{ old('min', \App\Support\Money::toInput($credits->min())) }}" inputmode="decimal" maxlength="12" required>
                </x-admin.field>
                <x-admin.field name="max" label="Valor máximo (R$)" required hint="Até R$ 5.000,00 por recarga.">
                    <input type="text" id="max" name="max" value="{{ old('max', \App\Support\Money::toInput($credits->max())) }}" inputmode="decimal" maxlength="12" required>
                </x-admin.field>
            </section>
            <x-ui.button type="submit" icon="check" block>Salvar regras</x-ui.button>
        </aside>
    </form>
</x-layouts.admin>
