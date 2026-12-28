@props([
    'product',
    'variant' => 0,
])
{{-- Card de produto: imagem quadrada, nome, preço em Tropical Points e botão "Comprar agora" (abre a página do produto). --}}
<article {{ $attributes->class('pcard group flex flex-col overflow-hidden rounded-2xl border border-sand-200 bg-white transition hover:-translate-y-0.5 hover:border-ocean-200 hover:shadow-lg hover:shadow-ink-900/5') }}>
    <a href="{{ route('products.show', $product->slug) }}" class="relative block" tabindex="-1" aria-hidden="true">
        <x-store.product-media :product="$product" :variant="$variant" />
        <span class="absolute left-3 top-3 flex flex-wrap gap-1.5">
            @if ($product->hasDiscount())
                <x-ui.badge color="ocean" class="bg-ocean-600! text-white! ring-0!">-{{ $product->discountPercent() }}%</x-ui.badge>
            @endif
            @if ($product->badge)
                <x-ui.badge color="white" class="uppercase tracking-wide">{{ $product->badge }}</x-ui.badge>
            @endif
        </span>
    </a>

    <div class="flex flex-1 flex-col p-4">
        <h3 class="text-[15px] font-semibold leading-snug text-ink-900">
            <a href="{{ route('products.show', $product->slug) }}" class="hover:text-ocean-700">{{ $product->name }}</a>
        </h3>

        <div class="mb-4 mt-3 flex items-end justify-between gap-3">
            <p class="leading-tight">
                <span class="block whitespace-nowrap text-lg font-extrabold tracking-tight text-ink-950 max-sm:text-base">
                    {{ $product->formattedPrice() }}
                    @if ($product->hasDiscount())
                        <s class="whitespace-nowrap text-xs font-medium text-ink-400 max-sm:block"><span class="sr-only">De </span>{{ $product->formattedComparePrice() }}</s>
                    @endif
                </span>
                <span class="mt-0.5 flex items-center gap-1 text-xs font-medium text-palm-600"><x-icon name="coins" class="size-3" /> Tropical Points</span>
            </p>
            <span class="pcard__pix grid size-8 shrink-0 place-items-center rounded-lg bg-palm-50 text-palm-600 ring-1 ring-palm-100" title="Pago com Tropical Points">
                <x-icon name="coins" class="size-4" />
            </span>
        </div>

        <a href="{{ route('products.show', $product->slug) }}" class="mt-auto inline-flex h-10 w-full items-center justify-center gap-2 rounded-xl bg-ink-900 text-sm font-semibold text-white transition hover:bg-ocean-600" aria-label="Comprar {{ $product->name }}">
            Comprar agora
        </a>
    </div>
</article>
