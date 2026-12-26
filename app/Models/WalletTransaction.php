<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Lançamento no extrato de créditos. Nunca é editado nem apagado: correções viram um novo
 * lançamento (ajuste). Criado somente por App\Services\Wallet\Wallet.
 */
class WalletTransaction extends Model
{
    public const TOPUP = 'topup';
    public const BONUS = 'bonus';
    public const PURCHASE = 'purchase';
    public const REFUND = 'refund';
    public const ADJUSTMENT = 'adjustment';

    public const TYPES = [
        self::TOPUP => 'Recarga',
        self::BONUS => 'Bônus',
        self::PURCHASE => 'Compra',
        self::REFUND => 'Estorno',
        self::ADJUSTMENT => 'Ajuste da equipe',
    ];

    public const UPDATED_AT = null;

    protected $fillable = ['customer_id', 'type', 'amount_cents', 'balance_after_cents', 'description', 'topup_id', 'order_id', 'admin_id'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'balance_after_cents' => 'integer', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Lançamentos do extrato não podem ser alterados.'));
        static::deleting(fn () => throw new LogicException('Lançamentos do extrato não podem ser apagados.'));
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function topup(): BelongsTo
    {
        return $this->belongsTo(Topup::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function formattedAmount(): string
    {
        return ($this->amount_cents >= 0 ? '+ ' : '− ').Money::brl(abs($this->amount_cents));
    }
}
