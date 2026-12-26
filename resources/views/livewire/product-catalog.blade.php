@php
    $keep = $query->toQuery(['categoria' => null]);
    $href = fn (?string $slug) => route('products.index', array_filter([...$keep, 'categoria' => $slug]));
    $active = $activeCategory?->slug;
    $item = 'flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-sm transition';
@endphp
<div>
    <x-ui.page-hero
        :eyebrow="$activeCategory?->parentName ? 'Catálogo · '.$activeCategory->parentName : 'Catálogo'"
        :title="$activeCategory?->name ?? 'Produtos'"
        :subtitle="$activeCategory?->description ?? 'VIPs, gemas, veículos, propriedades e personalização. Encontre o que combina com a sua história.'" />

    <section class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[260px_1fr]" aria-labelledby="resultados-title">
        {{-- Categorias (computador) --}}
        <nav class="hidden lg:block" aria-label="Categorias">
            <div class="sticky top-24 rounded-2xl border border-sand-200 bg-white p-3">
                <p class="flex items-center gap-2 px-3 pb-2 pt-1 text-xs font-bold uppercase tracking-wider text-ink-500"><x-icon name="layers-2" class="size-4" /> Categorias</p>
                <ul class="space-y-0.5">
                    <li>
                        <a href="{{ $href(null) }}" wire:click.prevent="setCategory('')"
                           @class([$item, 'bg-ink-900 font-semibold text-white' => ! $active, 'text-ink-700 hover:bg-sand-100' => $active])
                           @if (! $active) aria-current="page" @endif>
                            Todos os produtos <span @class(['text-xs', 'text-ink-300' => ! $active, 'text-ink-400' => $active])>{{ $totalProducts }}</span>
                        </a>
                    </li>
                    @foreach ($categories as $category)
                        @php
                            $isActive = $active === $category->slug;
                            $inFamily = $isActive || collect($category->children)->contains('slug', $active);
                        @endphp
                        <li wire:key="cat-{{ $category->slug }}">
                            <div class="flex items-center gap-1">
                                <a href="{{ $href($category->slug) }}" wire:click.prevent="setCategory('{{ $category->slug }}')"
                                   @class([$item, 'flex-1', 'bg-ink-900 font-semibold text-white' => $isActive, 'font-semibold text-ink-900' => $inFamily && ! $isActive, 'text-ink-700 hover:bg-sand-100' => ! $inFamily])
                                   @if ($isActive) aria-current="page" @endif>
                                    <span class="flex items-center gap-2.5"><x-icon :name="$category->icon" class="size-4 opacity-70" /> {{ $category->name }}</span>
                                    <span @class(['text-xs', 'text-ink-300' => $isActive, 'text-ink-400' => ! $isActive])>{{ $category->productCount }}</span>
                                </a>
                                @if ($category->hasChildren())
                                    <button type="button" class="grid size-8 place-items-center rounded-lg text-ink-400 hover:bg-sand-100 hover:text-ink-900" data-cat-toggle
                                            aria-expanded="{{ $inFamily ? 'true' : 'false' }}" aria-controls="sub-{{ $category->slug }}-link">
                                        <x-icon name="chevron-down" class="size-4 transition [[aria-expanded=true]>&]:rotate-180" />
                                        <span class="sr-only">Subcategorias de {{ $category->name }}</span>
                                    </button>
                                @endif
                            </div>
                            @if ($category->hasChildren())
                                <ul class="my-1 ml-5 space-y-0.5 border-l border-sand-200 pl-2" id="sub-{{ $category->slug }}-link" @unless ($inFamily) hidden @endunless>
                                    @foreach ($category->children as $child)
                                        @php $isActive = $active === $child->slug; @endphp
                                        <li>
                                            <a href="{{ $href($child->slug) }}" wire:click.prevent="setCategory('{{ $child->slug }}')"
                                               @class([$item, 'py-1.5', 'bg-ocean-50 font-semibold text-ocean-700' => $isActive, 'text-ink-600 hover:bg-sand-100' => ! $isActive])
                                               @if ($isActive) aria-current="page" @endif>
                                                {{ $child->name }} <span class="text-xs text-ink-400">{{ $child->productCount }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </nav>

        <div class="min-w-0">
            {{-- Busca, categoria (celular) e ordenação --}}
            <form method="GET" action="{{ route('products.index') }}" role="search" wire:submit.prevent class="grid gap-3 sm:grid-cols-[1fr_auto]">
                @if ($activeCategory)
                    <input type="hidden" name="categoria" value="{{ $activeCategory->slug }}">
                @endif
                <div class="relative">
                    <label for="busca" class="sr-only">Buscar produtos</label>
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-[18px] -translate-y-1/2 text-ink-400" />
                    <input type="search" id="busca" name="busca" wire:model.live.debounce.400ms="busca"
                           maxlength="{{ \App\Data\CatalogQuery::MAX_TERM_LENGTH }}"
                           placeholder="Buscar por nome, categoria ou benefício"
                           autocomplete="off" enterkeyhint="search" data-search-input class="input h-12 pl-11 pr-12">
                    <kbd class="pointer-events-none absolute right-3 top-1/2 hidden -translate-y-1/2 rounded-md border border-sand-300 px-1.5 text-xs text-ink-400 sm:block" aria-hidden="true">/</kbd>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:flex">
                    <div class="lg:hidden">
                        <label for="categoria-mobile" class="sr-only">Categoria</label>
                        <select id="categoria-mobile" wire:model.live="categoria" class="input h-12 sm:w-48">
                            <option value="">Todas as categorias</option>
                            @foreach ($categories as $category)
                                @if ($category->hasChildren())
                                    <optgroup label="{{ $category->name }}">
                                        <option value="{{ $category->slug }}">Todos de {{ $category->name }}</option>
                                        @foreach ($category->children as $child)
                                            <option value="{{ $child->slug }}">{{ $child->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @else
                                    <option value="{{ $category->slug }}">{{ $category->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ordem" class="sr-only">Ordenar por</label>
                        <select id="ordem" name="ordem" wire:model.live="ordem" class="input h-12 sm:w-48">
                            @foreach (\App\Data\CatalogQuery::SORTS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <noscript><button type="submit" class="h-12 rounded-xl bg-ocean-600 px-5 text-sm font-semibold text-white">Buscar</button></noscript>
            </form>

            {{-- Resultado e filtros ativos --}}
            <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                <h2 id="resultados-title" class="text-sm text-ink-600" aria-live="polite">
                    <strong class="font-bold text-ink-900">{{ $products->total() }}</strong> {{ $products->total() === 1 ? 'produto encontrado' : 'produtos encontrados' }}
                    @if ($activeCategory)<span class="text-ink-400">em</span> <span class="font-semibold text-ink-900">{{ $activeCategory->fullName() }}</span>@endif
                </h2>

                @if ($query->hasFilters())
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($query->term)
                            <a href="{{ route('products.index', $query->toQuery(['busca' => null])) }}" wire:click.prevent="clearSearch"
                               class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-ink-700 ring-1 ring-sand-300 hover:ring-ink-400">
                                Busca: “{{ $query->term }}” <x-icon name="x" class="size-3.5" /><span class="sr-only">Remover busca</span>
                            </a>
                        @endif
                        @if ($activeCategory)
                            <a href="{{ route('products.index', $query->toQuery(['categoria' => null])) }}" wire:click.prevent="setCategory('')"
                               class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-ink-700 ring-1 ring-sand-300 hover:ring-ink-400">
                                {{ $activeCategory->fullName() }} <x-icon name="x" class="size-3.5" /><span class="sr-only">Remover categoria</span>
                            </a>
                        @endif
                        <a href="{{ route('products.index') }}" wire:click.prevent="clearFilters" class="text-xs font-semibold text-ocean-700 hover:text-ocean-800">Limpar filtros</a>
                    </div>
                @endif
            </div>

            {{-- Subcategorias da família ativa --}}
            @if ($family)
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ $href($family->slug) }}" wire:click.prevent="setCategory('{{ $family->slug }}')"
                       @class(['h-8 rounded-full px-3 text-xs font-semibold leading-8 ring-1 transition', 'bg-ocean-600 text-white ring-ocean-600' => $active === $family->slug, 'text-ocean-700 ring-ocean-200 hover:bg-ocean-50' => $active !== $family->slug])>Todos</a>
                    @foreach ($family->children as $child)
                        <a href="{{ $href($child->slug) }}" wire:click.prevent="setCategory('{{ $child->slug }}')"
                           @class(['h-8 rounded-full px-3 text-xs font-semibold leading-8 ring-1 transition', 'bg-ocean-600 text-white ring-ocean-600' => $active === $child->slug, 'text-ocean-700 ring-ocean-200 hover:bg-ocean-50' => $active !== $child->slug])>{{ $child->name }}</a>
                    @endforeach
                </div>
            @endif

            <div class="mt-6 transition-opacity" wire:loading.class="opacity-50">
                @if ($products->count())
                    <div class="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-3">
                        @foreach ($products as $product)
                            <x-store.product-card :product="$product" :variant="$loop->index" wire:key="p-{{ $product->slug }}" />
                        @endforeach
                    </div>

                    {{ $products->onEachSide(1)->links('components.ui.pagination', ['live' => true]) }}
                @else
                    <div class="rounded-3xl border border-dashed border-sand-300 bg-white px-6 py-16 text-center">
                        <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-sand-100 text-ink-500"><x-icon name="search-x" class="size-6" /></span>
                        <h3 class="mt-4 text-lg font-bold text-ink-900">Nada encontrado</h3>
                        <p class="mx-auto mt-2 max-w-md text-sm text-ink-600">
                            @if ($query->term)
                                Nenhum produto corresponde a “{{ $query->term }}”{{ $activeCategory ? ' em '.$activeCategory->name : '' }}.
                            @else
                                Ainda não há produtos aqui.
                            @endif
                            Tente outro termo ou explore as categorias.
                        </p>
                        <x-ui.button :href="route('products.index')" variant="secondary" icon="arrow-left" class="mt-6" wire:click.prevent="clearFilters">Ver todos os produtos</x-ui.button>
                    </div>
                @endif
            </div>
        </div>
    </section>
</div>
