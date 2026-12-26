<?php

namespace App\Contracts\Integrations;

use App\Services\Payments\CheckoutLink;
use App\Services\Payments\PaymentCheck;
use App\Services\Payments\PaymentException;

/**
 * Provedor de pagamento das recargas de créditos. Implementação: InfinitePayGateway (Checkout
 * Integrado: o jogador paga com Pix ou cartão na página da InfinitePay). Desligado, a loja usa
 * DisabledPaymentGateway (não é possível recarregar e nada é cobrado).
 */
interface PaymentGateway
{
    public function isEnabled(): bool;

    /** Nome curto salvo em topups.payment_provider (ex.: "infinitepay"). */
    public function name(): string;

    /**
     * Cria o link de pagamento.
     *
     * @param  string  $redirectUrl  para onde o jogador volta depois de pagar
     * @param  string|null  $webhookUrl  endereço (HTTPS) que o provedor chama quando o pagamento é aprovado; null = sem aviso
     *
     * @throws PaymentException
     */
    public function createCheckout(Payable $payable, string $redirectUrl, ?string $webhookUrl): CheckoutLink;

    /**
     * Pergunta ao provedor se a transação informada pagou esta cobrança (fonte da verdade).
     *
     * @throws PaymentException quando o provedor não responde
     */
    public function check(Payable $payable, string $transactionNsu, string $slug): PaymentCheck;
}
