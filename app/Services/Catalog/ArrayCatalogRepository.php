<?php

namespace App\Services\Catalog;

use App\Contracts\CatalogRepository;
use App\Data\CatalogQuery;
use App\Data\CategoryData;
use App\Data\ProductData;
use Illuminate\Support\Str;

/**
 * Catálogo demonstrativo lido de database/data/catalog.php (usado em testes).
 * A loja usa o EloquentCatalogRepository (banco de dados).
 */
class ArrayCatalogRepository implements CatalogRepository
{
    /** @var array<string, CategoryData> */
    private array $categories = [];

    /** @var array<string, list<string>> slug da principal => slugs das subcategorias */
    private array $childrenOf = [];

    /** @var list<ProductData> */
    private array $products = [];

    public function __construct(?array $data = null)
    {
        $data ??= require database_path('data/catalog.php');

        $counts = array_count_values(array_column($data['products'], 'category'));
        $rows = collect($data['categories'])->keyBy('slug');

        // Subcategorias primeiro (para somar a contagem nas principais).
        $subs = [];
        foreach ($rows as $row) {
            if (isset($row['parent']) && $rows->has($row['parent'])) {
                $parent = $rows[$row['parent']];
                $subs[$row['parent']][] = new CategoryData(
                    $row['slug'], $row['name'], $row['description'], $row['icon'],
                    $counts[$row['slug']] ?? 0, $parent['slug'], $parent['name'],
                );
                $this->childrenOf[$row['parent']][] = $row['slug'];
            }
        }

        foreach ($rows as $row) {
            if (isset($row['parent']) && $rows->has($row['parent'])) {
                continue;
            }
            $children = $subs[$row['slug']] ?? [];
            $total = ($counts[$row['slug']] ?? 0) + array_sum(array_map(fn ($c) => $c->productCount, $children));
            $this->categories[$row['slug']] = new CategoryData($row['slug'], $row['name'], $row['description'], $row['icon'], $total, children: $children);
            foreach ($children as $child) {
                $this->categories[$child->slug] = $child;
            }
        }

        foreach ($data['products'] as $row) {
            $category = $this->categories[$row['category']] ?? null;

            if (! $category) {
                continue; // produto com categoria inexistente é ignorado
            }

            $this->products[] = new ProductData(
                slug: $row['slug'],
                name: $row['name'],
                category: $category,
                summary: $row['summary'],
                description: $row['description'],
                priceCents: (int) $row['price_cents'],
                benefits: $row['benefits'] ?? [],
                details: $row['details'] ?? [],
                image: $row['image'] ?? null,
                badge: $row['badge'] ?? null,
                featured: (bool) ($row['featured'] ?? false),
                comparePriceCents: isset($row['compare_price_cents']) ? (int) $row['compare_price_cents'] : null,
            );
        }
    }

    public function categories(): array
    {
        return array_values(array_filter($this->categories, fn (CategoryData $c) => ! $c->isSubcategory()));
    }

    public function findCategory(string $slug): ?CategoryData
    {
        return $this->categories[$slug] ?? null;
    }

    public function featuredProducts(int $limit = 4): array
    {
        $featured = array_filter($this->products, fn (ProductData $p) => $p->featured);

        return array_slice(array_values($featured), 0, $limit);
    }

    public function products(?string $categorySlug = null): array
    {
        if ($categorySlug === null) {
            return $this->products;
        }

        $family = [$categorySlug, ...($this->childrenOf[$categorySlug] ?? [])];

        return array_values(array_filter(
            $this->products,
            fn (ProductData $p) => in_array($p->category->slug, $family, true),
        ));
    }

    public function findProduct(string $slug): ?ProductData
    {
        foreach ($this->products as $product) {
            if ($product->slug === $slug) {
                return $product;
            }
        }

        return null;
    }

    public function search(CatalogQuery $query): array
    {
        $results = $this->products($query->category);

        if ($query->term !== null) {
            $needles = array_filter(explode(' ', self::normalize($query->term)));

            $results = array_values(array_filter($results, function (ProductData $p) use ($needles) {
                $haystack = self::normalize(implode(' ', [
                    $p->name, $p->summary, $p->description, $p->category->name, $p->category->parentName ?? '', $p->badge ?? '', ...$p->benefits,
                ]));

                foreach ($needles as $needle) {
                    if (! str_contains($haystack, $needle)) {
                        return false;
                    }
                }

                return true;
            }));
        }

        $sorted = $results;

        match ($query->sort) {
            'menor-preco' => usort($sorted, fn ($a, $b) => $a->priceCents <=> $b->priceCents),
            'maior-preco' => usort($sorted, fn ($a, $b) => $b->priceCents <=> $a->priceCents),
            'nome' => usort($sorted, fn ($a, $b) => strcmp(self::normalize($a->name), self::normalize($b->name))),
            default => usort($sorted, fn ($a, $b) => $b->featured <=> $a->featured),
        };

        return $sorted;
    }

    public function related(ProductData $product, int $limit = 3): array
    {
        $others = array_filter($this->products, fn (ProductData $p) => $p->slug !== $product->slug);

        $same = array_filter($others, fn (ProductData $p) => $p->category->slug === $product->category->slug);
        $rest = array_filter($others, fn (ProductData $p) => $p->category->slug !== $product->category->slug && $p->featured);

        return array_slice([...array_values($same), ...array_values($rest)], 0, $limit);
    }

    /** Minúsculas e sem acentos: "Mansão" → "mansao". */
    private static function normalize(string $value): string
    {
        return Str::lower(Str::ascii($value));
    }
}
