<?php

namespace App\Services\Catalog;

use App\Contracts\CatalogRepository;
use App\Data\CatalogQuery;
use App\Data\CategoryData;
use App\Data\ProductData;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/**
 * Catálogo lido do banco de dados.
 * Só exibe produtos ativos de categorias visíveis (ativas e com a categoria-pai ativa).
 * Filtrar por uma categoria principal inclui os produtos das suas subcategorias.
 */
class EloquentCatalogRepository implements CatalogRepository
{
    /** @var array<string, list<int>> cache por requisição: slug => IDs da família */
    private array $familyCache = [];

    /** Categorias principais, cada uma com suas subcategorias e a contagem total de produtos. */
    public function categories(): array
    {
        $activeProducts = fn (Builder $q) => $q->where('is_active', true);

        return Category::active()->topLevel()->ordered()
            ->withCount(['products as active_products_count' => $activeProducts])
            ->with(['children' => fn ($q) => $q->active()->ordered()->withCount(['products as active_products_count' => $activeProducts])])
            ->get()
            ->map(function (Category $category) {
                $children = $category->children->map(fn (Category $c) => $c->setRelation('parent', $category)->toData())->all();
                $total = (int) $category->active_products_count + array_sum(array_map(fn (CategoryData $c) => $c->productCount, $children));

                return $category->toData($total, $children);
            })
            ->all();
    }

    public function findCategory(string $slug): ?CategoryData
    {
        $category = Category::visible()->where('slug', $slug)->with('parent')->first();

        if (! $category) {
            return null;
        }

        if ($category->isSubcategory()) {
            $count = $category->products()->where('is_active', true)->count();

            return $category->toData($count);
        }

        // Categoria principal: devolve com as subcategorias e o total da família.
        return collect($this->categories())->firstWhere('slug', $slug);
    }

    public function featuredProducts(int $limit = 4): array
    {
        return $this->map($this->base()->where('is_featured', true)->ordered()->limit($limit));
    }

    public function products(?string $categorySlug = null): array
    {
        $query = $this->base()->ordered();

        if ($categorySlug !== null) {
            $this->whereInCategoryFamily($query, $categorySlug);
        }

        return $this->map($query);
    }

    public function findProduct(string $slug): ?ProductData
    {
        return $this->base()->where('slug', $slug)->first()?->toData();
    }

    public function search(CatalogQuery $query): array
    {
        $builder = $this->base();

        if ($query->category !== null) {
            $this->whereInCategoryFamily($builder, $query->category);
        }

        if ($query->term !== null) {
            // Remove curingas do LIKE; o índice já está normalizado (sem acentos, minúsculo).
            $needles = array_filter(explode(' ', str_replace(['%', '_', '\\'], ' ', Product::normalizeForSearch($query->term))));

            if ($needles === []) {
                return []; // termo composto só por símbolos: nenhum resultado
            }

            foreach ($needles as $needle) {
                $builder->where('search_index', 'like', '%'.$needle.'%');
            }
        }

        match ($query->sort) {
            'menor-preco' => $builder->orderBy('price_cents')->orderBy('id'),
            'maior-preco' => $builder->orderByDesc('price_cents')->orderBy('id'),
            'nome' => $builder->orderBy('name'),
            default => $builder->orderByDesc('is_featured')->ordered(),
        };

        return $this->map($builder);
    }

    /**
     * Relacionados: mesma subcategoria → mesma categoria principal → destaques.
     */
    public function related(ProductData $product, int $limit = 3): array
    {
        $results = [];
        $exclude = [$product->slug];

        $steps = [
            fn (Builder $q) => $this->whereInCategoryFamily($q, $product->category->slug),
        ];

        if ($product->category->parentSlug) {
            $steps[] = fn (Builder $q) => $this->whereInCategoryFamily($q, $product->category->parentSlug);
        }

        $steps[] = fn (Builder $q) => $q->where('is_featured', true);

        foreach ($steps as $step) {
            if (count($results) >= $limit) {
                break;
            }

            $query = $this->base()->whereNotIn('slug', $exclude)->ordered()->limit($limit - count($results));
            $step($query);

            foreach ($this->map($query) as $item) {
                $results[] = $item;
                $exclude[] = $item->slug;
            }
        }

        return $results;
    }

    /** Filtra pela categoria e, se ela for principal, também pelas suas subcategorias. */
    private function whereInCategoryFamily(Builder $query, string $slug): void
    {
        $this->familyCache[$slug] ??= Category::where('slug', $slug)->first()?->familyIds() ?? [0];

        $query->whereIn('category_id', $this->familyCache[$slug]);
    }

    private function base(): Builder
    {
        return Product::query()->active()->with('category.parent');
    }

    /** @return list<ProductData> */
    private function map(Builder $query): array
    {
        return $query->get()->map(fn (Product $p) => $p->toData())->all();
    }
}
