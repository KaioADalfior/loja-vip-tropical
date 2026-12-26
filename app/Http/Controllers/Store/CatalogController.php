<?php

namespace App\Http\Controllers\Store;

use App\Contracts\CatalogRepository;
use App\Data\CatalogQuery;
use App\Services\Catalog\CatalogSearch;
use App\Http\Controllers\Controller;
use App\Services\Analytics\ProductViewTracker;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public const PER_PAGE = CatalogSearch::PER_PAGE;

    /**
     * Catálogo com filtro por categoria, busca, ordenação e paginação.
     * A página carrega já filtrada (funciona sem JavaScript); o componente Livewire
     * ProductCatalog atualiza os resultados sem recarregar.
     */
    public function index(Request $request, CatalogSearch $search): View
    {
        return view('store.catalog.index', $search->run(CatalogQuery::fromRequest($request), (int) $request->query('pagina', 1)));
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
