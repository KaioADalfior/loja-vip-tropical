<?php

namespace App\Services\Vip;

use App\Contracts\VipRepository;
use App\Data\VipPlanData;

/**
 * Planos VIP demonstrativos lidos de database/data/vip.php.
 */
class ArrayVipRepository implements VipRepository
{
    private array $data;

    public function __construct(?array $data = null)
    {
        $this->data = $data ?? require database_path('data/vip.php');
    }

    public function plans(): array
    {
        return array_map(fn (array $row) => new VipPlanData(
            slug: $row['slug'],
            name: $row['name'],
            tier: $row['tier'],
            icon: $row['icon'],
            tagline: $row['tagline'],
            priceCents: (int) $row['price_cents'],
            durationDays: (int) $row['duration_days'],
            benefits: $row['benefits'] ?? [],
            recommended: (bool) ($row['recommended'] ?? false),
        ), $this->data['plans'] ?? []);
    }

    public function comparison(): array
    {
        return $this->data['comparison'] ?? [];
    }

    public function faq(): array
    {
        return $this->data['faq'] ?? [];
    }

    public function highlights(): array
    {
        return $this->data['highlights'] ?? [];
    }

    public function quarterlyDiscount(): int
    {
        return max(0, min(90, (int) ($this->data['quarterly_discount'] ?? 0)));
    }
}
