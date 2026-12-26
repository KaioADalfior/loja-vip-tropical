<?php

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Services\Settings\StoreSettings;
use App\Support\TropicalText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nova identidade: DETROIT ROLEPLAY → TROPICAL ROLEPLAY.
 *
 * Atualiza os DADOS já existentes no banco (nome da loja, logo, banner padrão e textos do
 * catálogo demonstrativo). Não altera a estrutura das tabelas nem os endereços (slugs).
 * Textos personalizados no painel só têm a palavra "Detroit" trocada por "Tropical".
 */
return new class extends Migration
{
    private const OLD_DEFAULTS = [
        'short_description' => 'Servidor de GTA V Roleplay na plataforma FiveM. Viva a sua história nas ruas de Detroit.',
        'hero_tagline' => 'A cidade não dorme. Seu nome também não precisa.',
        'hero_subtitle' => 'VIPs, veículos, propriedades e personalização para quem quer deixar marca nas ruas de Detroit.',
    ];

    public function up(): void
    {
        $this->settings();
        $this->banners();
        $this->catalog();

        app(StoreSettings::class)->flush();
    }

    public function down(): void
    {
        // Troca de identidade: não há volta automática (os textos antigos não são guardados).
    }

    private function settings(): void
    {
        $now = now();
        $current = DB::table('settings')->pluck('value', 'key');

        // Nome: o banco tem prioridade sobre o .env, então grava o novo nome.
        $name = (string) ($current['name'] ?? '');
        if ($name === '' || stripos($name, 'detroit') !== false) {
            DB::table('settings')->updateOrInsert(['key' => 'name'], ['value' => 'TROPICAL ROLEPLAY', 'updated_at' => $now, 'created_at' => $now]);
        }

        // Logo enviada pelo painel era a antiga: volta para a logo oficial nova.
        DB::table('settings')->where('key', 'logo')->delete();

        foreach (self::OLD_DEFAULTS as $key => $old) {
            $value = $current[$key] ?? null;
            if ($value === null) {
                continue;
            }
            if ($value === $old) {
                DB::table('settings')->where('key', $key)->delete(); // passa a usar o novo padrão
            } elseif (stripos($value, 'detroit') !== false) {
                DB::table('settings')->where('key', $key)->update(['value' => $this->replaceName($value), 'updated_at' => $now]);
            }
        }
    }

    private function banners(): void
    {
        foreach (Banner::query()->get() as $banner) {
            if (str_starts_with((string) $banner->image, 'images/banners/hero-detroit')) {
                $banner->image = 'images/banners/hero-tropical-2560.webp';
                $banner->image_small = 'images/banners/hero-tropical-1440.webp';
                $banner->image_fallback = 'images/banners/hero-tropical-1440.jpg';
            }
            if ($banner->title === self::OLD_DEFAULTS['hero_tagline']) {
                $banner->title = config('store.hero_tagline');
            }
            if ($banner->subtitle === self::OLD_DEFAULTS['hero_subtitle']) {
                $banner->subtitle = config('store.hero_subtitle');
            }
            $banner->title = $this->replaceName((string) $banner->title);
            $banner->subtitle = $banner->subtitle === null ? null : $this->replaceName($banner->subtitle);

            if ($banner->isDirty()) {
                $banner->save();
            }
        }
    }

    private function catalog(): void
    {
        $map = require database_path('data/rebrand-tropical.php');
        $text = fn (?string $v) => $v === null ? null : $this->replaceName($map[$v] ?? $v);

        foreach (Category::query()->get() as $category) {
            $category->name = $text($category->name);
            $category->description = $text($category->description);
            if ($category->isDirty()) {
                $category->save();
            }
        }

        foreach (Product::query()->get() as $product) {
            foreach (['name', 'summary', 'description'] as $field) {
                $product->{$field} = $text($product->{$field});
            }
            $product->benefits = $product->benefits === null ? null : array_map(fn ($v) => is_string($v) ? $text($v) : $v, $product->benefits);
            $product->details = $product->details === null ? null : array_map(fn ($v) => is_string($v) ? $text($v) : $v, $product->details);

            if ($product->isDirty()) {
                $product->save(); // recalcula o índice de busca
            }
        }
    }

    private function replaceName(string $value): string
    {
        return (string) TropicalText::fromLosSantos(str_ireplace('DETROIT ROLEPLAY', 'TROPICAL ROLEPLAY', str_replace('Detroit', 'Los Santos', $value)));
    }
};
