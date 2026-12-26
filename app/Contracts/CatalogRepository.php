<?php

namespace App\Contracts;

use App\Data\CatalogQuery;
use App\Data\CategoryData;
use App\Data\ProductData;

/**
 * Fonte de dados do catálogo.
 *
 * Etapas 3–5: ArrayCatalogRepository (dados demonstrativos em database/data).
 * Etapa 6: EloquentCatalogRepository (banco de dados), sem alterar as views.
 */
interface CatalogRepository
{
    /** @return list<CategoryData> */
    public function categories(): array;

    public function findCategory(string $slug): ?CategoryData;

    /** @return list<ProductData> */
    public function featuredProducts(int $limit = 4): array;

    /** @return list<ProductData> */
    public function products(?string $categorySlug = null): array;

    public function findProduct(string $slug): ?ProductData;

    /**
     * Busca com filtro por categoria, termo (sem diferenciar acentos/maiúsculas) e ordenação.
     *
     * @return list<ProductData>
     */
    public function search(CatalogQuery $query): array;

    /**
     * Produtos relacionados: mesma categoria primeiro, completando com outros.
     *
     * @return list<ProductData>
     */
    public function related(ProductData $product, int $limit = 3): array;
}
