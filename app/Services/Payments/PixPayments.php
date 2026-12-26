<?php

namespace App\Services\Payments;

use App\Contracts\Integrations\PaymentGateway;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Orders\OrderCancellation;
use App\Services\Orders\OrderPayments;
use Illuminate\Support\Facades\Log;

/**
 * Orquestra o Pix de um pedido: gerar a cobrança e sincronizar a situação com o provedor.
 * Toda confirmação passa por OrderPayments::markPaid (aviso "Pedido pago" no Discord).
 */
class PixPayments
{
    public function __construct(
        private PaymentGateway $gateway,
        private OrderPayments $payments,
        private OrderCancellation $cancellation,
        private AuditLogger $audit,
    ) {}

    public function enabled(): bool
    {
        return $this->gateway->isEnabled();
    }

    /** Gera (ou gera de novo) o Pix. Em caso de falha, o erro fica salvo no pedido. */
    public function generate(Order $order): bool
    {
        if (! $order->isPending() || ! $this->gateway->isEnabled()) {
            return false;
        }

        try {
            $charge = $this->gateway->createPix($order);
        } catch (PaymentException $e) {
            $order->forceFill(['payment_error' => mb_substr($e->getMessage(), 0, 255)])->save();

            return false;
        }

        // Uma cobrança anterior (falha parcial) é cancelada para não existirem dois Pix válidos.
        if ($order->payment_ref && $order->payment_ref !== $charge->providerId && $order->payment_provider === $this->gateway->name()) {
            $this->gateway->cancel($order->payment_ref);
        }

        $order->forceFill([
            'payment_provider' => $this->gateway->name(),
            'payment_ref' => $charge->providerId,
            'pix_qr_code' => $charge->qrCode,
            'pix_qr_image' => $charge->qrImageBase64,
            'pix_ticket_url' => $charge->ticketUrl,
            'pix_expires_at' => $charge->expiresAt,
            'payment_error' => null,
        ])->save();

        return true;
    }

    /**
     * Consulta o provedor e aplica o resultado ao pedido.
     *
     * @return string|null situação aplicada: "paid", "canceled" ou null (nada mudou)
     *
     * @throws PaymentException quando o provedor não responde (o webhook deve ser repetido)
     */
    public function sync(Order $order): ?string
    {
        if (! $order->payment_ref || $order->payment_provider !== $this->gateway->name()) {
            return null;
        }

        $status = $this->gateway->fetch($order->payment_ref);

        // A cobrança precisa ser deste pedido.
        if ($status->externalReference !== null && $status->externalReference !== $order->code) {
            Log::warning('Pix: referência externa não confere.', ['pedido' => $order->code]);

            return null;
        }

        if ($status->isPaid()) {
            if ($status->paidCents < $order->total_cents) {
                $this->audit->record('order.payment_mismatch', "Pagamento do pedido {$order->code} com valor menor que o total", $order, [
                    'pedido' => $order->code, 'pago' => $status->paidCents / 100, 'total' => $order->total_cents / 100,
                ]);

                return null;
            }

            if ($order->status === Order::STATUS_CANCELED) {
                // Raro: pagou no limite do prazo. A equipe precisa liberar ou estornar.
                $this->audit->record('order.paid_after_cancel', "Pix pago para o pedido cancelado {$order->code}: verifique e libere ou estorne", $order, [
                    'pedido' => $order->code, 'valor' => $order->formattedTotal(),
                ]);

                return null;
            }

            return $this->payments->markPaid($order, $this->gateway->name(), $order->payment_ref) ? Order::STATUS_PAID : null;
        }

        if ($status->isClosed() && $order->isPending()) {
            return $this->cancellation->cancel($order, 'Mercado Pago (Pix expirado ou cancelado)', cancelAtProvider: false)
                ? Order::STATUS_CANCELED : null;
        }

        return null;
    }
}
