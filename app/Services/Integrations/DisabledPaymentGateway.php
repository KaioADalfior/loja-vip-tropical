<?php

namespace App\Services\Integrations;

use App\Contracts\Integrations\PaymentGateway;
use App\Models\Order;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PixCharge;
use App\Services\Payments\ProviderStatus;
use Illuminate\Http\Request;

/** Sem credenciais: pagamentos desativados (pedidos ficam aguardando pagamento). */
class DisabledPaymentGateway implements PaymentGateway
{
    public function isEnabled(): bool
    {
        return false;
    }

    public function name(): string
    {
        return 'desativado';
    }

    public function createPix(Order $order): PixCharge
    {
        throw new PaymentException('O pagamento online ainda não está disponível.');
    }

    public function fetch(string $providerId): ProviderStatus
    {
        throw new PaymentException('O pagamento online ainda não está disponível.');
    }

    public function cancel(string $providerId): bool
    {
        return false;
    }

    public function verifyWebhook(Request $request): ?string
    {
        return null;
    }
}
