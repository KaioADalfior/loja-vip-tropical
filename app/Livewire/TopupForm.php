<?php

namespace App\Livewire;

use App\Services\Payments\OnlinePayments;
use App\Services\Wallet\CreditSettings;
use App\Support\Money;
use App\Support\Points;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Component;

/**
 * Escolha do valor da doação (pacotes ou valor livre, em reais inteiros) com os
 * Tropical Points e o bônus calculados na hora. R$ 1 doado = 1 TPP.
 */
class TopupForm extends Component
{
    /** Valor digitado, em reais inteiros (ex.: "50"). */
    public string $amount = '';

    public function mount(CreditSettings $credits): void
    {
        $packages = $credits->packages();
        $this->amount = Points::toInput($packages[min(1, count($packages) - 1)] ?? $credits->min());
    }

    public function pick(int $cents, CreditSettings $credits): void
    {
        if (in_array($cents, $credits->packages(), true)) {
            $this->amount = Points::toInput($cents);
            $this->resetErrorBag();
        }
    }

    public function create(OnlinePayments $payments, CreditSettings $credits)
    {
        $customer = Auth::guard('customer')->user();
        abort_unless($customer && ! $customer->is_blocked, 403);

        if (! $payments->enabled()) {
            $this->addError('amount', 'As doações ainda não estão disponíveis nesta loja.');

            return null;
        }

        $cents = Points::parse($this->amount);

        if ($cents === null || $cents < $credits->min() || $cents > $credits->max()) {
            $this->addError('amount', $this->rangeMessage($credits));

            return null;
        }

        // No máximo 10 doações a cada 10 minutos por jogador.
        $key = 'topup-create:'.$customer->id;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('amount', 'Muitas doações em pouco tempo. Tente novamente em alguns minutos.');

            return null;
        }
        RateLimiter::hit($key, 600);

        try {
            $topup = $payments->createTopup($customer, $cents, request()->ip());
        } catch (InvalidArgumentException) {
            $this->addError('amount', 'Valor de doação inválido.');

            return null;
        }

        return $this->redirectRoute('topups.show', $topup->code);
    }

    private function rangeMessage(CreditSettings $credits): string
    {
        return 'Escolha um valor inteiro entre '.Money::brlShort($credits->min()).' e '.Money::brlShort($credits->max()).'.';
    }

    public function render(CreditSettings $credits): View
    {
        $cents = Points::parse($this->amount);
        $valid = $cents !== null && $cents >= $credits->min() && $cents <= $credits->max();
        $bonus = $valid ? $credits->bonusFor($cents) : 0;

        return view('livewire.topup-form', [
            'packages' => array_map(fn (int $c) => ['cents' => $c, 'bonus' => $credits->bonusFor($c)], $credits->packages()),
            'min' => $credits->min(),
            'max' => $credits->max(),
            'cents' => $valid ? $cents : null,
            'bonus' => $bonus,
            // Digitou centavos (ex.: 25,50): avisa já, antes de tentar doar.
            'fraction' => $cents === null && preg_match('/[,.]\d{1,2}\s*$/', trim($this->amount)) && ! preg_match('/[,.]0{1,2}\s*$/', trim($this->amount)),
        ]);
    }
}
