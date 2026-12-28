<?php

namespace App\Data;

use App\Support\Points;
use Illuminate\Support\Str;

final readonly class ProductData
{
    /**
     * @param  list<string>  $benefits
     * @param  array<string, string>  $details
     */
    public function __construct(
        public string $slug,
        public string $name,
        public CategoryData $category,
        public string $summary,
        public string $description,
        public int $priceCents,
        public array $benefits = [],
        public array $details = [],
        public ?string $image = null,
        public ?string $badge = null,
        public bool $featured = false,
        public ?int $comparePriceCents = null,
    ) {}

    public function formattedPrice(): string
    {
        return Points::format($this->priceCents);
    }

    /** Há preço "De" maior que o preço atual? */
    public function hasDiscount(): bool
    {
        return $this->comparePriceCents !== null && $this->comparePriceCents > $this->priceCents;
    }

    public function formattedComparePrice(): ?string
    {
        return $this->hasDiscount() ? Points::format($this->comparePriceCents) : null;
    }

    /** Desconto arredondado para baixo, para nunca prometer mais do que o real: 149,99 → 103,99 = 30%. */
    public function discountPercent(): int
    {
        return $this->hasDiscount() ? (int) floor(($this->comparePriceCents - $this->priceCents) / $this->comparePriceCents * 100) : 0;
    }

    /**
     * Descrição com formatação simples (negrito, listas, separador). HTML digitado é removido,
     * links inseguros (javascript:, data:) e imagens externas são descartados.
     */
    public function descriptionHtml(): string
    {
        $html = Str::markdown($this->description, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 5,
        ]);

        // Sem imagens na descrição: uma imagem de outro site poderia rastrear os visitantes.
        return preg_replace('/<img\b[^>]*>/i', '', $html) ?? '';
    }

    public function imageUrl(): ?string
    {
        return $this->image ? asset($this->image) : null;
    }
}
