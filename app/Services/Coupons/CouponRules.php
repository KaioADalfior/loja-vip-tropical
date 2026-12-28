<?php

namespace App\Services\Coupons;

use App\Models\Coupon;
use App\Models\Customer;
use App\Support\Points;

/** Confere se um cupom pode ser usado por um jogador numa compra. */
class CouponRules
{
    /** @throws CouponException */
    public function assertUsable(?Coupon $coupon, Customer $customer, int $subtotalCents): Coupon
    {
        if (! $coupon || ! $coupon->is_active) {
            throw new CouponException('Cupom inválido. Confira o código.');
        }

        if ($coupon->starts_at !== null && $coupon->starts_at->isFuture()) {
            throw new CouponException('Este cupom ainda não está valendo.');
        }

        if ($coupon->expires_at !== null && $coupon->expires_at->isPast()) {
            throw new CouponException('Este cupom expirou.');
        }

        if ($coupon->max_uses !== null && $coupon->countedOrders()->count() >= $coupon->max_uses) {
            throw new CouponException('Este cupom já atingiu o limite de usos.');
        }

        if ($coupon->max_uses_per_customer !== null
            && $coupon->countedOrders()->where('customer_id', $customer->id)->count() >= $coupon->max_uses_per_customer) {
            throw new CouponException($coupon->max_uses_per_customer === 1
                ? 'Você já usou este cupom.'
                : "Você já usou este cupom {$coupon->max_uses_per_customer} vezes (limite por jogador).");
        }

        if ($coupon->min_order_cents !== null && $subtotalCents < $coupon->min_order_cents) {
            throw new CouponException('Este cupom vale para compras a partir de '.Points::format($coupon->min_order_cents).'.');
        }

        return $coupon;
    }
}
