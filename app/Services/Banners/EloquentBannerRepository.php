<?php

namespace App\Services\Banners;

use App\Contracts\BannerRepository;
use App\Data\BannerData;
use App\Models\Banner;
use App\Services\Settings\StoreSettings;
use Illuminate\Database\QueryException;

class EloquentBannerRepository implements BannerRepository
{
    public function __construct(private StoreSettings $settings) {}

    public function hero(): BannerData
    {
        try {
            $banner = Banner::active()->ordered()->first();
        } catch (QueryException) {
            $banner = null;
        }

        if ($banner) {
            return new BannerData($banner->title, $banner->subtitle, $banner->image, $banner->image_small, $banner->image_fallback);
        }

        // Sem banner cadastrado: usa a frase e a arte padrão.
        return new BannerData(
            title: (string) $this->settings->get('hero_tagline'),
            subtitle: $this->settings->get('hero_subtitle'),
            image: (string) config('store.hero_image'),
            imageSmall: config('store.hero_image_small'),
            imageFallback: config('store.hero_image_fallback'),
        );
    }
}
