<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use App\Services\Wallet\CreditSettings;
use App\Support\Money;
use App\Support\Points;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Regras das doações: valores prontos, mínimo/máximo (reais inteiros) e faixas de bônus em TPP (somente Dono). */
class CreditSettingsController extends Controller
{
    public const MAX_PACKAGES = 6;
    public const MAX_TIERS = 5;

    public function edit(CreditSettings $credits): View
    {
        Gate::authorize('manage-settings');

        return view('admin.credits.edit', ['credits' => $credits]);
    }

    public function update(Request $request, CreditSettings $credits, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $data = $request->validate([
            'min' => ['required', 'string', 'max:12'],
            'max' => ['required', 'string', 'max:12'],
            'packages' => ['array', 'max:'.self::MAX_PACKAGES],
            'packages.*' => ['nullable', 'string', 'max:12'],
            'bonus' => ['array', 'max:'.self::MAX_TIERS],
            'bonus.*.min' => ['nullable', 'string', 'max:12'],
            'bonus.*.percent' => ['nullable', 'integer', 'between:1,'.CreditSettings::BONUS_MAX_PERCENT],
        ], [], ['min' => 'valor mínimo', 'max' => 'valor máximo', 'bonus.*.percent' => 'porcentagem do bônus']);

        $min = Points::parse($data['min']);
        $max = Points::parse($data['max']);
        $errors = [];

        if ($min === null || $min < CreditSettings::LIMIT_MIN) {
            $errors['min'] = 'Use reais inteiros. O valor mínimo precisa ser de pelo menos '.Money::brlShort(CreditSettings::LIMIT_MIN).' (mínimo da InfinitePay).';
        }
        if ($max === null || $max > CreditSettings::LIMIT_MAX || ($min !== null && $max < $min)) {
            $errors['max'] = 'Use reais inteiros. O valor máximo precisa ficar entre o mínimo e '.Money::brlShort(CreditSettings::LIMIT_MAX).'.';
        }

        $packages = [];
        foreach ($data['packages'] ?? [] as $i => $value) {
            if (blank($value)) {
                continue;
            }
            $cents = Points::parse($value);
            if ($cents === null || ($min !== null && $cents < $min) || ($max !== null && $cents > $max)) {
                $errors["packages.{$i}"] = 'Cada valor precisa ser em reais inteiros, entre o mínimo e o máximo.';
            } else {
                $packages[] = $cents;
            }
        }

        $tiers = [];
        foreach ($data['bonus'] ?? [] as $i => $tier) {
            if (blank($tier['min'] ?? null) && blank($tier['percent'] ?? null)) {
                continue;
            }
            $cents = Points::parse($tier['min'] ?? '');
            if ($cents === null || $cents < CreditSettings::LIMIT_MIN || blank($tier['percent'] ?? null)) {
                $errors["bonus.{$i}.min"] = 'Preencha o valor (em reais inteiros) a partir do qual vale o bônus e a porcentagem.';
            } else {
                $tiers[] = ['min' => $cents, 'percent' => (int) $tier['percent']];
            }
        }

        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        $packages = array_values(array_unique($packages));
        sort($packages);
        $credits->save($packages, $min, $max, $tiers);

        $audit->record('credits.settings_changed', 'Regras de doação e bônus alteradas', properties: [
            'mínimo' => Money::brlShort($min), 'máximo' => Money::brlShort($max),
            'pacotes' => implode(', ', array_map(fn ($c) => Money::brlShort($c), $packages)) ?: 'padrão',
            'bônus' => implode(', ', array_map(fn ($t) => 'a partir de '.Money::brlShort($t['min']).': +'.$t['percent'].'%', $tiers)) ?: 'sem bônus',
        ]);

        return redirect()->route('admin.credits.edit')->with('success', 'Regras de doação salvas.');
    }
}
