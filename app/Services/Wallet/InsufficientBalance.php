<?php

namespace App\Services\Wallet;

use App\Support\Points;
use RuntimeException;

/** Saldo de Tropical Points menor que o valor da compra. */
class InsufficientBalance extends RuntimeException
{
    public function __construct(public readonly int $missingCents)
    {
        parent::__construct('Tropical Points insuficientes: faltam '.Points::format($missingCents).'.');
    }
}
