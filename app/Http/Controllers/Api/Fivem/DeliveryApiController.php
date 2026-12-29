<?php

namespace App\Http\Controllers\Api\Fivem;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Support\DeliveryCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * API usada pelo recurso tropical_lojavip do servidor FiveM:
 *  1. GET  /api/fivem/entregas                 → entregas para fazer
 *  2. POST /api/fivem/entregas/{id}/iniciar    → reserva a entrega (ninguém mais a pega; o estorno não a cancela)
 *  3. POST /api/fivem/entregas/{id}/resultado  → delivered | retry (tentar de novo depois) | failed
 */
class DeliveryApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $limit = min(50, max(1, (int) $request->query('limite', 25)));

        $deliveries = Delivery::available()->with('order:id,code')->orderBy('id')->limit($limit)->get();

        return response()->json([
            'data' => $deliveries->map(fn (Delivery $d) => $this->present($d))->values(),
        ]);
    }

    public function start(Delivery $delivery): JsonResponse
    {
        $claimed = DB::transaction(function () use ($delivery) {
            $fresh = Delivery::whereKey($delivery->id)->available()->lockForUpdate()->first();

            if (! $fresh) {
                return false;
            }

            $fresh->forceFill(['status' => Delivery::PROCESSING, 'attempts' => $fresh->attempts + 1])->save();

            return true;
        });

        $delivery->refresh();

        if (! $claimed) {
            return response()->json(['ok' => false, 'status' => $delivery->status, 'error' => 'Esta entrega não está disponível.'], 409);
        }

        return response()->json(['ok' => true, 'data' => $this->present($delivery)]);
    }

    public function result(Request $request, Delivery $delivery): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:delivered,retry,failed'],
            'mensagem' => ['nullable', 'string', 'max:255'],
        ]);

        $message = filled($data['mensagem'] ?? null) ? Str::limit(strip_tags($data['mensagem']), 250) : null;

        $ok = DB::transaction(function () use ($delivery, $data, $message) {
            $fresh = Delivery::whereKey($delivery->id)->lockForUpdate()->firstOrFail();

            if ($data['status'] === Delivery::DELIVERED) {
                // O servidor confirma o que já aconteceu no jogo: sempre registrado (repetir não muda nada).
                if ($fresh->status === Delivery::DELIVERED) {
                    return true;
                }

                $note = $fresh->status === Delivery::CANCELED ? 'Entregue depois do cancelamento: confira com o jogador.' : $message;
                $fresh->forceFill(['status' => Delivery::DELIVERED, 'delivered_at' => now(), 'last_error' => null, 'server_note' => $note])->save();

                return true;
            }

            // retry / failed: só para uma entrega que o servidor reservou.
            if ($fresh->status !== Delivery::PROCESSING) {
                return false;
            }

            $fresh->forceFill([
                'status' => $data['status'] === 'retry' ? Delivery::PENDING : Delivery::FAILED,
                'last_error' => $message ?? ($data['status'] === 'retry' ? 'Tentar novamente' : 'Falha sem detalhes'),
            ])->save();

            return true;
        });

        $delivery->refresh();

        return $ok
            ? response()->json(['ok' => true, 'status' => $delivery->status])
            : response()->json(['ok' => false, 'status' => $delivery->status, 'error' => 'Esta entrega não está em andamento.'], 409);
    }

    private function present(Delivery $d): array
    {
        return [
            'id' => $d->id,
            'pedido' => $d->order?->code,
            'passaporte' => $d->character_id,
            'discord' => $d->discord_id,
            'produto' => $d->product_name,
            'codigo' => $d->code,
            'quantidade' => $d->quantity,
            'acoes' => DeliveryCode::isValid($d->code) ? DeliveryCode::parse($d->code) : [],
            'status' => $d->status,
            'tentativas' => $d->attempts,
        ];
    }
}
