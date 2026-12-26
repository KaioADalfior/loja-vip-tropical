<?php

namespace App\Models;

use App\Data\VipPlanData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VipPlan extends Model
{
    public const TIERS = ['silver' => 'Prata', 'gold' => 'Ouro', 'diamond' => 'Diamante'];

    protected $fillable = [
        'slug', 'name', 'tier', 'icon', 'tagline', 'price_cents', 'duration_days', 'benefits',
        'is_recommended', 'is_active', 'sort_order', 'external_ref',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'duration_days' => 'integer',
            'benefits' => 'array',
            'is_recommended' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function toData(): VipPlanData
    {
        return new VipPlanData(
            slug: $this->slug,
            name: $this->name,
            tier: $this->tier,
            icon: $this->icon,
            tagline: $this->tagline,
            priceCents: $this->price_cents,
            durationDays: $this->duration_days,
            benefits: array_values((array) ($this->benefits ?? [])),
            recommended: $this->is_recommended,
        );
    }
}
