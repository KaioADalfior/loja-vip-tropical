<?php

namespace App\Services\Cart;

use App\Data\ProductData;
use App\Support\Points;

final readonly class CartLine
{
    public function __construct(
        public int $productId,
        public ProductData $product,
        public int $quantity,
    ) {}

    public function totalCents(): int
    {
        return $this->product->priceCents * $this->quantity;
    }

    public function formattedTotal(): string
    {
        return Points::format($this->totalCents());
    }
}
