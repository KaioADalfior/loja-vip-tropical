<x-layouts.store
    :title="$activeCategory?->name ?? 'Produtos'"
    :description="$activeCategory?->description ?? 'Catálogo demonstrativo de produtos do TROPICAL ROLEPLAY.'">

    <x-ui.page-hero
        :eyebrow="$activeCategory?->parentName ? 'Catálogo · '.$activeCategory->parentName : 'Catálogo'"
        :title="$activeCategory?->name ?? 'Produtos'"
        :subtitle="$activeCategory?->description ?? 'Veículos, propriedades, VIPs e personalização. Explore, compare e encontre o que combina com a sua história.'" />

    <section class="section section--tight shop" aria-labelledby="resultados-title">
        <div class="container shop__layout">
            <x-store.category-sidebar
                :categories="$categories"
                :active="$activeCategory?->slug ?? 'todos'"
                :first="['slug' => 'todos', 'label' => 'Todos os produtos', 'count' => $totalProducts]"
                :query="$query->toQuery(['categoria' => null])" />

            <div class="shop__content">
                {{-- Busca e ordenação --}}
                <form method="GET" action="{{ route('products.index') }}" class="catalog-search" role="search" data-catalog-form>
                    @if ($activeCategory)
                        <input type="hidden" name="categoria" value="{{ $activeCategory->slug }}">
                    @endif

                    <label for="busca" class="visually-hidden">Buscar produtos</label>
                    <div class="field field--search">
                        <x-icon name="search" class="field__icon" />
                        <input type="search" id="busca" name="busca" value="{{ $query->term }}"
                            maxlength="{{ \App\Data\CatalogQuery::MAX_TERM_LENGTH }}"
                            placeholder="Buscar por nome, categoria ou benefício"
                            autocomplete="off" enterkeyhint="search" data-search-input>
                        <kbd class="field__kbd" aria-hidden="true">/</kbd>
                    </div>

                    <label for="ordem" class="visually-hidden">Ordenar por</label>
                    <div class="field field--select">
                        <x-icon name="arrow-down-up" class="field__icon" />
                        <select id="ordem" name="ordem" data-sort-select>
                            @foreach (\App\Data\CatalogQuery::SORTS as $value => $label)
                                <option value="{{ $value }}" @selected($query->sort === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="shop-btn shop-btn--primary catalog-search__submit"><x-icon name="search" /> Buscar</button>
                </form>

                <div class="shop__head">
                    <h2 id="resultados-title" class="block-title">
                        {{ $activeCategory?->fullName() ?? 'Todos os produtos' }}
                        <span class="shop__count" aria-live="polite"><strong>{{ $products->total() }}</strong> {{ $products->total() === 1 ? 'produto encontrado' : 'produtos encontrados' }}</span>
                    </h2>

                    @if ($query->hasFilters())
                        <div class="active-filters">
                            @if ($query->term)
                                <a href="{{ route('products.index', $query->toQuery(['busca' => null])) }}" class="filter-tag">
                                    Busca: “{{ $query->term }}” <x-icon name="x" /><span class="visually-hidden">Remover busca</span>
                                </a>
                            @endif
                            @if ($activeCategory)
                                <a href="{{ route('products.index', $query->toQuery(['categoria' => null])) }}" class="filter-tag">
                                    {{ $activeCategory->fullName() }} <x-icon name="x" /><span class="visually-hidden">Remover categoria</span>
                                </a>
                            @endif
                            <a href="{{ route('products.index') }}" class="link-arrow link-arrow--muted">Limpar filtros</a>
                        </div>
                    @endif
                </div>

                @if ($products->count())
                    <div class="pgrid">
                        @foreach ($products as $product)
                            <x-store.product-card :product="$product" :variant="$loop->index" />
                        @endforeach
                    </div>

                    {{ $products->onEachSide(1)->links('components.ui.pagination') }}
                @else
                    <div class="empty-results">
                        <span class="empty-results__icon"><x-icon name="search-x" /></span>
                        <h3 class="empty-results__title">Nada encontrado</h3>
                        <p class="empty-results__text">
                            @if ($query->term)
                                Nenhum produto corresponde a “{{ $query->term }}”{{ $activeCategory ? ' em '.$activeCategory->name : '' }}.
                            @else
                                Ainda não há produtos nesta categoria.
                            @endif
                            Tente outro termo ou explore as categorias.
                        </p>
                        <x-ui.button :href="route('products.index')" variant="ghost" icon="arrow-left">Ver todos os produtos</x-ui.button>
                    </div>
                @endif
            </div>
        </div>
    </section>
</x-layouts.store>
