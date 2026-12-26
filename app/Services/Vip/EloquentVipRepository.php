<?php

namespace App\Services\Vip;

use App\Contracts\VipRepository;
use App\Models\VipComparisonRow;
use App\Models\VipFaq;
use App\Models\VipHighlight;
use App\Models\VipPlan;
use App\Services\Settings\StoreSettings;

class EloquentVipRepository implements VipRepository
{
    public function __construct(private StoreSettings $settings) {}

    public function plans(): array
    {
        return VipPlan::active()->ordered()->get()->map(fn (VipPlan $p) => $p->toData())->all();
    }

    /**
     * Valores convertidos para a ordem dos planos ativos (posição = coluna da tabela).
     */
    public function comparison(): array
    {
        $slugs = VipPlan::active()->ordered()->pluck('slug')->all();

        return VipComparisonRow::ordered()->get()->map(fn (VipComparisonRow $row) => [
            'label' => $row->label,
            'values' => array_map(fn (string $slug) => $row->values[$slug] ?? false, $slugs),
        ])->all();
    }

    public function faq(): array
    {
        return VipFaq::where('is_active', true)->ordered()->get()
            ->map(fn (VipFaq $f) => ['q' => $f->question, 'a' => $f->answer])->all();
    }

    public function highlights(): array
    {
        return VipHighlight::ordered()->get()
            ->map(fn (VipHighlight $h) => ['icon' => $h->icon, 'title' => $h->title, 'text' => $h->text])->all();
    }

    public function quarterlyDiscount(): int
    {
        return max(0, min(90, (int) $this->settings->get('vip_quarterly_discount', 0)));
    }
}
