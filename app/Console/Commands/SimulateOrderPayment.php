<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Orders\OrderPayments;
use Illuminate\Console\Command;

/**
 * Simula a confirmação de pagamento de um pedido, para testar o aviso "Pedido pago" no Discord
 * enquanto a integração de pagamento não existe. Bloqueado em produção.
 */
class SimulateOrderPayment extends Command
{
    protected $signature = 'pedidos:simular-pagamento {codigo : Código do pedido, ex.: DTR-7K3QX9}';

    protected $description = '[Somente desenvolvimento] Marca um pedido como pago e envia o aviso "Pedido pago" ao Discord';

    public function handle(OrderPayments $payments): int
    {
        if (app()->isProduction()) {
            $this->components->error('Comando bloqueado em produção: o pagamento só pode ser confirmado pela integração de pagamento.');

            return self::FAILURE;
        }

        $order = Order::where('code', mb_strtoupper((string) $this->argument('codigo')))->first();

        if (! $order) {
            $this->components->error('Pedido não encontrado.');

            return self::FAILURE;
        }

        if (! $payments->markPaid($order, 'simulação', 'teste-local')) {
            $this->components->warn("O pedido {$order->code} não está aguardando pagamento ({$order->statusLabel()}).");

            return self::FAILURE;
        }

        $notification = $order->notifications()->where('event', \App\Models\DiscordWebhook::PAID)->first();
        $this->components->info("Pedido {$order->code} marcado como pago. Aviso \"Pedido pago\" no Discord: {$notification?->statusLabel()}".($notification?->error ? " ({$notification->error})" : '').'.');

        return self::SUCCESS;
    }
}
