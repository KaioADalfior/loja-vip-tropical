<?php

namespace App\Livewire;

use App\Services\Payments\OnlinePayments;
use App\Services\Wallet\CreditSettings;
use App\Support\Money;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Component;

/** Escolha do valor da recarga (pacotes ou valor livre) com o bônus calculado na hora. */
class TopupForm extends Component
{
    /** Valor digitado, em reais (ex.: "50,00"). */
    public string $amount = '';

    public function mount(CreditSettings $credits): void
    {
        $packages = $credits->packages();
        $this->amount = Money::toInput($packages[min(1, count($packages) - 1)] ?? $credits->min());
    }

    public function pick(int $cents, CreditSettings $credits): void
    {
        if (in_array($cents, $credits->packages(), true)) {
            $this->amount = Money::toInput($cents);
            $this->resetErrorBag();
        }
    }

    public function create(OnlinePayments $payments, CreditSettings $credits)
    {
        $customer = Auth::guard('customer')->user();
        abort_unless($customer && ! $customer->is_blocked, 403);

        if (! $payments->enabled()) {
            $this->addError('amount', 'A recarga de créditos ainda não está disponível nesta loja.');

            return null;
        }

        $cents = Money::parseBrl($this->amount);

        if ($cents === null || $cents < $credits->min() || $cents > $credits->max()) {
            $this->addError('amount', 'Escolha um valor entre '.Money::brl($credits->min()).' e '.Money::brl($credits->max()).'.');

            return null;
        }

        // No máximo 10 recargas a cada 10 minutos por jogador.
        $key = 'topup-create:'.$customer->id;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('amount', 'Muitas recargas em pouco tempo. Tente novamente em alguns minutos.');

            return null;
        }
        RateLimiter::hit($key, 600);

        try {
            $topup = $payments->createTopup($customer, $cents, request()->ip());
        } catch (InvalidArgumentException) {
            $this->addError('amount', 'Valor de recarga inválido.');

            return null;
        }

        return $this->redirectRoute('topups.show', $topup->code);
    }

    public function render(CreditSettings $credits): View
    {
        $cents = Money::parseBrl($this->amount);
        $valid = $cents !== null && $cents >= $credits->min() && $cents <= $credits->max();
        $bonus = $valid ? $credits->bonusFor($cents) : 0;

        return view('livewire.topup-form', [
            'packages' => array_map(fn (int $c) => ['cents' => $c, 'bonus' => $credits->bonusFor($c)], $credits->packages()),
            'min' => $credits->min(),
            'max' => $credits->max(),
            'cents' => $valid ? $cents : null,
            'bonus' => $bonus,
        ]);
    }
}
