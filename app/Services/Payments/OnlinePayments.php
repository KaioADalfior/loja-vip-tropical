<?php

namespace App\Services\Payments;

use App\Contracts\Integrations\PaymentGateway;
use App\Models\Customer;
use App\Models\Topup;
use App\Models\WalletTransaction;
use App\Services\Audit\AuditLogger;
use App\Services\Discord\TopupNotifier;
use App\Services\Wallet\CreditSettings;
use App\Services\Wallet\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Doações pela InfinitePay (viram Tropical Points): criar a doação com o link de pagamento e, quando o
 * pagamento chega, conferir na API e creditar o saldo (valor + bônus) UMA única vez.
 *
 * O retorno do jogador e o aviso (webhook) da InfinitePay só trazem os identificadores da
 * transação: o pagamento é SEMPRE conferido na API antes de qualquer crédito.
 */
class OnlinePayments
{
    public function __construct(
        private PaymentGateway $gateway,
        private Wallet $wallet,
        private CreditSettings $credits,
        private AuditLogger $audit,
        private TopupNotifier $notifier,
    ) {}

    public function enabled(): bool
    {
        return $this->gateway->isEnabled();
    }

    /**
     * Cria a recarga e o link de pagamento. Se a InfinitePay falhar, a recarga fica salva com o
     * erro e o jogador pode gerar o link de novo.
     *
     * @throws InvalidArgumentException valor fora do mínimo/máximo
     */
    public function createTopup(Customer $customer, int $cents, ?string $ip): Topup
    {
        // Doações só em reais inteiros (1 R$ = 1 Tropical Point).
        if ($cents < $this->credits->min() || $cents > $this->credits->max() || ! \App\Support\Points::isWhole($cents)) {
            throw new InvalidArgumentException('Valor de doação fora do permitido.');
        }

        $topup = Topup::create([
            'code' => Topup::newCode(),
            'customer_id' => $customer->id,
            'amount_cents' => $cents,
            'bonus_cents' => $this->credits->bonusFor($cents), // fica fixo mesmo se as faixas mudarem depois
            'status' => Topup::STATUS_PENDING,
            'ip_address' => $ip,
        ]);

        $this->generate($topup);

        return $topup;
    }

    /** Gera (ou gera de novo) o link de pagamento. Em caso de falha, o erro fica salvo na recarga. */
    public function generate(Topup $topup): bool
    {
        if (! $topup->isPending() || ! $this->gateway->isEnabled()) {
            return false;
        }

        try {
            $link = $this->gateway->createCheckout($topup, $this->returnUrl($topup), $this->webhookUrl($topup));
        } catch (PaymentException $e) {
            $topup->forceFill(['payment_error' => mb_substr($e->getMessage(), 0, 255)])->save();

            return false;
        }

        $hours = max(1, (int) config('services.infinitepay.expiration_hours', 24));

        $topup->forceFill([
            'payment_provider' => $this->gateway->name(),
            'payment_url' => $link->url,
            'payment_expires_at' => $topup->payment_expires_at ?? now()->addHours($hours),
            'payment_error' => null,
        ])->save();

        return true;
    }

    /**
     * Confere a transação na API e, se pagou esta recarga, credita o saldo.
     *
     * @return bool true se o saldo foi creditado agora
     *
     * @throws PaymentException quando o provedor não responde (tente de novo mais tarde)
     */
    public function confirm(Topup $topup, string $transactionNsu, string $slug, ?string $receiptUrl = null): bool
    {
        if (! self::validId($transactionNsu) || ! self::validId($slug) || $topup->payment_provider !== $this->gateway->name() || $topup->isPaid()) {
            return false;
        }

        // Guarda os identificadores: se a API estiver fora do ar, o painel e o comando agendado
        // conseguem conferir depois.
        if ($topup->isPending()) {
            $topup->forceFill(['payment_nsu' => $transactionNsu, 'payment_ref' => $slug])->save();
        }

        $check = $this->gateway->check($topup, $transactionNsu, $slug);

        if (! $check->paid) {
            Log::info('InfinitePay: transação informada não confere com a doação.', ['doacao' => $topup->code]);

            return false;
        }

        // "amount" é o valor cobrado; o pago pode ser maior (juros do cartão pagos pelo comprador).
        if ($check->amountCents < $topup->amount_cents) {
            $this->audit->record('topup.payment_mismatch', "Doação {$topup->code} paga com valor menor que o esperado", $topup, [
                'doação' => $topup->code, 'pago' => $check->amountCents / 100, 'esperado' => $topup->amount_cents / 100,
            ]);

            return false;
        }

        $receipt = $receiptUrl !== null && InfinitePayGateway::isInfinitePayUrl($receiptUrl) ? $receiptUrl : null;

        if ($topup->status === Topup::STATUS_CANCELED) {
            // O link continuou válido depois do prazo: a equipe decide se credita ou estorna.
            $topup->forceFill(['payment_nsu' => $transactionNsu, 'payment_method' => $check->method, 'payment_receipt_url' => $receipt ?? $topup->payment_receipt_url])->save();
            $this->audit->record('topup.paid_after_cancel', "Pagamento recebido para a doação cancelada {$topup->code}: verifique e credite ou estorne", $topup, [
                'doação' => $topup->code, 'valor' => $topup->formattedAmount(),
            ]);

            return false;
        }

        $credited = DB::transaction(function () use ($topup, $transactionNsu, $slug, $check, $receipt) {
            // Trava a recarga: dois avisos ao mesmo tempo creditam uma única vez.
            $fresh = Topup::whereKey($topup->id)->lockForUpdate()->first();

            if (! $fresh || ! $fresh->isPending()) {
                return false;
            }

            $fresh->forceFill([
                'status' => Topup::STATUS_PAID,
                'paid_at' => now(),
                'payment_nsu' => $transactionNsu,
                'payment_ref' => $slug,
                'payment_method' => $check->method,
                'payment_receipt_url' => $receipt ?? $fresh->payment_receipt_url,
            ])->save();

            $customer = $fresh->customer;
            $this->wallet->credit($customer, $fresh->amount_cents, WalletTransaction::TOPUP, "Doação {$fresh->code}", topup: $fresh);

            if ($fresh->bonus_cents > 0) {
                $this->wallet->credit($customer, $fresh->bonus_cents, WalletTransaction::BONUS, "Bônus da doação {$fresh->code}", topup: $fresh);
            }

            return true;
        });

        if ($credited) {
            $topup->refresh();
            $this->notifier->notify($topup);
        }

        return $credited;
    }

    /** Cancela recargas não pagas dentro do prazo. */
    public function cancel(Topup $topup): bool
    {
        return (bool) Topup::whereKey($topup->id)->where('status', Topup::STATUS_PENDING)
            ->update(['status' => Topup::STATUS_CANCELED, 'canceled_at' => now(), 'updated_at' => now()]);
    }

    /**
     * Endereço do aviso de pagamento, com uma assinatura própria da recarga. Precisa ser HTTPS e
     * público: usa INFINITEPAY_PUBLIC_URL (ex.: túnel no computador local) ou o endereço da loja.
     * Sem HTTPS, devolve null e a confirmação acontece quando o jogador volta para a loja.
     */
    public function webhookUrl(Topup $topup): ?string
    {
        $path = route('webhooks.infinitepay', ['code' => $topup->code, 'token' => self::token($topup->code)], absolute: false);
        $base = rtrim((string) (config('services.infinitepay.public_url') ?: config('app.url')), '/');
        $url = $base.$path;

        return str_starts_with($url, 'https://') ? $url : null;
    }

    /** A InfinitePay consegue avisar os pagamentos (endereço público HTTPS configurado)? */
    public function hasPublicWebhook(): bool
    {
        return str_starts_with((string) (config('services.infinitepay.public_url') ?: config('app.url')), 'https://');
    }

    /** Para onde o jogador volta depois de pagar. */
    public function returnUrl(Topup $topup): string
    {
        return route('topups.return', ['code' => $topup->code, 'token' => self::token($topup->code)]);
    }

    /**
     * A InfinitePay não assina os avisos. Cada recarga recebe um endereço com uma assinatura
     * (HMAC com a APP_KEY): avisos para endereços inventados são recusados sem consultar a API.
     */
    public static function token(string $code): string
    {
        return substr(hash_hmac('sha256', 'infinitepay|'.$code, (string) config('app.key')), 0, 40);
    }

    public static function validToken(string $code, string $token): bool
    {
        return hash_equals(self::token($code), $token);
    }

    public static function validId(?string $value): bool
    {
        return is_string($value) && preg_match('/^[A-Za-z0-9_-]{1,120}$/', $value) === 1;
    }
}
