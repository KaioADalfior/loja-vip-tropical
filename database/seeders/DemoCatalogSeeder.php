<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Importa o catálogo DEMONSTRATIVO de database/data/catalog.php.
 *
 * Seguro para rodar várias vezes e em bancos já em uso:
 * - cria apenas categorias e produtos que ainda não existem (pelo slug);
 * - NÃO sobrescreve nomes, preços, textos, imagens ou webhooks editados no painel;
 * - apenas encaixa na categoria principal as subcategorias que ainda estão sem pai.
 */
class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('data/catalog.php');
        $categoryIds = [];

        // Categorias principais primeiro, depois as subcategorias (que dependem do ID do pai).
        $rows = collect($data['categories'])->values()->map(fn ($row, $i) => $row + ['_order' => $i])
            ->sortBy(fn ($row) => isset($row['parent']) ? 1 : 0);

        foreach ($rows as $row) {
            $parentId = isset($row['parent']) ? ($categoryIds[$row['parent']] ?? null) : null;

            $category = Category::firstOrCreate(['slug' => $row['slug']], [
                'parent_id' => $parentId,
                'name' => $row['name'],
                'description' => $row['description'],
                'icon' => $row['icon'],
                'sort_order' => $row['_order'],
                'is_active' => true,
            ]);

            // Banco antigo (antes das subcategorias): encaixa a categoria no pai previsto.
            if ($parentId && $category->parent_id === null && ! $category->children()->exists()) {
                $category->update(['parent_id' => $parentId]);
            }

            $categoryIds[$row['slug']] = $category->id;
        }

        foreach ($data['products'] as $index => $row) {
            if (! isset($categoryIds[$row['category']])) {
                continue;
            }

            Product::firstOrCreate(['slug' => $row['slug']], [
                'category_id' => $categoryIds[$row['category']],
                'name' => $row['name'],
                'summary' => $row['summary'],
                'description' => $row['description'],
                'price_cents' => $row['price_cents'],
                'compare_price_cents' => $row['compare_price_cents'] ?? null,
                'image' => $row['image'] ?? null,
                'badge' => $row['badge'] ?? null,
                'benefits' => $row['benefits'] ?? [],
                'details' => $row['details'] ?? [],
                'is_featured' => $row['featured'] ?? false,
                'is_active' => true,
                'sort_order' => $index,
            ]);
        }

        // Atualiza o índice de busca de todos os produtos (inclui o nome da categoria principal).
        Product::with('category.parent')->each(fn (Product $p) => $p->refreshSearchIndex()->saveQuietly());
    }
}
