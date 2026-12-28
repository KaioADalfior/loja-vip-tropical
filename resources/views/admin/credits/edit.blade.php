@php
    $packages = old('packages', array_map(fn ($c) => \App\Support\Points::toInput($c), $credits->packages()));
    $packages = array_pad($packages, \App\Http\Controllers\Admin\CreditSettingsController::MAX_PACKAGES, '');
    $tiers = old('bonus', array_map(fn ($t) => ['min' => \App\Support\Points::toInput($t['min']), 'percent' => $t['percent']], $credits->bonusTiers()));
    $tiers = array_pad($tiers, \App\Http\Controllers\Admin\CreditSettingsController::MAX_TIERS, ['min' => '', 'percent' => '']);
@endphp
<x-layouts.admin title="Doações e bônus">
    <x-admin.page-header title="Doações e bônus" subtitle="Valores que os jogadores podem doar (em reais inteiros) e o bônus em Tropical Points de cada faixa. R$ 1 doado = 1 TPP. Acesso exclusivo do Dono." />

    <form method="POST" class="admin-form admin-form--split" action="{{ route('admin.credits.update') }}">
        @csrf @method('PUT')

        <div class="admin-form__main">
            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="heart" /> Valores de doação</h2>
                <p class="admin-card__text">Botões prontos na página Doar. Campos vazios são ignorados. O jogador também pode digitar outro valor inteiro dentro do mínimo e do máximo.</p>
                <div class="admin-grid-3">
                    @foreach ($packages as $i => $value)
                        <x-admin.field :name="'packages['.$i.']'" :for="'package-'.$i" :label="'Valor '.($i + 1).' (R$)'">
                            <input type="text" id="package-{{ $i }}" name="packages[{{ $i }}]" value="{{ $value }}" inputmode="numeric" maxlength="8" placeholder="Ex.: 25">
                        </x-admin.field>
                    @endforeach
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="gift" /> Bônus por faixa</h2>
                <p class="admin-card__text">Ex.: a partir de R$ 50, +10% → doou R$ 50, recebe 55 TPP. Pode passar de 100%: +100% dobra (doou R$ 50, recebe 100 TPP). Vale a maior faixa alcançada, e o bônus é arredondado para baixo em pontos inteiros. Deixe tudo vazio para não dar bônus. O bônus fica gravado na doação no momento em que ela é criada.</p>
                @foreach ($tiers as $i => $tier)
                    <div class="admin-grid-2">
                        <x-admin.field :name="'bonus['.$i.'][min]'" :for="'bonus-min-'.$i" :label="'A partir de (R$)'">
                            <input type="text" id="bonus-min-{{ $i }}" name="bonus[{{ $i }}][min]" value="{{ $tier['min'] }}" inputmode="numeric" maxlength="8" placeholder="Ex.: 50">
                        </x-admin.field>
                        <x-admin.field :name="'bonus['.$i.'][percent]'" :for="'bonus-percent-'.$i" :label="'Bônus (%)'">
                            <input type="number" id="bonus-percent-{{ $i }}" name="bonus[{{ $i }}][percent]" value="{{ $tier['percent'] }}" min="1" max="{{ \App\Services\Wallet\CreditSettings::BONUS_MAX_PERCENT }}" placeholder="Ex.: 10">
                        </x-admin.field>
                    </div>
                @endforeach
            </section>
        </div>

        <aside class="admin-form__side">
            <section class="admin-card">
                <h2 class="admin-card__title">Limites por doação</h2>
                <x-admin.field name="min" label="Valor mínimo (R$)" required hint="Mínimo da InfinitePay: R$ 1.">
                    <input type="text" id="min" name="min" value="{{ old('min', \App\Support\Points::toInput($credits->min())) }}" inputmode="numeric" maxlength="8" required>
                </x-admin.field>
                <x-admin.field name="max" label="Valor máximo (R$)" required hint="Até R$ 5.000 por doação.">
                    <input type="text" id="max" name="max" value="{{ old('max', \App\Support\Points::toInput($credits->max())) }}" inputmode="numeric" maxlength="8" required>
                </x-admin.field>
            </section>
            <x-ui.button type="submit" icon="check" block>Salvar regras</x-ui.button>
        </aside>
    </form>
</x-layouts.admin>
