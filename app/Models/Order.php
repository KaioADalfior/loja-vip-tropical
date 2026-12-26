<?php

namespace App\Models;

use App\Support\Cpf;
use App\Support\Mask;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    public const STATUS_PENDING = 'pending_payment';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELED = 'canceled';

    public const STATUSES = [
        self::STATUS_PENDING => 'Aguardando pagamento',
        self::STATUS_PAID => 'Pago',
        self::STATUS_CANCELED => 'Cancelado',
    ];

    protected $fillable = [
        'code', 'status', 'customer_name', 'customer_cpf', 'cpf_last_digits', 'discord_id', 'character_id',
        'customer_email', 'customer_phone', 'total_cents', 'ip_address', 'consented_at',
        'payment_provider', 'payment_ref', 'paid_at', 'canceled_at',
        'pix_qr_code', 'pix_qr_image', 'pix_ticket_url', 'pix_expires_at', 'payment_error',
    ];

    /** Dados pessoais nunca saem em JSON/serialização. */
    protected $hidden = ['customer_cpf', 'customer_email', 'customer_phone', 'ip_address', 'pix_qr_code', 'pix_qr_image'];

    protected function casts(): array
    {
        return [
            'customer_cpf' => 'encrypted',
            'customer_email' => 'encrypted',
            'customer_phone' => 'encrypted',
            'total_cents' => 'integer',
            'consented_at' => 'datetime',
            'paid_at' => 'datetime',
            'canceled_at' => 'datetime',
            'pix_expires_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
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

    /** Pix gerado e ainda dentro do prazo. */
    public function hasActivePix(): bool
    {
        return $this->isPending() && filled($this->pix_qr_code) && $this->pix_expires_at?->isFuture();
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
        return Money::brl($this->total_cents);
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
