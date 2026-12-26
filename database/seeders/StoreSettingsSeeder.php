<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Setting;
use App\Services\Settings\StoreSettings;
use Illuminate\Database\Seeder;

/**
 * Cria as configurações públicas e o banner inicial a partir de config/store.php.
 * Não sobrescreve valores já editados no painel.
 */
class StoreSettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (StoreSettings::EDITABLE_KEYS as $key) {
            Setting::firstOrCreate(['key' => $key], ['value' => config("store.{$key}")]);
        }

        if (Banner::count() === 0) {
            Banner::create([
                'title' => config('store.hero_tagline'),
                'subtitle' => config('store.hero_subtitle'),
                'image' => config('store.hero_image'),
                'image_small' => config('store.hero_image_small'),
                'image_fallback' => config('store.hero_image_fallback'),
                'is_active' => true,
            ]);
        }

        app(StoreSettings::class)->flush();
    }
}
