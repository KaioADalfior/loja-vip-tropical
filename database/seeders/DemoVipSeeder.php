<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\VipComparisonRow;
use App\Models\VipFaq;
use App\Models\VipHighlight;
use App\Models\VipPlan;
use Illuminate\Database\Seeder;

/**
 * Importa os planos VIP DEMONSTRATIVOS de database/data/vip.php.
 * Idempotente: planos por slug; comparativo, FAQ e destaques só são criados se estiverem vazios.
 */
class DemoVipSeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('data/vip.php');
        $slugs = [];

        foreach ($data['plans'] as $index => $row) {
            VipPlan::updateOrCreate(['slug' => $row['slug']], [
                'name' => $row['name'],
                'tier' => $row['tier'],
                'icon' => $row['icon'],
                'tagline' => $row['tagline'],
                'price_cents' => $row['price_cents'],
                'duration_days' => $row['duration_days'],
                'benefits' => $row['benefits'],
                'is_recommended' => $row['recommended'] ?? false,
                'is_active' => true,
                'sort_order' => $index,
            ]);
            $slugs[] = $row['slug'];
        }

        if (VipComparisonRow::count() === 0) {
            foreach ($data['comparison'] as $index => $row) {
                VipComparisonRow::create([
                    'label' => $row['label'],
                    // Converte a lista posicional em mapa por slug do plano.
                    'values' => array_combine($slugs, array_pad($row['values'], count($slugs), false)),
                    'sort_order' => $index,
                ]);
            }
        }

        if (VipFaq::count() === 0) {
            foreach ($data['faq'] as $index => $row) {
                VipFaq::create(['question' => $row['q'], 'answer' => $row['a'], 'sort_order' => $index]);
            }
        }

        if (VipHighlight::count() === 0) {
            foreach ($data['highlights'] as $index => $row) {
                VipHighlight::create($row + ['sort_order' => $index]);
            }
        }

        Setting::firstOrCreate(['key' => 'vip_quarterly_discount'], ['value' => (string) ($data['quarterly_discount'] ?? 0)]);
    }
}
