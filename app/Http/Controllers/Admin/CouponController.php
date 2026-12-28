<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Cupons de desconto em porcentagem para os pedidos pagos com Tropical Points (somente Dono). */
class CouponController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-coupons');

        $coupons = Coupon::withUses()->latest()->get();
        $paidWithCoupon = Order::whereNotNull('coupon_id')->where('status', Order::STATUS_PAID);

        return view('admin.coupons.index', [
            'coupons' => $coupons,
            'stats' => [
                'active' => $coupons->filter(fn (Coupon $c) => $c->state() === Coupon::STATE_ACTIVE)->count(),
                'orders' => (clone $paidWithCoupon)->count(),
                'discount' => (int) (clone $paidWithCoupon)->sum('discount_cents'),
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage-coupons');

        return view('admin.coupons.form', ['coupon' => new Coupon(['is_active' => true, 'percent' => 10, 'max_uses_per_customer' => 1]), 'orders' => collect()]);
    }

    public function store(CouponRequest $request, AuditLogger $audit): RedirectResponse
    {
        $coupon = new Coupon($request->couponData());
        $coupon->created_by = $request->user('admin')?->id;
        $coupon->save();

        $audit->record('coupon.created', "Cupom {$coupon->code} criado ({$coupon->percent}%)", $coupon, $this->summary($coupon));

        return redirect()->route('admin.coupons.index')->with('success', "Cupom {$coupon->code} criado.");
    }

    public function edit(Coupon $coupon): View
    {
        Gate::authorize('manage-coupons');

        $coupon->loadCount(['orders as uses_count' => fn ($q) => $q->whereIn('status', Coupon::COUNTED_STATUSES)]);

        return view('admin.coupons.form', [
            'coupon' => $coupon,
            'orders' => $coupon->orders()->latest()->limit(15)->get(),
        ]);
    }

    public function update(CouponRequest $request, Coupon $coupon, AuditLogger $audit): RedirectResponse
    {
        $coupon->fill($request->couponData());
        $changes = AuditLogger::diff($coupon);
        $coupon->save();

        if ($changes) {
            $audit->record('coupon.updated', "Cupom {$coupon->code} editado", $coupon, ['campos' => array_keys($changes)] + $this->summary($coupon));
        }

        return redirect()->route('admin.coupons.index')->with('success', "Cupom {$coupon->code} atualizado.");
    }

    public function destroy(Request $request, Coupon $coupon, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-coupons');

        // Cupom já usado fica no histórico: desative em vez de excluir.
        if ($coupon->orders()->exists()) {
            return back()->with('error', "O cupom {$coupon->code} já foi usado em pedidos. Desative-o em vez de excluir, para manter o histórico.");
        }

        $code = $coupon->code;
        $coupon->delete();
        $audit->record('coupon.deleted', "Cupom {$code} excluído", properties: ['cupom' => $code]);

        return redirect()->route('admin.coupons.index')->with('success', "Cupom {$code} excluído.");
    }

    private function summary(Coupon $coupon): array
    {
        return array_filter([
            'desconto' => "{$coupon->percent}%",
            'ativo' => $coupon->is_active ? 'sim' : 'não',
            'validade' => $coupon->expires_at?->format('d/m/Y H:i'),
            'limite' => $coupon->max_uses,
            'por jogador' => $coupon->max_uses_per_customer,
            'compra mínima' => $coupon->formattedMinOrder(),
        ], fn ($v) => $v !== null);
    }
}
