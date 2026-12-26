<?php

namespace App\Services\Payments;

/** Resposta do provedor ao conferir uma transação. */
final readonly class PaymentCheck
{
    public function __construct(
        public bool $paid,
        public int $amountCents,      // valor cobrado (sem juros do parcelamento)
        public int $paidCents,        // valor pago (pode ser maior: juros pagos pelo comprador)
        public ?string $method = null, // "pix" ou "credit_card"
        public int $installments = 1,
    ) {}
}
