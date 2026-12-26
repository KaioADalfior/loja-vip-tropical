<?php

namespace App\Http\Controllers\Store;

use App\Contracts\CatalogRepository;
use App\Data\CatalogQuery;
use App\Http\Controllers\Controller;
use App\Services\Analytics\ProductViewTracker;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public const PER_PAGE = 12;

    /**
     * Catálogo com filtro por categoria, busca, ordenação e paginação.
     */
    public function index(Request $request, CatalogRepository $catalog): View
    {
        $query = CatalogQuery::fromRequest($request);
        $activeCategory = $query->category ? $catalog->findCategory($query->category) : null;

        // Categoria inexistente na URL: ignora o filtro em vez de quebrar a página.
        if ($query->category && ! $activeCategory) {
            $query = new CatalogQuery(null, $query->term, $query->sort);
        }

        $results = $catalog->search($query);

        $page = max(1, (int) $request->query('pagina', 1));
        $paginator = new LengthAwarePaginator(
            items: array_slice($results, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            total: count($results),
            perPage: self::PER_PAGE,
            currentPage: $page,
            options: ['path' => route('products.index'), 'pageName' => 'pagina'],
        );
        $paginator->appends($query->toQuery());

        // Família exibida na segunda linha de filtros (subcategorias da categoria principal ativa).
        $family = null;
        if ($activeCategory?->isSubcategory()) {
            $family = $catalog->findCategory($activeCategory->parentSlug);
        } elseif ($activeCategory?->hasChildren()) {
            $family = $activeCategory;
        }

        return view('store.catalog.index', [
            'products' => $paginator,
            'categories' => $catalog->categories(),
            'activeCategory' => $activeCategory,
            'family' => $family,
            'query' => $query,
            'totalProducts' => count($catalog->products()),
        ]);
    }

    /**
     * Página de detalhes do produto.
     */
    public function show(Request $request, CatalogRepository $catalog, ProductViewTracker $views, string $slug): View
    {
        $product = $catalog->findProduct($slug);

        abort_if($product === null, 404);

        $views->track($product->slug);

        // "Voltar ao catálogo" mantém os filtros usados, se o visitante veio do catálogo.
        $catalogUrl = route('products.index');
        $previous = url()->previous();
        $isCatalogListing = parse_url($previous, PHP_URL_HOST) === parse_url($catalogUrl, PHP_URL_HOST)
            && rtrim((string) parse_url($previous, PHP_URL_PATH), '/') === rtrim((string) parse_url($catalogUrl, PHP_URL_PATH), '/');
        $backUrl = $isCatalogListing ? $previous : $catalogUrl;

        return view('store.catalog.show', [
            'product' => $product,
            'related' => $catalog->related($product, 8),
            'backUrl' => $backUrl,
        ]);
    }
}
