<?php

namespace App\Models;

use App\Support\Points;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'category_id', 'product_name', 'category_name', 'unit_price_cents', 'quantity', 'total_cents',
    ];

    protected function casts(): array
    {
        return ['unit_price_cents' => 'integer', 'quantity' => 'integer', 'total_cents' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function formattedUnitPrice(): string
    {
        return Points::format($this->unit_price_cents);
    }

    public function formattedTotal(): string
    {
        return Points::format($this->total_cents);
    }
}
