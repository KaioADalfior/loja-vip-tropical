<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\CheckoutRequest;
use App\Models\Order;
use App\Services\Cart\Cart;
use App\Services\Wallet\CreditCheckout;
use App\Services\Wallet\InsufficientBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Finalização da compra com créditos e página do pedido. */
class CheckoutController extends Controller
{
    /** Pedidos feitos nesta sessão (pedidos antigos, de antes das contas de jogador). */
    public const SESSION_ORDERS = 'orders.placed';

    public function show(Cart $cart): View|RedirectResponse
    {
        if ($cart->isEmpty()) {
            return redirect()->route('cart.show');
        }

        $customer = Auth::guard('customer')->user();

        return view('store.checkout', [
            'cart' => $cart,
            'customer' => $customer,
            'missing' => max(0, $cart->totalCents() - $customer->balance_cents),
        ]);
    }

    public function store(CheckoutRequest $request, CreditCheckout $checkout): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();

        try {
            $order = $checkout->purchase($customer, $request->profile(), $request->ip());
        } catch (InsufficientBalance $e) {
            return redirect()->route('checkout.show')->withInput()->with('cart_error', $e->getMessage());
        }

        if (! $order) {
            return redirect()->route('cart.show')->with('cart_error', 'Seu carrinho está vazio ou os produtos não estão mais disponíveis.');
        }

        return redirect()->route('orders.show', $order->code)->with('notice', "Compra concluída! O pedido {$order->code} foi pago com seus créditos.");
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

        return view('store.order', ['order' => $order->load('items')]);
    }
}
