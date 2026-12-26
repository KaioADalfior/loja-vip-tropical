<?php

namespace App\Services\Payments;

use Carbon\CarbonImmutable;

/** Cobrança Pix criada no provedor. */
final readonly class PixCharge
{
    public function __construct(
        public string $providerId,
        public string $qrCode,
        public ?string $qrImageBase64,
        public ?string $ticketUrl,
        public CarbonImmutable $expiresAt,
    ) {}
}
