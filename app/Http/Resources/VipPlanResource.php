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
                'cents' => $this->priceCents,
                'formatted' => $this->formattedPrice(),
                'currency' => 'BRL',
                'demo' => true,
            ],
            'benefits' => $this->benefits,
            'recommended' => $this->recommended,
        ];
    }
}
