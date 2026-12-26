<?php

namespace App\Services\Wallet;

use App\Support\Money;
use RuntimeException;

/** Saldo de créditos menor que o valor da compra. */
class InsufficientBalance extends RuntimeException
{
    public function __construct(public readonly int $missingCents)
    {
        parent::__construct('Saldo insuficiente: faltam '.Money::brl($missingCents).' em créditos.');
    }
}
