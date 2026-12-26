<x-layouts.store title="Carrinho">
    <section class="section section--tight checkout">
        <div class="container">
            <nav class="breadcrumb" aria-label="Você está em">
                <a href="{{ route('home') }}">Início</a>
                <x-icon name="chevron-right" />
                <span aria-current="page">Carrinho</span>
            </nav>

            <h1 class="block-title checkout__title">Seu carrinho</h1>

            @if ($cart->isEmpty())
                <div class="panel checkout-empty">
                    <span class="side-card__icon"><x-icon name="shopping-cart" /></span>
                    <h2>Seu carrinho está vazio</h2>
                    <p>Escolha um VIP, veículo ou propriedade e volte aqui para finalizar.</p>
                    <a href="{{ route('products.index') }}" class="shop-btn shop-btn--primary"><x-icon name="store" /> Ver produtos</a>
                </div>
            @else
                <div class="checkout__layout">
                    <div class="panel cart-list">
                        <ul>
                            @foreach ($cart->lines() as $line)
                                <li class="cart-line">
                                    <a href="{{ route('products.show', $line->product->slug) }}" class="cart-line__media" tabindex="-1" aria-hidden="true">
                                        <x-store.product-media :product="$line->product" :variant="$loop->index" />
                                    </a>
                                    <div class="cart-line__info">
                                        <span class="cart-line__cat">{{ $line->product->category->fullName() }}</span>
                                        <a href="{{ route('products.show', $line->product->slug) }}" class="cart-line__name">{{ $line->product->name }}</a>
                                        <span class="cart-line__unit">{{ $line->product->formattedPrice() }} cada</span>
                                    </div>
                                    <div class="cart-line__qty" aria-label="Quantidade de {{ $line->product->name }}">
                                        <form method="POST" action="{{ route('cart.update', $line->product->slug) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="quantidade" value="{{ $line->quantity - 1 }}">
                                            <button type="submit" class="qty-btn" aria-label="Diminuir"><x-icon name="minus" /></button>
                                        </form>
                                        <span class="qty-value" aria-live="polite">{{ $line->quantity }}</span>
                                        <form method="POST" action="{{ route('cart.update', $line->product->slug) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="quantidade" value="{{ $line->quantity + 1 }}">
                                            <button type="submit" class="qty-btn" aria-label="Aumentar" @disabled($line->quantity >= \App\Services\Cart\Cart::MAX_QUANTITY)><x-icon name="plus" /></button>
                                        </form>
                                    </div>
                                    <strong class="cart-line__total">{{ $line->formattedTotal() }}</strong>
                                    <form method="POST" action="{{ route('cart.remove', $line->product->slug) }}" class="cart-line__remove">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="qty-btn qty-btn--danger" aria-label="Remover {{ $line->product->name }}"><x-icon name="trash-2" /></button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <aside class="panel order-summary" aria-label="Resumo">
                        <h2 class="panel__title"><x-icon name="file-text" /> Resumo</h2>
                        <dl class="order-summary__rows">
                            <div><dt>Itens</dt><dd>{{ $cart->count() }}</dd></div>
                            <div class="order-summary__total"><dt>Total</dt><dd>{{ $cart->formattedTotal() }}</dd></div>
                        </dl>
                        <a href="{{ route('checkout.show') }}" class="shop-btn shop-btn--primary shop-btn--lg shop-btn--block"><x-icon name="arrow-right" /> Finalizar pedido</a>
                        <a href="{{ route('products.index') }}" class="shop-btn shop-btn--ghost shop-btn--block">Continuar comprando</a>
                    </aside>
                </div>
            @endif
        </div>
    </section>
</x-layouts.store>
