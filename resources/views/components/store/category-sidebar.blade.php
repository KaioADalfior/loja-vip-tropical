@props([
    'categories',                // list<CategoryData> (categorias principais, com subcategorias)
    'active' => null,            // slug ativo (categoria ou subcategoria)
    'mode' => 'link',            // link: navega para /produtos?categoria= · tabs: troca o painel na própria página
    'first' => null,             // ['slug' => ..., 'label' => ..., 'icon' => ...] item inicial (ex.: "Todos", "Destaques")
    'query' => [],               // parâmetros mantidos nos links (busca, ordem)
])
@php
    $href = fn (?string $slug) => route('products.index', array_filter([...$query, 'categoria' => $slug]));
    $tabs = $mode === 'tabs';
@endphp
<nav {{ $attributes->class('cat-sidebar') }} aria-label="Categorias" @if ($tabs) data-shop-nav @endif>
    <p class="cat-sidebar__title"><x-icon name="layers-2" /> Categorias</p>

    <ul class="cat-sidebar__list">
        @if ($first)
            @php $isActive = $active === $first['slug']; @endphp
            <li>
                <a href="{{ $tabs ? '#loja-'.$first['slug'] : $href(null) }}" @class(['cat-item', 'is-active' => $isActive])
                   @if ($tabs) data-shop-tab="{{ $first['slug'] }}" @endif
                   @if ($isActive) aria-current="{{ $tabs ? 'true' : 'page' }}" @endif>
                    <span class="cat-item__label">{{ $first['label'] }}</span>
                    @isset($first['count'])<span class="cat-item__count">{{ $first['count'] }}</span>@endisset
                </a>
            </li>
        @endif

        @foreach ($categories as $category)
            @php
                $inFamily = $active === $category->slug || collect($category->children)->contains('slug', $active);
                $isActive = $active === $category->slug;
            @endphp
            <li @class(['has-children' => $category->hasChildren()])>
                <div class="cat-item__row">
                    <a href="{{ $tabs ? '#loja-'.$category->slug : $href($category->slug) }}" @class(['cat-item', 'is-active' => $isActive, 'is-open' => $inFamily && ! $isActive])
                       @if ($tabs) data-shop-tab="{{ $category->slug }}" @endif
                       @if ($isActive) aria-current="{{ $tabs ? 'true' : 'page' }}" @endif>
                        <span class="cat-item__label">{{ $category->name }}</span>
                        <span class="cat-item__count">{{ $category->productCount }}</span>
                    </a>
                    @if ($category->hasChildren())
                        <button type="button" class="cat-item__toggle" data-cat-toggle aria-expanded="{{ $inFamily ? 'true' : 'false' }}" aria-controls="sub-{{ $category->slug }}-{{ $mode }}">
                            <x-icon name="chevron-down" />
                            <span class="visually-hidden">Subcategorias de {{ $category->name }}</span>
                        </button>
                    @endif
                </div>

                @if ($category->hasChildren())
                    <ul class="cat-sidebar__sub" id="sub-{{ $category->slug }}-{{ $mode }}" @unless ($inFamily) hidden @endunless>
                        @foreach ($category->children as $child)
                            @php $isActive = $active === $child->slug; @endphp
                            <li>
                                <a href="{{ $tabs ? '#loja-'.$child->slug : $href($child->slug) }}" @class(['cat-item', 'cat-item--sub', 'is-active' => $isActive])
                                   @if ($tabs) data-shop-tab="{{ $child->slug }}" @endif
                                   @if ($isActive) aria-current="{{ $tabs ? 'true' : 'page' }}" @endif>
                                    <span class="cat-item__label">{{ $child->name }}</span>
                                    <span class="cat-item__count">{{ $child->productCount }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
