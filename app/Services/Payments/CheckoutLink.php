<?php

namespace App\Services\Payments;

/** Link de pagamento criado no provedor (página onde o jogador paga). */
final readonly class CheckoutLink
{
    public function __construct(public string $url) {}
}
