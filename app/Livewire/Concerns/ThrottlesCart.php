<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;

/** Mesmo limite das rotas do carrinho (60 ações por minuto por IP), também para as ações do Livewire. */
trait ThrottlesCart
{
    protected function cartActionAllowed(): bool
    {
        $key = 'livewire-cart:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 60)) {
            $this->dispatch('toast', message: 'Muitas ações em pouco tempo. Aguarde um instante.', type: 'error');

            return false;
        }

        RateLimiter::hit($key, 60);

        return true;
    }
}
