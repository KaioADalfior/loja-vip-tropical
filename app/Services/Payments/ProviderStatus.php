<?php

namespace App\Services\Payments;

/** Situação de uma cobrança, lida diretamente do provedor. */
final readonly class ProviderStatus
{
    public const PAID = 'paid';

    public const PENDING = 'pending';

    public const CLOSED = 'closed'; // expirada, cancelada ou recusada

    public const OTHER = 'other';   // reembolsada, contestada etc. (não muda o pedido sozinha)

    public function __construct(
        public string $state,
        public ?string $externalReference,
        public int $paidCents,
        public string $rawStatus,
        public ?string $paymentId = null,
    ) {}

    public function isPaid(): bool
    {
        return $this->state === self::PAID;
    }

    public function isClosed(): bool
    {
        return $this->state === self::CLOSED;
    }
}
