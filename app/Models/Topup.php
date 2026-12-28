<?php

namespace App\Models;

use App\Contracts\Integrations\Payable;
use App\Support\Money;
use App\Support\Points;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Doação paga pela InfinitePay (Pix ou cartão): o valor em reais vira Tropical Points (R$ 1 = 1 TPP) + bônus. */
class Topup extends Model implements Payable
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_CANCELED = 'canceled';

    public const STATUSES = [
        self::STATUS_PENDING => 'Aguardando pagamento',
        self::STATUS_PAID => 'Paga',
        self::STATUS_CANCELED => 'Cancelada',
    ];

    protected $fillable = ['code', 'customer_id', 'amount_cents', 'bonus_cents', 'status', 'ip_address'];

    protected $hidden = ['payment_url', 'payment_receipt_url', 'ip_address'];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'bonus_cents' => 'integer',
            'payment_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** Código curto e difícil de adivinhar, sem letras ambíguas (0/O, 1/I). */
    public static function newCode(): string
    {
        do {
            $code = 'REC-'.collect(range(1, 6))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function creditCents(): int
    {
        return $this->amount_cents + $this->bonus_cents;
    }

    public function formattedAmount(): string
    {
        return Money::brl($this->amount_cents);
    }

    public function formattedBonus(): string
    {
        return Points::format($this->bonus_cents);
    }

    public function formattedCredit(): string
    {
        return Points::format($this->creditCents());
    }

    /** Link de pagamento gerado e ainda dentro do prazo. */
    public function hasPaymentLink(): bool
    {
        return $this->isPending() && filled($this->payment_url) && ! $this->payment_expires_at?->isPast();
    }

    public function paymentMethodLabel(): ?string
    {
        return match ($this->payment_method) {
            'pix' => 'Pix',
            'credit_card' => 'Cartão de crédito',
            default => null,
        };
    }

    // ---------------------------------------------------------- Payable (InfinitePay)

    public function paymentCode(): string
    {
        return $this->code;
    }

    public function paymentItems(): array
    {
        return [[
            // Aparece na página de pagamento da InfinitePay. Ex.: "Doação TROPICAL — 29 TPP".
            'description' => 'Doação '.config('store.short_name', 'TROPICAL').' — '.$this->formattedCredit(),
            'price' => $this->amount_cents,
            'quantity' => 1,
        ]];
    }

    public function paymentTotalCents(): int
    {
        return $this->amount_cents;
    }

    public function paymentCustomer(): array
    {
        $customer = $this->customer;

        return array_filter(['name' => $customer?->name ?: $customer?->displayName(), 'email' => $customer?->email]);
    }
}
