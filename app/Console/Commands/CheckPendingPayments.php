<?php

namespace App\Console\Commands;

use App\Models\Topup;
use App\Services\Payments\OnlinePayments;
use App\Services\Payments\PaymentException;
use Illuminate\Console\Command;

/**
 * Rede de segurança das recargas (agendado a cada 5 minutos):
 * 1. confere de novo os pagamentos avisados pela InfinitePay que não puderam ser conferidos
 *    (API fora do ar no momento do aviso);
 * 2. cancela as recargas cujo prazo de pagamento terminou.
 */
class CheckPendingPayments extends Command
{
    protected $signature = 'pedidos:conferir-pagamentos';

    protected $description = 'Confere recargas pendentes na InfinitePay e cancela as que passaram do prazo';

    public function handle(OnlinePayments $payments): int
    {
        $credited = $canceled = 0;

        if ($payments->enabled()) {
            $toCheck = Topup::where('status', Topup::STATUS_PENDING)
                ->whereNotNull('payment_nsu')->whereNotNull('payment_ref')
                ->limit(100)->get();

            foreach ($toCheck as $topup) {
                try {
                    $payments->confirm($topup, (string) $topup->payment_nsu, (string) $topup->payment_ref) && $credited++;
                } catch (PaymentException) {
                    // InfinitePay fora do ar: tenta na próxima rodada.
                }
            }
        }

        $expired = Topup::where('status', Topup::STATUS_PENDING)
            ->where('payment_expires_at', '<=', now())
            ->limit(200)->get();

        foreach ($expired as $topup) {
            $payments->cancel($topup) && $canceled++;
        }

        $this->components->info("Recargas creditadas: {$credited} · recargas canceladas por prazo: {$canceled}.");

        return self::SUCCESS;
    }
}
