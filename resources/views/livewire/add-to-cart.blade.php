<form method="POST" action="{{ route('cart.add') }}" wire:submit="add" class="pdp-hero__buybox flex flex-col gap-3 sm:flex-row">
    @csrf
    <input type="hidden" name="produto" value="{{ $slug }}">

    <div class="flex h-12 shrink-0 items-center rounded-xl border border-sand-300 bg-white" role="group" aria-label="Quantidade">
        <button type="button" wire:click="decrement" class="grid h-full w-11 place-items-center rounded-l-xl text-ink-500 hover:text-ink-900 disabled:opacity-40" @disabled($quantity <= 1)>
            <x-icon name="minus" class="size-4" /><span class="sr-only">Diminuir</span>
        </button>
        <label for="quantidade" class="sr-only">Quantidade</label>
        <input type="number" id="quantidade" name="quantidade" min="1" max="{{ $max }}" wire:model.blur="quantity" value="{{ $quantity }}"
               class="w-10 border-0 bg-transparent p-0 text-center text-sm font-bold text-ink-900 [appearance:textfield] focus:ring-0 [&::-webkit-inner-spin-button]:appearance-none">
        <button type="button" wire:click="increment" class="grid h-full w-11 place-items-center rounded-r-xl text-ink-500 hover:text-ink-900 disabled:opacity-40" @disabled($quantity >= $max)>
            <x-icon name="plus" class="size-4" /><span class="sr-only">Aumentar</span>
        </button>
    </div>

    <button type="submit" name="comprar" value="1" wire:click.prevent="buy" wire:loading.attr="disabled"
            class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-ocean-600 px-6 text-sm font-semibold text-white shadow-lg shadow-ocean-900/15 transition hover:bg-ocean-700 disabled:opacity-60 sm:flex-1">
        <x-icon name="zap" class="size-[18px]" /> Comprar agora
    </button>
    <button type="submit" wire:loading.attr="disabled"
            class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-ink-900 ring-1 ring-sand-300 transition hover:ring-ink-400 disabled:opacity-60">
        <x-icon name="shopping-bag" class="size-[18px]" /> <span wire:loading.remove wire:target="add">Adicionar ao carrinho</span><span wire:loading wire:target="add">Adicionando…</span>
    </button>
</form>
