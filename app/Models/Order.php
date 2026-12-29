<?php

namespace App\Models;

use App\Support\Cpf;
use App\Support\Mask;
use App\Support\Points;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    public const STATUS_PENDING = 'pending_payment';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELED = 'canceled';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUSES = [
        self::STATUS_PENDING => 'Aguardando pagamento',
        self::STATUS_PAID => 'Pago',
        self::STATUS_CANCELED => 'Cancelado',
        self::STATUS_REFUNDED => 'Estornado em TPP',
    ];

    /** Pedidos pagos com o saldo de Tropical Points. */
    public const PROVIDER_CREDITS = 'creditos';

    protected $fillable = [
        'customer_id', 'code', 'status', 'customer_name', 'customer_cpf', 'cpf_last_digits', 'discord_id', 'character_id',
        'customer_email', 'customer_phone', 'subtotal_cents', 'discount_cents', 'coupon_id', 'coupon_code', 'coupon_percent',
        'total_cents', 'ip_address', 'consented_at',
        'payment_provider', 'payment_ref', 'paid_at', 'canceled_at',
        'payment_url', 'payment_expires_at', 'payment_nsu', 'payment_method', 'payment_receipt_url', 'payment_error',
    ];

    /** Dados pessoais nunca saem em JSON/serialização. */
    protected $hidden = ['customer_cpf', 'customer_email', 'customer_phone', 'ip_address', 'payment_url', 'payment_receipt_url'];

    protected function casts(): array
    {
        return [
            'customer_cpf' => 'encrypted',
            'customer_email' => 'encrypted',
            'customer_phone' => 'encrypted',
            'subtotal_cents' => 'integer',
            'discount_cents' => 'integer',
            'coupon_percent' => 'integer',
            'total_cents' => 'integer',
            'consented_at' => 'datetime',
            'paid_at' => 'datetime',
            'canceled_at' => 'datetime',
            'payment_expires_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Entregas no servidor FiveM (uma por item com código de entrega). */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    /** Envios ao Discord (realizado, cancelado, pago). */
    public function notifications(): HasMany
    {
        return $this->hasMany(OrderNotification::class);
    }

    /** Código curto e difícil de adivinhar, sem letras ambíguas (0/O, 1/I). */
    public static function newCode(): string
    {
        do {
            $code = 'DTR-'.collect(range(1, 6))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** Link de pagamento gerado e ainda dentro do prazo. */
    public function hasPaymentLink(): bool
    {
        return $this->isPending() && filled($this->payment_url) && ! $this->payment_expires_at?->isPast();
    }

    /** "Pix" ou "Cartão de crédito", quando o provedor informou. */
    public function paymentMethodLabel(): ?string
    {
        return match ($this->payment_method) {
            'pix' => 'Pix',
            'credit_card' => 'Cartão de crédito',
            default => null,
        };
    }

    /** Nome do provedor para exibição. */
    public function paymentProviderLabel(): ?string
    {
        return match ($this->payment_provider) {
            null, '' => null,
            'infinitepay' => 'InfinitePay',
            self::PROVIDER_CREDITS => 'Tropical Points',
            'mercadopago' => 'Mercado Pago',
            default => $this->payment_provider,
        };
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function formattedTotal(): string
    {
        return Points::format($this->total_cents);
    }

    /** Pedido com cupom de desconto. */
    public function hasDiscount(): bool
    {
        return $this->discount_cents > 0 && $this->coupon_code !== null;
    }

    /** Valor dos itens antes do desconto (pedidos antigos: igual ao total). */
    public function formattedSubtotal(): string
    {
        return Points::format($this->subtotal_cents ?? $this->total_cents);
    }

    public function formattedDiscount(): string
    {
        return Points::format($this->discount_cents);
    }

    /** Ex.: "TROPICAL10 (10%)". */
    public function couponLabel(): ?string
    {
        return $this->coupon_code ? "{$this->coupon_code} ({$this->coupon_percent}%)" : null;
    }

    public function maskedCpf(): string
    {
        return Cpf::mask($this->customer_cpf);
    }

    public function formattedCpf(): string
    {
        return Cpf::format($this->customer_cpf);
    }

    public function maskedEmail(): ?string
    {
        return Mask::email($this->customer_email);
    }

    public function maskedPhone(): ?string
    {
        return Mask::phone($this->customer_phone);
    }

    public function firstName(): string
    {
        return Str::before($this->customer_name, ' ');
    }
}
