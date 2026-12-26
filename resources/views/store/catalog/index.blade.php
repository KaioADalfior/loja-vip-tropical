<x-layouts.store
    :title="$activeCategory?->name ?? 'Produtos'"
    :description="$activeCategory?->description ?? 'Catálogo de produtos do TROPICAL ROLEPLAY.'">
    <livewire:product-catalog />
</x-layouts.store>
