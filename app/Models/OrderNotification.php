<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Situação do envio de um evento de pedido ao Discord. */
class OrderNotification extends Model
{
    public const STATUS = [
        'pending' => 'Enviando',
        'sent' => 'Enviado',
        'failed' => 'Falhou',
        'skipped' => 'Não enviado',
    ];

    protected $fillable = ['order_id', 'event', 'status', 'error', 'actor', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
