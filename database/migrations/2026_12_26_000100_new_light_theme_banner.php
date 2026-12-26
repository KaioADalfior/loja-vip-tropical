<?php

use App\Models\Banner;
use Illuminate\Database\Migrations\Migration;

/**
 * Novo visual claro (areia e oceano): o banner padrão passa a ser a ilustração de praia.
 * Só troca banners que ainda usam a arte padrão anterior; imagens enviadas pelo painel ficam como estão.
 */
return new class extends Migration
{
    public function up(): void
    {
        Banner::query()->where('image', 'images/banners/hero-tropical-2560.webp')->each(function (Banner $banner) {
            $banner->update([
                'image' => 'images/banners/hero-praia-2560.webp',
                'image_small' => 'images/banners/hero-praia-1440.webp',
                'image_fallback' => 'images/banners/hero-praia-1440.jpg',
            ]);
        });
    }

    public function down(): void
    {
        Banner::query()->where('image', 'images/banners/hero-praia-2560.webp')->each(function (Banner $banner) {
            $banner->update([
                'image' => 'images/banners/hero-tropical-2560.webp',
                'image_small' => 'images/banners/hero-tropical-1440.webp',
                'image_fallback' => 'images/banners/hero-tropical-1440.jpg',
            ]);
        });
    }
};
