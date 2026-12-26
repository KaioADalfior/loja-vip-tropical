<?php

namespace App\Services\Integrations;

use App\Contracts\Integrations\ProductDelivery;

/** Implementação padrão: entrega automática no FiveM desativada. */
class DisabledProductDelivery implements ProductDelivery
{
    public function isEnabled(): bool
    {
        return false;
    }

    public function deliver(string $playerIdentifier, string $externalRef): void
    {
        throw IntegrationDisabledException::for('entrega no FiveM');
    }
}
