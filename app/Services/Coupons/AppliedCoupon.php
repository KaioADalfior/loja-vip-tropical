<?php

namespace App\Services\Coupons;

use App\Models\Coupon;
use App\Models\Customer;
use Illuminate\Contracts\Session\Session;

/**
 * Cupom aplicado na finalização da compra (guardado na sessão só o código).
 * É conferido de novo a cada exibição e, por fim, dentro da compra (CreditCheckout).
 */
class AppliedCoupon
{
    public const SESSION_KEY = 'checkout.coupon';

    public function __construct(private Session $session, private CouponRules $rules) {}

    public function code(): ?string
    {
        $code = $this->session->get(self::SESSION_KEY);

        return is_string($code) && $code !== '' ? $code : null;
    }

    public function put(Coupon $coupon): void
    {
        $this->session->put(self::SESSION_KEY, $coupon->code);
    }

    public function forget(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    /**
     * Cupom guardado que ainda vale para esta compra. Se deixou de valer (expirou, esgotou,
     * carrinho abaixo do mínimo...), sai da sessão e o motivo volta em $error.
     *
     * @return array{coupon: ?Coupon, error: ?string}
     */
    public function resolve(Customer $customer, int $subtotalCents): array
    {
        if (! $code = $this->code()) {
            return ['coupon' => null, 'error' => null];
        }

        try {
            return ['coupon' => $this->rules->assertUsable(Coupon::findByCode($code), $customer, $subtotalCents), 'error' => null];
        } catch (CouponException $e) {
            $this->forget();

            return ['coupon' => null, 'error' => "O cupom {$code} foi removido: {$e->getMessage()}"];
        }
    }
}
