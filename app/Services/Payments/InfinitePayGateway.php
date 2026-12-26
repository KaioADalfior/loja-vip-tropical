<?php

namespace App\Services\Payments;

use App\Contracts\Integrations\Payable;
use App\Contracts\Integrations\PaymentGateway;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * InfinitePay — Checkout Integrado (https://api.checkout.infinitepay.io).
 *
 * O jogador paga com Pix ou cartão em até 12x numa página da própria InfinitePay. A loja nunca
 * recebe dados de cartão.
 *
 * Segurança:
 * - a InfinitePay não assina os webhooks: um aviso nunca vale como prova de pagamento.
 *   Todo pagamento é conferido em /payment_check com a InfiniteTag da loja;
 * - a chave de API (opcional) fica só no servidor (.env) e nunca vai para os logs;
 * - só são aceitos links de pagamento de domínios da InfinitePay.
 */
class InfinitePayGateway implements PaymentGateway
{
    public const NAME = 'infinitepay';

    public function __construct(
        private string $handle,
        private ?string $apiKey = null,
        private string $baseUrl = 'https://api.checkout.infinitepay.io',
        private int $timeout = 10,
    ) {}

    /** InfiniteTag sem "$" e sem espaços; null se for inválida. */
    public static function normalizeHandle(string $handle): ?string
    {
        $handle = ltrim(trim($handle), '$');

        return preg_match('/^[A-Za-z0-9._-]{2,60}$/', $handle) ? $handle : null;
    }

    public function isEnabled(): bool
    {
        return self::normalizeHandle($this->handle) !== null;
    }

    public function name(): string
    {
        return self::NAME;
    }

    public function createCheckout(Payable $payable, string $redirectUrl, ?string $webhookUrl): CheckoutLink
    {
        $customer = $payable->paymentCustomer();

        $body = array_filter([
            'handle' => $this->handle,
            'order_nsu' => $payable->paymentCode(),
            'redirect_url' => $redirectUrl,
            // A InfinitePay só avisa endereços HTTPS públicos (sem isso, a confirmação vem pelo retorno do jogador).
            'webhook_url' => $webhookUrl,
            // Preços em centavos (R$ 10,00 = 1000).
            'items' => array_map(fn (array $item) => [
                'description' => Str::limit($item['description'], 120, ''),
                'price' => (int) $item['price'],
                'quantity' => (int) $item['quantity'],
            ], $payable->paymentItems()),
            'customer' => array_filter([
                'name' => isset($customer['name']) ? Str::limit($customer['name'], 120, '') : null,
                'email' => $customer['email'] ?? null,
            ]),
        ], fn ($value) => $value !== null && $value !== []);

        $response = $this->send(fn (PendingRequest $http) => $http->post('/links', $body), 'criar link de pagamento');
        // A documentação não mostra o nome do campo: testes reais trazem "url"; há relatos de "checkout_url".
        $url = (string) ($response->json('url') ?? $response->json('checkout_url') ?? $response->json('link') ?? $response->json('data.url') ?? '');

        if (! self::isInfinitePayUrl($url)) {
            // Registra só os NOMES dos campos recebidos (para diagnóstico), nunca valores.
            Log::warning('InfinitePay: resposta sem link de pagamento válido.', [
                'codigo' => $payable->paymentCode(),
                'campos' => implode(', ', array_keys((array) $response->json())),
            ]);

            throw new PaymentException('Não foi possível gerar o link de pagamento agora. Tente novamente em instantes.');
        }

        return new CheckoutLink($url);
    }

    public function check(Payable $payable, string $transactionNsu, string $slug): PaymentCheck
    {
        $call = fn (PendingRequest $http) => $http->post('/payment_check', [
            'handle' => $this->handle,
            'order_nsu' => $payable->paymentCode(),
            'transaction_nsu' => $transactionNsu,
            'slug' => $slug,
        ]);

        try {
            $response = $call($this->http());
        } catch (ConnectionException) {
            Log::warning('InfinitePay: sem conexão ao conferir pagamento.');

            throw new PaymentException('A InfinitePay não respondeu. Tente novamente em instantes.');
        }

        // Dados que não conferem: a InfinitePay responde "não pago" (200 ou 4xx), não é falha dela.
        if ($response->clientError() && ! in_array($response->status(), [401, 403, 429], true)) {
            return new PaymentCheck(paid: false, amountCents: 0, paidCents: 0);
        }

        if (! $response->successful()) {
            $this->fail($response, 'conferir pagamento', 'Não foi possível conferir o pagamento agora. Tente novamente em instantes.');
        }

        $method = $response->json('capture_method');

        return new PaymentCheck(
            // "paid" só é true quando código, transação e cobrança conferem.
            paid: $response->json('success') === true && $response->json('paid') === true,
            amountCents: (int) $response->json('amount', 0),
            paidCents: (int) $response->json('paid_amount', 0),
            method: in_array($method, ['pix', 'credit_card'], true) ? $method : null,
            installments: max(1, (int) $response->json('installments', 1)),
        );
    }

    /** Link de pagamento só pode levar o jogador para a InfinitePay. */
    public static function isInfinitePayUrl(string $url): bool
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));

        return ($parts['scheme'] ?? '') === 'https'
            && preg_match('/(^|\.)infinitepay\.(io|com\.br)$/', $host) === 1
            && strlen($url) <= 500;
    }

    // ------------------------------------------------------------------ internos

    private function http(): PendingRequest
    {
        $http = Http::baseUrl($this->baseUrl)
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout)
            ->connectTimeout(5);

        return $this->apiKey ? $http->withHeaders(['X-Api-Key' => $this->apiKey]) : $http;
    }

    /** @param  callable(PendingRequest): Response  $call */
    private function send(callable $call, string $action): Response
    {
        try {
            $response = $call($this->http());
        } catch (ConnectionException) {
            Log::warning("InfinitePay: sem conexão ao {$action}.");

            throw new PaymentException('A InfinitePay não respondeu. Tente novamente em instantes.');
        }

        if (! $response->successful()) {
            $this->fail($response, $action, 'Não foi possível gerar o link de pagamento agora. Tente novamente em instantes.');
        }

        return $response;
    }

    private function fail(Response $response, string $action, string $fallback): never
    {
        $error = Str::limit((string) ($response->json('message') ?? $response->json('error') ?? ''), 200);

        // Nunca registrar a chave de API; a mensagem da InfinitePay ajuda a diagnosticar.
        Log::warning("InfinitePay: erro ao {$action}.", ['http' => $response->status(), 'erro' => $error]);

        throw new PaymentException(match (true) {
            str_contains($error, 'external_checkout_not_enabled') => 'Pagamento indisponível no momento (checkout integrado desativado na InfinitePay ou InfiniteTag incorreta).',
            in_array($response->status(), [401, 403], true) => 'Pagamento indisponível no momento (a chave de API não pertence a esta conta da InfinitePay).',
            $response->status() === 429 => 'Muitas solicitações à InfinitePay. Tente novamente em instantes.',
            default => $fallback,
        });
    }
}
