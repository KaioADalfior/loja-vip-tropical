<?php

namespace App\Models;

use App\Support\DeliveryCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Entrega de um item pago no servidor FiveM. */
class Delivery extends Model
{
    public const PENDING = 'pending';

    /** O servidor do jogo pegou a entrega e está entregando. */
    public const PROCESSING = 'processing';

    public const DELIVERED = 'delivered';

    public const FAILED = 'failed';

    public const CANCELED = 'canceled';

    public const STATUSES = [
        self::PENDING => 'Aguardando entrega',
        self::PROCESSING => 'Entregando no servidor',
        self::DELIVERED => 'Entregue no servidor',
        self::FAILED => 'Problema na entrega',
        self::CANCELED => 'Cancelada',
    ];

    protected $fillable = [
        'order_id', 'order_item_id', 'customer_id', 'discord_id', 'character_id', 'product_name', 'code', 'quantity',
        'status', 'attempts', 'last_error', 'server_note', 'delivered_at', 'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'attempts' => 'integer',
            'delivered_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::PENDING);
    }

    /** Pendentes + "entregando" sem resposta do servidor há mais que o limite (o servidor caiu no meio). */
    public function scopeAvailable(Builder $query): Builder
    {
        $stale = now()->subMinutes(max(1, (int) config('store.fivem.processing_timeout_minutes', 5)));

        return $query->where(fn (Builder $q) => $q->where('status', self::PENDING)
            ->orWhere(fn (Builder $q) => $q->where('status', self::PROCESSING)->where('updated_at', '<', $stale)));
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function description(): string
    {
        return DeliveryCode::describe($this->code, $this->quantity);
    }
}
