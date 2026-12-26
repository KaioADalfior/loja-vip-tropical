<?php

namespace App\Http\Controllers\Webhooks;

use App\Contracts\Integrations\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PixPayments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Notificações do Mercado Pago (tópico "Order").
 *
 * 1. Assinatura inválida → 401 (nada é feito).
 * 2. Assinatura válida → o pedido é CONSULTADO na API do Mercado Pago (o corpo da notificação
 *    não é usado como prova) e só então marcado como pago ou cancelado.
 * 3. Mercado Pago fora do ar → 503, para que a notificação seja reenviada mais tarde.
 */
class MercadoPagoWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, PixPayments $pix): JsonResponse
    {
        if ($gateway->name() !== 'mercadopago') {
            return response()->json(['message' => 'Pagamentos desativados.'], 404);
        }

        $providerId = $gateway->verifyWebhook($request);

        if ($providerId === null) {
            return response()->json(['message' => 'Assinatura inválida.'], 401);
        }

        $order = Order::where('payment_provider', $gateway->name())->where('payment_ref', $providerId)->first();

        // Cobrança desconhecida (ex.: de outro sistema na mesma conta): confirma o recebimento e ignora.
        if (! $order) {
            return response()->json(['message' => 'Ignorado.']);
        }

        try {
            $result = $pix->sync($order);
        } catch (PaymentException) {
            return response()->json(['message' => 'Tente novamente.'], 503);
        }

        return response()->json(['message' => 'OK', 'result' => $result]);
    }
}
