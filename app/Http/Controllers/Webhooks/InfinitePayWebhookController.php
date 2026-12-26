<?php

namespace App\Http\Controllers\Webhooks;

use App\Contracts\Integrations\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Models\Topup;
use App\Services\Payments\OnlinePayments;
use App\Services\Payments\PaymentException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Aviso de pagamento aprovado da InfinitePay (enviado para o endereço informado em cada recarga).
 *
 * 1. Endereço sem a assinatura da recarga → 401 (nada é feito).
 * 2. O corpo do aviso NÃO vale como prova: a transação é conferida na API da InfinitePay
 *    (/payment_check) e só então o saldo é creditado.
 * 3. InfinitePay fora do ar → 400, para que o aviso seja reenviado mais tarde.
 */
class InfinitePayWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, OnlinePayments $payments, string $code, string $token): JsonResponse
    {
        if (! $gateway->isEnabled()) {
            return response()->json(['message' => 'Pagamentos desativados.'], 404);
        }

        if (! OnlinePayments::validToken($code, $token)) {
            return response()->json(['message' => 'Endereço inválido.'], 401);
        }

        $topup = Topup::where('code', $code)->first();
        $nsu = $request->input('transaction_nsu');
        $slug = $request->input('invoice_slug', $request->input('slug'));
        $orderNsu = $request->input('order_nsu');

        // Aviso de outra cobrança ou sem os dados da transação: confirma o recebimento e ignora.
        if (! $topup || ($orderNsu !== null && $orderNsu !== $topup->code) || ! OnlinePayments::validId($nsu) || ! OnlinePayments::validId($slug)) {
            return response()->json(['message' => 'Ignorado.']);
        }

        try {
            $credited = $payments->confirm($topup, $nsu, $slug, is_string($request->input('receipt_url')) ? $request->input('receipt_url') : null);
        } catch (PaymentException) {
            return response()->json(['message' => 'Tente novamente.'], 400);
        }

        return response()->json(['message' => 'OK', 'credited' => $credited]);
    }
}
