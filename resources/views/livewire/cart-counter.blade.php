<a href="{{ route('cart.show') }}"
   @class([
       'cart-btn relative inline-flex h-10 items-center gap-2 rounded-xl px-3.5 text-sm font-semibold transition',
       'bg-ocean-600 text-white shadow-sm shadow-ocean-900/10 hover:bg-ocean-700' => ! $active,
       'bg-ocean-700 text-white' => $active,
   ])
   aria-label="Carrinho{{ $count ? ' ('.$count.' '.($count === 1 ? 'item' : 'itens').')' : '' }}">
    <x-icon name="shopping-bag" class="size-[18px]" />
    <span class="hidden sm:inline">Carrinho</span>
    @if ($count)
        <span class="cart-btn__count" aria-hidden="true">{{ $count > 99 ? '99+' : $count }}</span>
    @endif
</a>
