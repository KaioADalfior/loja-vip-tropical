<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Data\ProductData */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'category' => [
                'slug' => $this->category->slug,
                'name' => $this->category->name,
                'parent' => $this->category->parentSlug
                    ? ['slug' => $this->category->parentSlug, 'name' => $this->category->parentName]
                    : null,
            ],
            'summary' => $this->summary,
            'description' => $this->description,
            'price' => [
                // Tropical Points: 1 TPP = 100 "centavos" (R$ 1 doado). 'points' é o valor inteiro exibido na loja.
                'points' => intdiv($this->priceCents, \App\Support\Points::CENTS),
                'cents' => $this->priceCents,
                'formatted' => $this->formattedPrice(),
                'currency' => \App\Support\Points::SYMBOL,
                'demo' => true,
                // Preço original "De" (null sem promoção) e percentual de desconto.
                'compare_cents' => $this->hasDiscount() ? $this->comparePriceCents : null,
                'discount_percent' => $this->discountPercent() ?: null,
            ],
            'benefits' => $this->benefits,
            'details' => $this->details,
            'image_url' => $this->imageUrl(),
            'badge' => $this->badge,
            'featured' => $this->featured,
            'url' => route('products.show', $this->slug),
        ];
    }
}
