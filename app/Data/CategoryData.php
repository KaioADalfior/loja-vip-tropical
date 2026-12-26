<?php

namespace App\Data;

final readonly class CategoryData
{
    /**
     * @param  list<CategoryData>  $children  Subcategorias (apenas em categorias principais)
     */
    public function __construct(
        public string $slug,
        public string $name,
        public string $description,
        public string $icon,
        public int $productCount = 0,
        public ?string $parentSlug = null,
        public ?string $parentName = null,
        public array $children = [],
    ) {}

    public function isSubcategory(): bool
    {
        return $this->parentSlug !== null;
    }

    public function hasChildren(): bool
    {
        return $this->children !== [];
    }

    /** "Carros › Carros Importados" (ou apenas o nome, se for categoria principal). */
    public function fullName(): string
    {
        return $this->parentName ? "{$this->parentName} › {$this->name}" : $this->name;
    }
}
