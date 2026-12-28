@php use App\Support\Money; use App\Support\Points; @endphp
<form wire:submit="create" class="topup-form mt-5">
    <fieldset>
        <legend class="sr-only">Valores de doação</legend>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ($packages as $package)
                <button type="button" wire:click="pick({{ $package['cents'] }})" wire:key="pkg-{{ $package['cents'] }}"
                        @class([
                            'relative flex flex-col items-center gap-1 rounded-2xl border-2 px-3 py-4 text-center transition',
                            'border-ocean-600 bg-ocean-50 text-ocean-800' => $cents === $package['cents'],
                            'border-sand-200 bg-white text-ink-900 hover:border-ocean-300' => $cents !== $package['cents'],
                        ])
                        aria-pressed="{{ $cents === $package['cents'] ? 'true' : 'false' }}" data-package="{{ $package['cents'] }}">
                    <span class="text-xl font-extrabold tracking-tight">{{ Money::brlShort($package['cents']) }}</span>
                    @if ($package['bonus'] > 0)
                        <span class="inline-flex items-center gap-1 rounded-full bg-palm-600 px-2 py-0.5 text-[11px] font-bold text-white"><x-icon name="gift" class="size-3" /> {{ Points::format($package['cents'] + $package['bonus']) }}</span>
                    @else
                        <span class="text-xs font-semibold text-ink-500">{{ Points::format($package['cents']) }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    </fieldset>

    <div class="mt-6">
        <label for="topup-amount" class="label">Ou digite outro valor</label>
        <div class="relative max-w-xs">
            <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-ink-500">R$</span>
            <input type="text" id="topup-amount" wire:model.live.debounce.400ms="amount" inputmode="numeric" maxlength="8" autocomplete="off" placeholder="25"
                   class="input h-12 pl-11 text-lg font-bold" aria-describedby="topup-amount-hint @error('amount') topup-amount-erro @enderror" @error('amount') aria-invalid="true" @enderror>
        </div>
        <p class="hint" id="topup-amount-hint">Valores inteiros, de {{ Money::brlShort($min) }} a {{ Money::brlShort($max) }}. Cada R$ 1 vira 1 {{ Points::SYMBOL }}.</p>
        @if ($errors->has('amount'))
            <p class="field-error" id="topup-amount-erro" role="alert"><x-icon name="circle-alert" class="size-3.5" /> {{ $errors->first('amount') }}</p>
        @elseif ($fraction)
            <p class="field-error" id="topup-amount-erro" role="alert"><x-icon name="circle-alert" class="size-3.5" /> Use um valor em reais inteiros, sem centavos (ex.: 25).</p>
        @endif
    </div>

    <div class="mt-6 rounded-2xl bg-sand-100 p-5" aria-live="polite">
        <dl class="space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-ink-600">Você doa</dt><dd class="font-semibold text-ink-900">{{ $cents ? Money::brl($cents) : '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-ink-600">{{ Points::NAME }}</dt><dd class="font-semibold text-ink-900">{{ $cents ? Points::format($cents) : '—' }}</dd></div>
            @if ($bonus > 0)
                <div class="flex justify-between text-palm-700"><dt class="flex items-center gap-1.5"><x-icon name="gift" class="size-4" /> Bônus</dt><dd class="font-semibold">+ {{ Points::format($bonus) }}</dd></div>
            @endif
            <div class="flex items-baseline justify-between border-t border-sand-300 pt-2"><dt class="font-semibold text-ink-900">Você recebe</dt><dd class="text-2xl font-extrabold tracking-tight text-ink-950" data-credit>{{ $cents ? Points::format($cents + $bonus) : '—' }}</dd></div>
        </dl>
    </div>

    <button type="submit" class="mt-6 inline-flex h-14 w-full items-center justify-center gap-2 rounded-2xl bg-ocean-600 px-6 text-base font-bold text-white shadow-lg shadow-ocean-600/20 transition hover:bg-ocean-700 disabled:opacity-60" wire:loading.attr="disabled" @disabled(! $cents)>
        <x-icon name="heart" class="size-5" /> {{ $cents ? 'Doar '.Money::brlShort($cents) : 'Doar' }}
    </button>
    <p class="mt-3 flex items-center justify-center gap-2 text-xs text-ink-500">
        <x-icon name="pix" class="size-4 text-palm-600" label="Pix" /> <x-icon name="credit-card" class="size-4" /> Pix ou cartão em até 12x · Pagamento processado pela InfinitePay
    </p>
</form>
