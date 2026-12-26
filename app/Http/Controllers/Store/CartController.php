<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\Cart\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function show(Cart $cart): View
    {
        return view('store.cart', ['cart' => $cart]);
    }

    /** "Adicionar ao carrinho" e "Comprar agora" (este segue direto para a finalização). */
    public function add(Request $request, Cart $cart): RedirectResponse
    {
        $data = $request->validate([
            'produto' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/'],
            'quantidade' => ['nullable', 'integer', 'min:1', 'max:'.Cart::MAX_QUANTITY],
            'comprar' => ['nullable', 'boolean'],
        ]);

        if (! $cart->add($data['produto'], (int) ($data['quantidade'] ?? 1))) {
            return back()->with('cart_error', 'Não foi possível adicionar este produto. Ele pode estar indisponível ou o carrinho está cheio.');
        }

        if ($request->boolean('comprar')) {
            return redirect()->route('checkout.show');
        }

        return back()->with('cart_added', 'Produto adicionado ao carrinho.');
    }

    public function update(Request $request, Cart $cart, string $slug): RedirectResponse
    {
        $quantity = $request->validate(['quantidade' => ['required', 'integer', 'min:0', 'max:'.Cart::MAX_QUANTITY]])['quantidade'];
        $cart->update($slug, (int) $quantity);

        return redirect()->route('cart.show');
    }

    public function destroy(Cart $cart, string $slug): RedirectResponse
    {
        $cart->remove($slug);

        return redirect()->route('cart.show')->with('cart_added', 'Produto removido do carrinho.');
    }
}
