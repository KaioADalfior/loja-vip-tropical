<?php

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Services\Settings\StoreSettings;
use App\Support\TropicalText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ajustes da identidade TROPICAL:
 * - "Los Santos" passa a ser "Tropical" nos textos da loja (banner, configurações e catálogo);
 * - novo texto do rodapé ("Conheça a nossa loja! ...").
 * Pode rodar em qualquer banco: só altera o que ainda menciona "Los Santos".
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('settings')->updateOrInsert(
            ['key' => 'short_description'],
            ['value' => config('store.short_description'), 'updated_at' => $now, 'created_at' => $now],
        );

        foreach (['hero_tagline', 'hero_subtitle'] as $key) {
            $value = DB::table('settings')->where('key', $key)->value('value');
            if (is_string($value) && str_contains($value, 'Los Santos')) {
                DB::table('settings')->where('key', $key)->update(['value' => TropicalText::fromLosSantos($value), 'updated_at' => $now]);
            }
        }

        $fix = fn ($v) => is_string($v) ? TropicalText::fromLosSantos($v) : $v;

        foreach (Banner::query()->get() as $banner) {
            $banner->title = $fix($banner->title);
            $banner->subtitle = $fix($banner->subtitle);
            $banner->isDirty() && $banner->save();
        }

        foreach (Category::query()->get() as $category) {
            $category->name = $fix($category->name);
            $category->description = $fix($category->description);
            $category->isDirty() && $category->save();
        }

        foreach (Product::query()->get() as $product) {
            foreach (['name', 'summary', 'description'] as $field) {
                $product->{$field} = $fix($product->{$field});
            }
            $product->benefits = $product->benefits === null ? null : array_map($fix, $product->benefits);
            $product->details = $product->details === null ? null : array_map($fix, $product->details);
            $product->isDirty() && $product->save(); // recalcula o índice de busca
        }

        app(StoreSettings::class)->flush();
    }

    public function down(): void
    {
        // Ajuste de textos: sem volta automática.
    }
};
