@props([
    'product',
    'variant' => 0,
    'size' => 'card', // card | large
])
{{-- Imagem do produto. Sem imagem cadastrada, exibe uma arte ilustrativa da categoria. --}}
<div {{ $attributes->class(['product-media', 'product-media--'.$size, 'product-media--art' => ! $product->imageUrl()]) }}
     style="--art-pos: {{ [72, 30, 88, 50, 15, 62][$variant % 6] }}%">
    @if ($product->imageUrl())
        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" class="product-media__img">
    @else
        <img src="{{ $store->heroImages()['small'] }}" alt="" loading="lazy" class="product-media__img" aria-hidden="true">
        <span class="product-media__tint" aria-hidden="true"></span>
        <x-icon :name="$product->category->icon" class="product-media__icon" />
        <span class="product-media__caption" aria-hidden="true">Imagem ilustrativa</span>
    @endif
</div>
