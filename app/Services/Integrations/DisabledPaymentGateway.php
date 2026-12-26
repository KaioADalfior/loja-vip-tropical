<?php

namespace App\Services\Integrations;

use App\Contracts\Integrations\Payable;
use App\Contracts\Integrations\PaymentGateway;
use App\Services\Payments\CheckoutLink;
use App\Services\Payments\PaymentCheck;
use App\Services\Payments\PaymentException;

/** Pagamentos desligados: não é possível recarregar créditos e nada é cobrado. */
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

    public function createCheckout(Payable $payable, string $redirectUrl, ?string $webhookUrl): CheckoutLink
    {
        throw new PaymentException('O pagamento online ainda não está disponível.');
    }

    public function check(Payable $payable, string $transactionNsu, string $slug): PaymentCheck
    {
        throw new PaymentException('O pagamento online ainda não está disponível.');
    }
}
