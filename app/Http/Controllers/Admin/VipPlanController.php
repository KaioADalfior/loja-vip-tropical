<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VipPlanRequest;
use App\Models\VipComparisonRow;
use App\Models\VipPlan;
use App\Services\Audit\AuditLogger;
use App\Support\Points;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VipPlanController extends Controller
{
    public function index(): View
    {
        return view('admin.plans.index', ['plans' => VipPlan::ordered()->get()]);
    }

    public function create(): View
    {
        return view('admin.plans.form', ['plan' => new VipPlan(['is_active' => true, 'duration_days' => 30, 'tier' => 'silver', 'icon' => 'medal'])]);
    }

    public function store(VipPlanRequest $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] ??= (int) VipPlan::max('sort_order') + 1;

        $plan = DB::transaction(function () use ($data) {
            $plan = VipPlan::create($data);
            $this->keepSingleRecommended($plan);

            return $plan;
        });

        $audit->record('plan.created', "Plano \"{$plan->name}\" criado", $plan, ['preço' => Points::format($plan->price_cents)]);

        return redirect()->route('admin.plans.index')->with('success', "Plano \"{$plan->name}\" criado.");
    }

    public function edit(VipPlan $plan): View
    {
        return view('admin.plans.form', ['plan' => $plan]);
    }

    public function update(VipPlanRequest $request, VipPlan $plan, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] ??= $plan->sort_order;
        $oldSlug = $plan->slug;
        $plan->fill($data);
        $changes = AuditLogger::diff($plan);

        DB::transaction(function () use ($plan, $oldSlug) {
            $plan->save();
            $this->keepSingleRecommended($plan);

            // Mantém a tabela comparativa ligada ao plano quando o identificador muda.
            if ($oldSlug !== $plan->slug) {
                VipComparisonRow::all()->each(function (VipComparisonRow $row) use ($oldSlug, $plan) {
                    $values = $row->values;
                    if (array_key_exists($oldSlug, $values)) {
                        $values[$plan->slug] = $values[$oldSlug];
                        unset($values[$oldSlug]);
                        $row->update(['values' => $values]);
                    }
                });
            }
        });

        if (isset($changes['price_cents'])) {
            $audit->record('plan.price_changed', "Preço do plano \"{$plan->name}\" alterado", $plan, [
                'de' => Points::format((int) $changes['price_cents']['de']),
                'para' => Points::format((int) $changes['price_cents']['para']),
            ]);
        }

        if ($changes) {
            $audit->record('plan.updated', "Plano \"{$plan->name}\" editado", $plan, ['campos' => array_keys($changes)]);
        }

        return redirect()->route('admin.plans.index')->with('success', "Plano \"{$plan->name}\" atualizado.");
    }

    public function destroy(VipPlan $plan, AuditLogger $audit): RedirectResponse
    {
        $name = $plan->name;
        $plan->delete();
        $audit->record('plan.deleted', "Plano \"{$name}\" excluído", properties: ['plano' => $name]);

        return redirect()->route('admin.plans.index')->with('success', "Plano \"{$name}\" excluído.");
    }

    /** Apenas um plano pode ser o "Recomendado". */
    private function keepSingleRecommended(VipPlan $plan): void
    {
        if ($plan->is_recommended) {
            VipPlan::where('id', '!=', $plan->id)->where('is_recommended', true)->update(['is_recommended' => false]);
        }
    }
}
