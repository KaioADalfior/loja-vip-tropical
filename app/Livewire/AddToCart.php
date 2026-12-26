<?php

namespace App\Livewire;

use App\Livewire\Concerns\ThrottlesCart;
use App\Services\Cart\Cart;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Quantidade, "Comprar agora" e "Adicionar ao carrinho" da página do produto.
 * Sem JavaScript, o formulário continua enviando para a rota cart.add.
 */
class AddToCart extends Component
{
    use ThrottlesCart;

    #[Locked]
    public string $slug;

    #[Locked]
    public string $name;

    public int $quantity = 1;

    public function mount(string $slug, string $name): void
    {
        $this->slug = $slug;
        $this->name = $name;
    }

    public function increment(): void
    {
        $this->quantity = min(Cart::MAX_QUANTITY, $this->quantity + 1);
    }

    public function decrement(): void
    {
        $this->quantity = max(1, $this->quantity - 1);
    }

    public function updatedQuantity(mixed $value): void
    {
        $this->quantity = max(1, min(Cart::MAX_QUANTITY, (int) $value));
    }

    public function add(Cart $cart): void
    {
        if (! $this->cartActionAllowed()) {
            return;
        }

        if (! $cart->add($this->slug, $this->quantity)) {
            $this->dispatch('toast', message: 'Não foi possível adicionar este produto. Ele pode estar indisponível ou o carrinho está cheio.', type: 'error');

            return;
        }

        $this->quantity = 1;
        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: "{$this->name} foi adicionado ao carrinho.", link: true);
    }

    public function buy(Cart $cart)
    {
        if (! $this->cartActionAllowed()) {
            return null;
        }

        if (! $cart->add($this->slug, $this->quantity)) {
            $this->dispatch('toast', message: 'Não foi possível adicionar este produto. Ele pode estar indisponível ou o carrinho está cheio.', type: 'error');

            return null;
        }

        return $this->redirectRoute('checkout.show');
    }

    public function render(): View
    {
        return view('livewire.add-to-cart', ['max' => Cart::MAX_QUANTITY]);
    }
}
