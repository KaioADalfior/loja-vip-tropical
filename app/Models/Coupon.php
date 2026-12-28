<?php

namespace App\Models;

use App\Support\Points;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Cupom de desconto em porcentagem, usado nos pedidos pagos com Tropical Points. */
class Coupon extends Model
{
    /** Pedidos que ocupam um uso do cupom (estornados e cancelados devolvem o uso). */
    public const COUNTED_STATUSES = [Order::STATUS_PAID, Order::STATUS_PENDING];

    public const STATE_ACTIVE = 'active';

    public const STATE_INACTIVE = 'inactive';

    public const STATE_SCHEDULED = 'scheduled';

    public const STATE_EXPIRED = 'expired';

    public const STATE_EXHAUSTED = 'exhausted';

    public const STATES = [
        self::STATE_ACTIVE => 'Ativo',
        self::STATE_INACTIVE => 'Desativado',
        self::STATE_SCHEDULED => 'Agendado',
        self::STATE_EXPIRED => 'Expirado',
        self::STATE_EXHAUSTED => 'Esgotado',
    ];

    protected $fillable = [
        'code', 'description', 'percent', 'is_active', 'starts_at', 'expires_at',
        'max_uses', 'max_uses_per_customer', 'min_order_cents',
    ];

    protected function casts(): array
    {
        return [
            'percent' => 'integer',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'max_uses' => 'integer',
            'max_uses_per_customer' => 'integer',
            'min_order_cents' => 'integer',
        ];
    }

    /** Código digitado → formato guardado (sem espaços, maiúsculas). */
    public static function normalize(?string $code): string
    {
        return mb_strtoupper(preg_replace('/\s+/', '', (string) $code));
    }

    public static function findByCode(?string $code): ?self
    {
        $code = self::normalize($code);

        return $code === '' ? null : self::where('code', $code)->first();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    /** Pedidos que contam como uso. */
    public function countedOrders(): HasMany
    {
        return $this->orders()->whereIn('status', self::COUNTED_STATUSES);
    }

    /** @param Builder<self> $query */
    public function scopeWithUses(Builder $query): void
    {
        $query->withCount(['orders as uses_count' => fn ($q) => $q->whereIn('status', self::COUNTED_STATUSES)]);
    }

    public function usesCount(): int
    {
        return (int) ($this->uses_count ?? $this->countedOrders()->count());
    }

    /** Situação atual (a ordem importa: desativado e esgotado têm prioridade). */
    public function state(): string
    {
        return match (true) {
            ! $this->is_active => self::STATE_INACTIVE,
            $this->expires_at !== null && $this->expires_at->isPast() => self::STATE_EXPIRED,
            $this->max_uses !== null && $this->usesCount() >= $this->max_uses => self::STATE_EXHAUSTED,
            $this->starts_at !== null && $this->starts_at->isFuture() => self::STATE_SCHEDULED,
            default => self::STATE_ACTIVE,
        };
    }

    public function stateLabel(): string
    {
        return self::STATES[$this->state()];
    }

    /** Desconto em pontos inteiros (arredondado para baixo, a favor da loja). */
    public function discountFor(int $subtotalCents): int
    {
        return min($subtotalCents, Points::floor(intdiv($subtotalCents * $this->percent, 100)));
    }

    public function formattedMinOrder(): ?string
    {
        return $this->min_order_cents ? Points::format($this->min_order_cents) : null;
    }
}
