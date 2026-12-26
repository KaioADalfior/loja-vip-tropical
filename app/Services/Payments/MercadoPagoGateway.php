<?php

namespace App\Services\Payments;

use App\Contracts\Integrations\PaymentGateway;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pix pelo Mercado Pago (API de Orders — https://api.mercadopago.com/v1/orders).
 *
 * Segurança:
 * - o Access Token fica só no servidor (.env) e nunca é escrito nos logs;
 * - o webhook só é aceito com assinatura válida (x-signature, HMAC-SHA256 com a chave secreta);
 * - a notificação nunca é usada como prova de pagamento: o pedido é sempre consultado na API.
 */
class MercadoPagoGateway implements PaymentGateway
{
    public const NAME = 'mercadopago';

    public function __construct(
        private string $accessToken,
        private ?string $webhookSecret,
        private int $expirationMinutes = 30,
        private string $baseUrl = 'https://api.mercadopago.com',
        private int $timeout = 10,
    ) {}

    public function isEnabled(): bool
    {
        return $this->accessToken !== '';
    }

    public function name(): string
    {
        return self::NAME;
    }

    public function createPix(Order $order): PixCharge
    {
        $order->loadMissing('items');
        $minutes = max(30, min(60 * 24, $this->expirationMinutes)); // Mercado Pago aceita de 30 min a 30 dias
        [$first, $last] = $this->splitName($order->customer_name);

        $body = [
            'type' => 'online',
            'processing_mode' => 'automatic',
            'external_reference' => $order->code,
            'total_amount' => self::amount($order->total_cents),
            'description' => Str::limit(config('store.name').' · Pedido '.$order->code, 150, ''),
            'payer' => array_filter([
                'email' => $order->customer_email,
                'first_name' => $first,
                'last_name' => $last,
                'identification' => ['type' => 'CPF', 'number' => $order->customer_cpf],
            ]),
            'items' => $order->items->map(fn ($item) => [
                'title' => Str::limit($item->product_name, 120, ''),
                'unit_price' => self::amount($item->unit_price_cents),
                'quantity' => $item->quantity,
            ])->values()->all(),
            'transactions' => [
                'payments' => [[
                    'amount' => self::amount($order->total_cents),
                    'payment_method' => ['id' => 'pix', 'type' => 'bank_transfer'],
                    'expiration_time' => "PT{$minutes}M",
                ]],
            ],
        ];

        $response = $this->send(fn (PendingRequest $http) => $http
            // Chave única por tentativa: o Mercado Pago não cria cobrança duplicada se a requisição for repetida.
            ->withHeaders(['X-Idempotency-Key' => 'pix-'.$order->code.'-'.Str::uuid()])
            ->post('/v1/orders', $body), 'criar Pix');

        $payment = $response->json('transactions.payments.0') ?? [];
        $method = $payment['payment_method'] ?? [];

        if (! $response->json('id') || empty($method['qr_code'])) {
            Log::warning('Mercado Pago: resposta sem QR Code ao criar Pix.', ['pedido' => $order->code, 'status' => $response->json('status')]);

            throw new PaymentException('Não foi possível gerar o Pix agora. Tente novamente em instantes.');
        }

        $image = $method['qr_code_base64'] ?? null;

        return new PixCharge(
            providerId: (string) $response->json('id'),
            qrCode: (string) $method['qr_code'],
            // Só aceita base64 puro (a imagem é exibida como data:image/png).
            qrImageBase64: is_string($image) && preg_match('#^[A-Za-z0-9+/=\s]+$#', $image) ? preg_replace('/\s+/', '', $image) : null,
            ticketUrl: isset($method['ticket_url']) && str_starts_with((string) $method['ticket_url'], 'https://') ? (string) $method['ticket_url'] : null,
            expiresAt: CarbonImmutable::now()->addMinutes($minutes),
        );
    }

    public function fetch(string $providerId): ProviderStatus
    {
        $response = $this->send(fn (PendingRequest $http) => $http->get('/v1/orders/'.rawurlencode($providerId)), 'consultar pedido');

        $status = (string) $response->json('status');
        $payment = $response->json('transactions.payments.0') ?? [];

        $state = match ($status) {
            'processed' => ProviderStatus::PAID,
            'created', 'processing', 'action_required' => ProviderStatus::PENDING,
            'expired', 'canceled', 'cancelled', 'failed' => ProviderStatus::CLOSED,
            default => ProviderStatus::OTHER,
        };

        // "processed" só vale como pago se o dinheiro foi creditado.
        if ($state === ProviderStatus::PAID && ($response->json('status_detail') ?? 'accredited') !== 'accredited') {
            $state = ProviderStatus::OTHER;
        }

        $paid = $response->json('total_paid_amount') ?? ($state === ProviderStatus::PAID ? $response->json('total_amount') : '0');

        return new ProviderStatus(
            state: $state,
            externalReference: $response->json('external_reference'),
            paidCents: self::toCents($paid),
            rawStatus: trim($status.' '.($response->json('status_detail') ?? '')),
            paymentId: $payment['id'] ?? null,
        );
    }

    public function cancel(string $providerId): bool
    {
        try {
            return $this->http()->post('/v1/orders/'.rawurlencode($providerId).'/cancel')->successful();
        } catch (Throwable $e) {
            Log::warning('Mercado Pago: falha ao cancelar cobrança.', ['erro' => class_basename($e)]);

            return false;
        }
    }

    public function verifyWebhook(Request $request): ?string
    {
        if (! filled($this->webhookSecret)) {
            Log::warning('Mercado Pago: webhook recebido, mas MP_WEBHOOK_SECRET não está configurado. Notificação recusada.');

            return null;
        }

        // O PHP troca "." por "_" nos nomes da query string: lê "data.id" do texto original.
        parse_str(str_replace('data.id=', 'data__id=', (string) $request->server('QUERY_STRING')), $query);
        $dataId = (string) ($query['data__id'] ?? $request->input('data.id', ''));
        $type = (string) ($query['type'] ?? $request->input('type', ''));

        if ($dataId === '' || ! preg_match('/^[A-Za-z0-9_\-]{1,100}$/', $dataId)) {
            return null;
        }

        $signature = (string) $request->header('x-signature', '');
        $requestId = trim((string) $request->header('x-request-id', ''));

        $parts = [];
        foreach (explode(',', $signature) as $piece) {
            [$key, $value] = array_pad(explode('=', $piece, 2), 2, '');
            $parts[strtolower(trim($key))] = trim($value);
        }

        $ts = $parts['ts'] ?? '';
        $hash = $parts['v1'] ?? '';

        if (! ctype_digit($ts) || $hash === '') {
            return null;
        }

        // Manifesto oficial: "id:{data.id};request-id:{x-request-id};ts:{ts};" (o ID em minúsculas
        // quando alfanumérico). Aceita as duas grafias para não depender de detalhe de documentação.
        foreach (array_unique([strtolower($dataId), $dataId]) as $id) {
            $manifest = 'id:'.$id.';'.($requestId !== '' ? 'request-id:'.$requestId.';' : '').'ts:'.$ts.';';

            if (hash_equals(hash_hmac('sha256', $manifest, (string) $this->webhookSecret), strtolower($hash))) {
                // Só notificações de "order" interessam; as demais são aceitas e ignoradas.
                return $type === '' || $type === 'order' ? $dataId : null;
            }
        }

        Log::warning('Mercado Pago: assinatura de webhook inválida.', ['ip' => $request->ip()]);

        return null;
    }

    // ------------------------------------------------------------------ internos

    private function http(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->withToken($this->accessToken)
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout)
            ->connectTimeout(5);
    }

    /** @param  callable(PendingRequest): Response  $call */
    private function send(callable $call, string $action): Response
    {
        try {
            $response = $call($this->http());
        } catch (ConnectionException) {
            Log::warning("Mercado Pago: sem conexão ao {$action}.");

            throw new PaymentException('O Mercado Pago não respondeu. Tente novamente em instantes.');
        }

        if ($response->successful()) {
            return $response;
        }

        // Nunca registrar o token; a mensagem do Mercado Pago ajuda a diagnosticar (ex.: chave Pix não cadastrada).
        Log::warning("Mercado Pago: erro ao {$action}.", [
            'http' => $response->status(),
            'erro' => Str::limit((string) ($response->json('errors.0.message') ?? $response->json('message') ?? ''), 200),
        ]);

        throw new PaymentException(match (true) {
            in_array($response->status(), [401, 403], true) => 'Pagamento indisponível no momento (credenciais do Mercado Pago inválidas).',
            $response->status() === 429 => 'Muitas solicitações ao Mercado Pago. Tente novamente em instantes.',
            default => 'Não foi possível gerar o Pix agora. Tente novamente em instantes.',
        });
    }

    /** @return array{0: string, 1: ?string} */
    private function splitName(string $name): array
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [$name];

        return [array_shift($parts), $parts ? implode(' ', $parts) : null];
    }

    public static function amount(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public static function toCents(mixed $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
}
