<?php

namespace App\Services\Integrations;

use RuntimeException;

class IntegrationDisabledException extends RuntimeException
{
    public static function for(string $integration): self
    {
        return new self("A integração \"{$integration}\" está desativada nesta versão demonstrativa da loja.");
    }
}
