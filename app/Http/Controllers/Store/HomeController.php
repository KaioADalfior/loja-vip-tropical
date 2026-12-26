<?php

namespace App\Http\Controllers\Store;

use App\Contracts\BannerRepository;
use App\Contracts\CatalogRepository;
use App\Contracts\VipRepository;
use App\Data\ProductData;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Produtos exibidos por categoria na vitrine da página inicial (o restante fica em "Ver todos"). */
    public const PER_TAB = 10;

    public function __invoke(CatalogRepository $catalog, VipRepository $vip, BannerRepository $banners): View
    {
        $categories = $catalog->categories();
        $products = $catalog->products();

        return view('store.home', [
            'banner' => $banners->hero(),
            'categories' => $categories,
            // Destaques saem da mesma lista de produtos (evita outra consulta ao banco).
            'tabs' => $this->tabs($categories, $products, array_slice(array_values(array_filter($products, fn (ProductData $p) => $p->featured)), 0, self::PER_TAB)),
            'plans' => $vip->plans(),
            'faq' => array_slice($vip->faq(), 0, 4),
        ]);
    }

    /**
     * Vitrine: "Destaques" + uma aba por categoria e subcategoria, montadas com uma única consulta de produtos.
     *
     * @param  list<\App\Data\CategoryData>  $categories
     * @param  list<ProductData>  $products
     * @param  list<ProductData>  $featured
     * @return list<array{slug: string, title: string, products: list<ProductData>, total: int, url: string}>
     */
    private function tabs(array $categories, array $products, array $featured): array
    {
        $tabs = [];

        if ($featured) {
            $tabs[] = ['slug' => 'destaques', 'title' => 'Destaques', 'products' => $featured, 'total' => count($featured), 'url' => route('products.index')];
        }

        $add = function (string $slug, string $title, callable $filter) use (&$tabs, $products) {
            $items = array_values(array_filter($products, $filter));
            $tabs[] = [
                'slug' => $slug,
                'title' => $title,
                'products' => array_slice($items, 0, self::PER_TAB),
                'total' => count($items),
                'url' => route('products.index', ['categoria' => $slug]),
            ];
        };

        foreach ($categories as $category) {
            $add($category->slug, $category->name, fn (ProductData $p) => $p->category->slug === $category->slug || $p->category->parentSlug === $category->slug);

            foreach ($category->children as $child) {
                $add($child->slug, $child->fullName(), fn (ProductData $p) => $p->category->slug === $child->slug);
            }
        }

        return $tabs;
    }
}
