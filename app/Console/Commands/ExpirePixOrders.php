<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Orders\OrderCancellation;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PixPayments;
use Illuminate\Console\Command;

/**
 * Rede de segurança para o webhook: confere no Mercado Pago os Pix vencidos e cancela os
 * pedidos não pagos (avisando "Pedido cancelado" no Discord). Agendado a cada 5 minutos.
 */
class ExpirePixOrders extends Command
{
    protected $signature = 'pedidos:expirar-pix';

    protected $description = 'Confere os Pix vencidos no Mercado Pago e cancela os pedidos não pagos';

    public function handle(PixPayments $pix, OrderCancellation $cancellation): int
    {
        if (! $pix->enabled()) {
            return self::SUCCESS;
        }

        $orders = Order::where('status', Order::STATUS_PENDING)
            ->whereNotNull('payment_ref')
            ->where('pix_expires_at', '<=', now()->subMinutes(2)) // margem para pagamentos no último minuto
            ->limit(100)
            ->get();

        $paid = $canceled = 0;

        foreach ($orders as $order) {
            try {
                $result = $pix->sync($order);
            } catch (PaymentException) {
                continue; // Mercado Pago fora do ar: tenta na próxima rodada
            }

            if ($result === Order::STATUS_PAID) {
                $paid++;
            } elseif ($result === Order::STATUS_CANCELED || $cancellation->cancel($order->refresh(), 'Sistema (Pix vencido)')) {
                $canceled++;
            }
        }

        $this->components->info("Pix vencidos conferidos: {$orders->count()} · pagos: {$paid} · cancelados: {$canceled}.");

        return self::SUCCESS;
    }
}
