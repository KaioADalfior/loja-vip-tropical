<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\CheckoutRequest;
use App\Models\Coupon;
use App\Models\Order;
use App\Services\Cart\Cart;
use App\Services\Coupons\AppliedCoupon;
use App\Services\Coupons\CouponException;
use App\Services\Coupons\CouponRules;
use App\Services\Wallet\CreditCheckout;
use App\Services\Wallet\InsufficientBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/** Finalização do pedido com Tropical Points (com cupom opcional) e página do pedido. */
class CheckoutController extends Controller
{
    /** Pedidos feitos nesta sessão (pedidos antigos, de antes das contas de jogador). */
    public const SESSION_ORDERS = 'orders.placed';

    /** Tentativas de cupom inválido por jogador, a cada 10 minutos (evita "chutar" códigos). */
    public const COUPON_MAX_FAILURES = 10;

    /** Campos do formulário devolvidos à página (o jogador não perde o que digitou). */
    private const KEEP_INPUT = ['customer_name', 'customer_cpf', 'character_id', 'customer_phone', 'customer_email', 'consent'];

    public function show(Cart $cart, AppliedCoupon $applied): View|RedirectResponse
    {
        if ($cart->isEmpty()) {
            return redirect()->route('cart.show');
        }

        $customer = Auth::guard('customer')->user();
        $subtotal = $cart->totalCents();
        ['coupon' => $coupon, 'error' => $couponError] = $applied->resolve($customer, $subtotal);
        $discount = $coupon?->discountFor($subtotal) ?? 0;
        $total = $subtotal - $discount;

        return view('store.checkout', [
            'cart' => $cart,
            'customer' => $customer,
            'coupon' => $coupon,
            'couponError' => $couponError,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'missing' => max(0, $total - $customer->balance_cents),
            'needsCharacter' => $cart->needsCharacter(),
        ]);
    }

    /** Botão "Aplicar" (envia o formulário inteiro para não perder os dados digitados). */
    public function applyCoupon(Request $request, Cart $cart, AppliedCoupon $applied, CouponRules $rules): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        $back = redirect()->route('checkout.show')->withInput($request->only([...self::KEEP_INPUT, 'coupon']));
        $limiterKey = 'coupon-failures:'.$customer->id;

        if (RateLimiter::tooManyAttempts($limiterKey, self::COUPON_MAX_FAILURES)) {
            $minutes = (int) ceil(RateLimiter::availableIn($limiterKey) / 60);

            return $back->withErrors(['coupon' => "Muitas tentativas com cupom inválido. Tente de novo em {$minutes} min."], 'coupon');
        }

        $code = Coupon::normalize((string) $request->input('coupon'));

        if ($code === '' || mb_strlen($code) > 30) {
            return $back->withErrors(['coupon' => 'Digite o código do cupom.'], 'coupon');
        }

        try {
            $coupon = $rules->assertUsable(Coupon::findByCode($code), $customer, $cart->totalCents());
        } catch (CouponException $e) {
            RateLimiter::hit($limiterKey, 600);

            return $back->withErrors(['coupon' => $e->getMessage()], 'coupon');
        }

        $applied->put($coupon);

        return redirect()->route('checkout.show')
            ->withInput($request->only(self::KEEP_INPUT))
            ->with('coupon_applied', "Cupom {$coupon->code} aplicado: {$coupon->percent}% de desconto.");
    }

    public function removeCoupon(Request $request, AppliedCoupon $applied): RedirectResponse
    {
        $applied->forget();

        return redirect()->route('checkout.show')->withInput($request->only(self::KEEP_INPUT));
    }

    public function store(CheckoutRequest $request, CreditCheckout $checkout, AppliedCoupon $applied): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();

        try {
            $order = $checkout->purchase($customer, $request->profile(), $request->ip(), $applied->code());
        } catch (InsufficientBalance $e) {
            return redirect()->route('checkout.show')->withInput()->with('cart_error', $e->getMessage());
        } catch (CouponException $e) {
            // O cupom deixou de valer entre a tela e o pagamento: nada é cobrado, o jogador vê o novo total.
            $applied->forget();

            return redirect()->route('checkout.show')->withInput()
                ->withErrors(['coupon' => $e->getMessage()], 'coupon')
                ->with('cart_error', 'O cupom não pôde ser usado e foi removido. Confira o novo total antes de pagar.');
        }

        if (! $order) {
            return redirect()->route('cart.show')->with('cart_error', 'Seu carrinho está vazio ou os produtos não estão mais disponíveis.');
        }

        $applied->forget();

        $paid = $order->hasDiscount()
            ? "Pedido concluído! O pedido {$order->code} foi pago com seus Tropical Points (cupom {$order->coupon_code}: -{$order->formattedDiscount()})."
            : "Pedido concluído! O pedido {$order->code} foi pago com seus Tropical Points.";

        return redirect()->route('orders.show', $order->code)->with('notice', $paid);
    }

    public function order(Request $request, string $code): View
    {
        $order = Order::where('code', $code)->firstOrFail();
        $customerId = Auth::guard('customer')->id();

        // Só o dono vê o pedido: pela conta (pedidos novos) ou pela sessão em que foi feito (antigos).
        abort_unless(
            ($customerId !== null && $order->customer_id === $customerId)
            || in_array($code, (array) $request->session()->get(self::SESSION_ORDERS, []), true),
            404,
        );

        return view('store.order', ['order' => $order->load('items', 'deliveries')]);
    }
}
