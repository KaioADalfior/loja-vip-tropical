<?php

namespace App\Contracts\Integrations;

use App\Models\Order;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PixCharge;
use App\Services\Payments\ProviderStatus;
use Illuminate\Http\Request;

/**
 * Provedor de pagamento Pix. Implementação: MercadoPagoGateway (Orders API).
 * Sem credenciais configuradas, a loja usa DisabledPaymentGateway (pedido fica aguardando).
 */
interface PaymentGateway
{
    public function isEnabled(): bool;

    /** Nome curto salvo em orders.payment_provider (ex.: "mercadopago"). */
    public function name(): string;

    /** Gera a cobrança Pix do pedido. @throws PaymentException */
    public function createPix(Order $order): PixCharge;

    /** Consulta a situação atual da cobrança no provedor (fonte da verdade). @throws PaymentException */
    public function fetch(string $providerId): ProviderStatus;

    /** Cancela a cobrança no provedor (quando ainda não foi paga). Nunca lança exceção. */
    public function cancel(string $providerId): bool;

    /**
     * Confere a assinatura de uma notificação (webhook) e devolve o ID da cobrança
     * a consultar. null = notificação inválida ou que não interessa.
     */
    public function verifyWebhook(Request $request): ?string;
}
