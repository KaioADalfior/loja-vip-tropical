@props(['category'])
<a href="{{ route('products.index', ['categoria' => $category->slug]) }}" {{ $attributes->class('category-card') }}>
    <span class="category-card__icon"><x-icon :name="$category->icon" /></span>
    <span class="category-card__body">
        <span class="category-card__name">{{ $category->name }}</span>
        <span class="category-card__desc">{{ $category->description }}</span>
        @if ($category->hasChildren())
            <span class="category-card__subs">
                @foreach ($category->children as $child)
                    <span>{{ $child->name }}</span>
                @endforeach
            </span>
        @endif
    </span>
    <span class="category-card__meta">
        <span class="category-card__count">
            @if ($category->productCount > 0)
                {{ $category->productCount }} {{ $category->productCount === 1 ? 'item' : 'itens' }}
            @else
                Em breve
            @endif
        </span>
        <x-icon name="chevron-right" class="category-card__arrow" />
    </span>
</a>
