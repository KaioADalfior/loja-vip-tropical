<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\CatalogRepository;
use App\Data\CatalogQuery;
use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * API pública SOMENTE LEITURA do catálogo (versão 1).
 * Preparada para integrações futuras (ex.: consulta pelo servidor FiveM).
 */
class CatalogApiController extends Controller
{
    public const PER_PAGE = 24;

    public function categories(CatalogRepository $catalog): AnonymousResourceCollection
    {
        return CategoryResource::collection($catalog->categories())
            ->additional(['meta' => ['demo' => true]]);
    }

    public function products(Request $request, CatalogRepository $catalog): JsonResponse
    {
        $query = CatalogQuery::fromRequest($request);
        $results = $catalog->search($query);

        $page = max(1, (int) $request->query('pagina', 1));
        $items = array_slice($results, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

        return response()->json([
            'data' => ProductResource::collection($items)->resolve($request),
            'meta' => [
                'demo' => true,
                'total' => count($results),
                'page' => $page,
                'per_page' => self::PER_PAGE,
                'last_page' => max(1, (int) ceil(count($results) / self::PER_PAGE)),
                'filters' => $query->toQuery(),
            ],
        ]);
    }

    public function product(CatalogRepository $catalog, string $slug): ProductResource|JsonResponse
    {
        $product = $catalog->findProduct($slug);

        if (! $product) {
            return response()->json(['message' => 'Produto não encontrado.'], 404);
        }

        return (new ProductResource($product))->additional(['meta' => ['demo' => true]]);
    }
}
