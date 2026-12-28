<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Data\VipPlanData */
class VipPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'tier' => $this->tier,
            'tagline' => $this->tagline,
            'duration_days' => $this->durationDays,
            'price' => [
                // Tropical Points: 1 TPP = 100 "centavos" (R$ 1 doado). 'points' é o valor exibido na loja (90 ou 69.9).
                'points' => \App\Support\Points::value($this->priceCents),
                'cents' => $this->priceCents,
                'formatted' => $this->formattedPrice(),
                'currency' => \App\Support\Points::SYMBOL,
                'demo' => true,
            ],
            'benefits' => $this->benefits,
            'recommended' => $this->recommended,
        ];
    }
}
