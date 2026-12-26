<?php

namespace App\Services\Catalog;

use App\Contracts\CatalogRepository;
use App\Data\CatalogQuery;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Busca do catálogo (categoria, termo, ordenação e paginação).
 * Usada pela página /produtos e pelo componente Livewire que filtra sem recarregar.
 */
class CatalogSearch
{
    public const PER_PAGE = 12;

    /** @var array<string, array> Resultado por busca, para não consultar o banco duas vezes na mesma requisição. */
    private array $memo = [];

    public function __construct(private CatalogRepository $catalog) {}

    /**
     * @return array{products: LengthAwarePaginator, categories: list<\App\Data\CategoryData>, activeCategory: ?\App\Data\CategoryData, family: ?\App\Data\CategoryData, query: CatalogQuery, totalProducts: int}
     */
    public function run(CatalogQuery $query, int $page = 1): array
    {
        $key = serialize([$query->category, $query->term, $query->sort, max(1, $page)]);

        return $this->memo[$key] ??= $this->search($query, $page);
    }

    private function search(CatalogQuery $query, int $page): array
    {
        $activeCategory = $query->category ? $this->catalog->findCategory($query->category) : null;

        // Categoria inexistente na URL: ignora o filtro em vez de quebrar a página.
        if ($query->category && ! $activeCategory) {
            $query = new CatalogQuery(null, $query->term, $query->sort);
        }

        $results = $this->catalog->search($query);
        $page = max(1, $page);

        $paginator = new LengthAwarePaginator(
            items: array_slice($results, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            total: count($results),
            perPage: self::PER_PAGE,
            currentPage: $page,
            options: ['path' => route('products.index'), 'pageName' => 'pagina'],
        );
        $paginator->appends($query->toQuery());

        // Família exibida como subcategorias (da categoria principal ativa).
        $family = null;
        if ($activeCategory?->isSubcategory()) {
            $family = $this->catalog->findCategory($activeCategory->parentSlug);
        } elseif ($activeCategory?->hasChildren()) {
            $family = $activeCategory;
        }

        return [
            'products' => $paginator,
            'categories' => $this->catalog->categories(),
            'activeCategory' => $activeCategory,
            'family' => $family,
            'query' => $query,
            'totalProducts' => count($this->catalog->products()),
        ];
    }
}
