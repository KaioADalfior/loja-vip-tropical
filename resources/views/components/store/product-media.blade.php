@props([
    'product',
    'variant' => 0,
    'size' => 'card', // card | large
])
{{-- Imagem do produto (quadrada, inteira). Sem imagem cadastrada, exibe a arte ilustrativa com o ícone da categoria. --}}
<div {{ $attributes->class(['product-media relative aspect-square overflow-hidden bg-sand-100', 'product-media--art' => ! $product->imageUrl()]) }}>
    @if ($product->imageUrl())
        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" @class(['size-full transition duration-500', 'object-cover group-hover:scale-[1.03]' => $size === 'card', 'object-contain' => $size === 'large'])>
    @else
        <img src="{{ $store->heroImages()['small'] }}" alt="" loading="lazy" aria-hidden="true"
             class="size-full object-cover" style="object-position: {{ [72, 30, 88, 50, 15, 62][$variant % 6] }}% 50%">
        <span class="absolute inset-0 bg-gradient-to-b from-white/10 via-ocean-900/10 to-ocean-950/35" aria-hidden="true"></span>
        <span class="absolute inset-0 grid place-items-center" aria-hidden="true">
            <span @class(['grid place-items-center rounded-2xl bg-white/90 text-ocean-700 shadow-lg shadow-ocean-950/15 backdrop-blur', 'size-16' => $size === 'card', 'size-24' => $size === 'large'])>
                <x-icon :name="$product->category->icon" @class(['size-8' => $size === 'card', 'size-12' => $size === 'large']) />
            </span>
        </span>
        <span class="absolute bottom-2.5 right-3 text-[10px] font-semibold uppercase tracking-wider text-white/85" aria-hidden="true">Imagem ilustrativa</span>
    @endif
</div>
