<?php

namespace App\Livewire;

use App\Livewire\Concerns\ThrottlesCart;
use App\Services\Cart\Cart;
use Illuminate\View\View;
use Livewire\Component;

/** Página do carrinho: alterar quantidade e remover itens sem recarregar. Preços sempre vêm do banco. */
class CartPage extends Component
{
    use ThrottlesCart;

    public function increment(Cart $cart, string $slug): void
    {
        $this->change($cart, $slug, +1);
    }

    public function decrement(Cart $cart, string $slug): void
    {
        $this->change($cart, $slug, -1);
    }

    public function remove(Cart $cart, string $slug): void
    {
        if (! $this->cartActionAllowed()) {
            return;
        }

        $cart->remove($slug);
        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: 'Produto removido do carrinho.');
    }

    private function change(Cart $cart, string $slug, int $delta): void
    {
        if (! $this->cartActionAllowed()) {
            return;
        }

        $line = collect($cart->lines())->first(fn ($l) => $l->product->slug === $slug);
        if (! $line) {
            return;
        }

        $cart->update($slug, $line->quantity + $delta);
        $this->dispatch('cart-updated');
    }

    public function render(Cart $cart): View
    {
        return view('livewire.cart-page', ['cart' => $cart, 'max' => Cart::MAX_QUANTITY]);
    }
}
