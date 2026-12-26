<?php

namespace App\Livewire;

use App\Services\Cart\Cart;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/** Botão do carrinho no cabeçalho: a quantidade atualiza sozinha quando um produto é adicionado. */
class CartCounter extends Component
{
    /** Destaca o botão nas páginas do carrinho e da finalização (calculado só na primeira carga). */
    public bool $active = false;

    public function mount(): void
    {
        $this->active = request()->routeIs('cart.*', 'checkout.*');
    }

    #[On('cart-updated')]
    public function refreshCount(): void
    {
        // Só renderiza de novo: a contagem vem sempre da sessão.
    }

    public function render(Cart $cart): View
    {
        return view('livewire.cart-counter', ['count' => $cart->count()]);
    }
}
