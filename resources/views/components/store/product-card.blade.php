@props([
    'product',
    'variant' => 0,
])
{{-- Card de produto: imagem quadrada, nome, preço "À vista no Pix" e botão "Comprar agora" (abre a página do produto). --}}
<article {{ $attributes->class('pcard') }}>
    <a href="{{ route('products.show', $product->slug) }}" class="pcard__media" tabindex="-1" aria-hidden="true">
        <x-store.product-media :product="$product" :variant="$variant" />
        @if ($product->hasDiscount())
            <span class="discount-tag"><x-icon name="trending-down" /> -{{ $product->discountPercent() }}%</span>
        @endif
        @if ($product->badge)
            <span class="pcard__badge">{{ $product->badge }}</span>
        @endif
    </a>

    <div class="pcard__body">
        <h3 class="pcard__title">
            <a href="{{ route('products.show', $product->slug) }}">{{ $product->name }}</a>
        </h3>

        <div class="pcard__pricing">
            <p class="pcard__price">
                @if ($product->hasDiscount())
                    <s class="pcard__old"><span class="visually-hidden">De </span>{{ $product->formattedComparePrice() }}</s>
                @endif
                <span class="pcard__value">{{ $product->formattedPrice() }}</span>
                <span class="pcard__method">À vista no Pix</span>
            </p>
            <span class="pcard__pix" title="Pagamento via Pix"><x-icon name="pix" label="Pix" /></span>
        </div>

        <a href="{{ route('products.show', $product->slug) }}" class="shop-btn shop-btn--primary pcard__buy" aria-label="Comprar {{ $product->name }}">
            <x-icon name="shopping-basket" /> Comprar agora
        </a>
    </div>
</article>
