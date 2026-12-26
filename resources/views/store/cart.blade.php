<x-layouts.store title="Carrinho">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <nav class="flex items-center gap-1.5 py-6 text-sm text-ink-500" aria-label="Você está em">
            <a href="{{ route('home') }}" class="hover:text-ink-900">Início</a>
            <x-icon name="chevron-right" class="size-4 text-ink-300" />
            <span class="font-medium text-ink-900" aria-current="page">Carrinho</span>
        </nav>
        <h1 class="mb-8 text-3xl font-extrabold tracking-tight text-ink-950">Seu carrinho</h1>
        <livewire:cart-page />
    </div>
</x-layouts.store>
