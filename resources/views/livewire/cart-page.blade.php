<div>
    @if ($cart->isEmpty())
        <div class="rounded-3xl border border-dashed border-sand-300 bg-white px-6 py-16 text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-ocean-50 text-ocean-700"><x-icon name="shopping-bag" class="size-6" /></span>
            <h2 class="mt-4 text-lg font-bold text-ink-900">Seu carrinho está vazio</h2>
            <p class="mx-auto mt-2 max-w-sm text-sm text-ink-600">Escolha um VIP, veículo ou propriedade e volte aqui para finalizar.</p>
            <x-ui.button :href="route('products.index')" icon="store" class="mt-6">Ver produtos</x-ui.button>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-[1fr_360px] lg:items-start">
            <ul class="divide-y divide-sand-200 rounded-3xl border border-sand-200 bg-white" wire:loading.class="opacity-60">
                @foreach ($cart->lines() as $line)
                    <li class="flex flex-wrap items-center gap-4 p-4 sm:flex-nowrap sm:p-5" wire:key="line-{{ $line->product->slug }}">
                        <a href="{{ route('products.show', $line->product->slug) }}" class="w-20 shrink-0 overflow-hidden rounded-xl sm:w-24" tabindex="-1" aria-hidden="true">
                            <x-store.product-media :product="$line->product" :variant="$loop->index" />
                        </a>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-ink-500">{{ $line->product->category->fullName() }}</p>
                            <a href="{{ route('products.show', $line->product->slug) }}" class="mt-0.5 block font-semibold text-ink-900 hover:text-ocean-700">{{ $line->product->name }}</a>
                            <p class="mt-1 text-sm text-ink-500">{{ $line->product->formattedPrice() }} cada</p>
                        </div>
                        <div class="flex h-10 items-center rounded-xl border border-sand-300" aria-label="Quantidade de {{ $line->product->name }}">
                            <button type="button" wire:click="decrement('{{ $line->product->slug }}')" class="grid h-full w-9 place-items-center text-ink-500 hover:text-ink-900" aria-label="Diminuir">
                                <x-icon name="minus" class="size-4" />
                            </button>
                            <span class="w-7 text-center text-sm font-bold" aria-live="polite">{{ $line->quantity }}</span>
                            <button type="button" wire:click="increment('{{ $line->product->slug }}')" class="grid h-full w-9 place-items-center text-ink-500 hover:text-ink-900 disabled:opacity-40" aria-label="Aumentar" @disabled($line->quantity >= $max)>
                                <x-icon name="plus" class="size-4" />
                            </button>
                        </div>
                        <strong class="w-24 text-right text-[15px] font-extrabold text-ink-950">{{ $line->formattedTotal() }}</strong>
                        <button type="button" wire:click="remove('{{ $line->product->slug }}')" class="grid size-10 place-items-center rounded-xl text-ink-400 transition hover:bg-red-50 hover:text-red-600" aria-label="Remover {{ $line->product->name }}">
                            <x-icon name="trash-2" class="size-[18px]" />
                        </button>
                    </li>
                @endforeach
            </ul>

            <aside class="rounded-3xl border border-sand-200 bg-white p-6 lg:sticky lg:top-24" aria-label="Resumo">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-950">Resumo</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-ink-500">Itens</dt><dd class="font-semibold">{{ $cart->count() }}</dd></div>
                    <div class="flex items-baseline justify-between border-t border-sand-200 pt-3"><dt class="font-semibold text-ink-900">Total</dt><dd class="text-2xl font-extrabold tracking-tight text-ink-950">{{ $cart->formattedTotal() }}</dd></div>
                </dl>
                <p class="mt-1 text-right text-xs font-medium text-palm-600">Pago com Tropical Points</p>
                <p class="mt-4 flex items-center gap-2 rounded-xl bg-sand-100 px-3 py-2.5 text-xs text-ink-600"><x-icon name="ticket" class="size-4 shrink-0 text-ink-500" /> Tem um cupom de desconto? Use na finalização do pedido.</p>
                <x-ui.button :href="route('checkout.show')" size="lg" block icon-end="arrow-right" class="mt-6">Finalizar pedido</x-ui.button>
                @guest('customer')
                    <p class="mt-3 flex items-center justify-center gap-1.5 text-xs text-ink-500"><x-icon name="discord" class="size-3.5 text-[#5865F2]" /> Para finalizar, você entra com a sua conta do Discord.</p>
                @endguest
                <x-ui.button :href="route('products.index')" variant="secondary" block class="mt-3">Continuar comprando</x-ui.button>
            </aside>
        </div>
    @endif
</div>
