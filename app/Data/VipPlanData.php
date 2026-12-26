<?php

namespace App\Data;

use App\Support\Money;

final readonly class VipPlanData
{
    /**
     * @param  list<string>  $benefits
     */
    public function __construct(
        public string $slug,
        public string $name,
        public string $tier,
        public string $icon,
        public string $tagline,
        public int $priceCents,
        public int $durationDays,
        public array $benefits,
        public bool $recommended = false,
    ) {}

    public function formattedPrice(): string
    {
        return Money::brl($this->priceCents);
    }

    /**
     * Preço total de 3 períodos com desconto, arredondado PARA BAIXO até terminar
     * em ,90 (o desconto real nunca é menor que o anunciado).
     */
    public function quarterlyPriceCents(int $discountPercent): int
    {
        $raw = intdiv($this->priceCents * 3 * (100 - $discountPercent), 100);
        $rounded = intdiv($raw, 100) * 100 + 90;

        return max(90, $rounded > $raw ? $rounded - 100 : $rounded);
    }

    public function durationLabel(): string
    {
        return $this->durationDays.' dias';
    }

    public function formattedQuarterlyPrice(int $discountPercent): string
    {
        return Money::brl($this->quarterlyPriceCents($discountPercent));
    }
}
