<?php

namespace App\Data;

use App\Support\Points;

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
        return Points::format($this->priceCents);
    }

    /**
     * Preço total de 3 períodos com desconto, arredondado PARA BAIXO até um ponto inteiro
     * (o desconto real nunca é menor que o anunciado).
     */
    public function quarterlyPriceCents(int $discountPercent): int
    {
        $raw = intdiv($this->priceCents * 3 * (100 - $discountPercent), 100);

        return max(Points::CENTS, Points::floor($raw));
    }

    /** Valor por mês no trimestral (arredondado para baixo, em pontos inteiros). */
    public function quarterlyMonthlyCents(int $discountPercent): int
    {
        return Points::floor(intdiv($this->quarterlyPriceCents($discountPercent), 3));
    }

    public function durationLabel(): string
    {
        return $this->durationDays.' dias';
    }

    public function formattedQuarterlyPrice(int $discountPercent): string
    {
        return Points::format($this->quarterlyPriceCents($discountPercent));
    }
}
