<x-layouts.store :title="$product->name" :description="$product->summary">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <nav class="flex flex-wrap items-center gap-1.5 py-6 text-sm text-ink-500" aria-label="Você está em">
            <a href="{{ route('home') }}" class="hover:text-ink-900">Início</a>
            <x-icon name="chevron-right" class="size-4 text-ink-300" />
            <a href="{{ route('products.index') }}" class="hover:text-ink-900">Produtos</a>
            @if ($product->category->parentSlug)
                <x-icon name="chevron-right" class="size-4 text-ink-300" />
                <a href="{{ route('products.index', ['categoria' => $product->category->parentSlug]) }}" class="hover:text-ink-900">{{ $product->category->parentName }}</a>
            @endif
            <x-icon name="chevron-right" class="size-4 text-ink-300" />
            <a href="{{ route('products.index', ['categoria' => $product->category->slug]) }}" class="hover:text-ink-900">{{ $product->category->name }}</a>
            <x-icon name="chevron-right" class="size-4 text-ink-300" />
            <span class="font-medium text-ink-900" aria-current="page">{{ $product->name }}</span>
        </nav>

        <article class="pdp-hero grid gap-8 lg:grid-cols-2 lg:gap-12" aria-labelledby="produto-title">
            <div class="relative h-fit overflow-hidden rounded-3xl border border-sand-200 bg-white p-3">
                <x-store.product-media :product="$product" size="large" class="rounded-2xl" />
                @if ($product->hasDiscount())
                    <x-ui.badge class="absolute left-6 top-6 bg-ocean-600! text-white! ring-0!">-{{ $product->discountPercent() }}%</x-ui.badge>
                @endif
            </div>

            <div class="lg:py-2">
                <div class="flex flex-wrap gap-2">
                    <x-ui.badge :icon="$product->category->icon">{{ $product->category->fullName() }}</x-ui.badge>
                    @if ($product->badge)
                        <x-ui.badge color="sand" class="uppercase tracking-wide">{{ $product->badge }}</x-ui.badge>
                    @endif
                </div>

                <h1 id="produto-title" class="mt-4 text-3xl font-extrabold tracking-tight text-ink-950 sm:text-4xl">{{ $product->name }}</h1>
                @if ($product->summary)
                    <p class="mt-3 text-[15px] leading-7 text-ink-600">{{ $product->summary }}</p>
                @endif

                <div class="mt-6">
                    @if ($product->hasDiscount())
                        <p class="text-sm text-ink-500">De <s>{{ $product->formattedComparePrice() }}</s> por</p>
                    @endif
                    <div class="flex flex-wrap items-end gap-x-3 gap-y-1">
                        <p class="text-4xl font-extrabold tracking-tight text-ink-950">{{ $product->formattedPrice() }}</p>
                        <p class="mb-1.5 flex items-center gap-1 text-sm font-semibold text-palm-600">
                            <x-icon name="coins" class="size-4" /> em Tropical Points <span class="font-normal text-ink-400">· R$ 1 doado = 1 TPP</span>
                        </p>
                    </div>
                </div>

                <div class="mt-8">
                    <livewire:add-to-cart :slug="$product->slug" :name="$product->name" />
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                    <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 font-medium text-ink-600 hover:text-ink-900"><x-icon name="arrow-left" class="size-4" /> Voltar ao catálogo</a>
                    @if ($store->discordUrl())
                        <a href="{{ $store->discordUrl() }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 font-medium text-ink-600 hover:text-ink-900"><x-icon name="discord" class="size-4" /> Tirar dúvidas</a>
                    @endif
                    <button type="button" class="inline-flex items-center gap-1.5 font-medium text-ink-600 hover:text-ink-900" data-copy-link="{{ route('products.show', $product->slug) }}">
                        <x-icon name="link" class="size-4" /> <span data-copy-label>Copiar link</span>
                    </button>
                </div>

                <ul class="mt-8 divide-y divide-sand-200 rounded-2xl border border-sand-200 bg-white" aria-label="Informações da compra">
                    <li class="flex gap-4 p-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-ocean-50 text-ocean-700"><x-icon name="user-check" class="size-5" /></span>
                        <div><p class="text-sm font-bold text-ink-900">Ativação no servidor</p><p class="text-sm text-ink-500">Os benefícios são vinculados ao seu personagem pela equipe da cidade logo após o pagamento.</p></div>
                    </li>
                    <li class="flex gap-4 p-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-ocean-50 text-ocean-700"><x-icon name="shield-check" class="size-5" /></span>
                        <div><p class="text-sm font-bold text-ink-900">Segurança total</p><p class="text-sm text-ink-500">{{ $store->isDemo() ? 'Itens 100% virtuais. Nenhum dado de pagamento é solicitado nesta versão.' : 'Login com o Discord e doação processada pela InfinitePay. A loja não recebe dados do seu cartão.' }}</p></div>
                    </li>
                    <li class="flex items-center gap-4 p-4">
                        <span class="side-card__pay grid size-10 shrink-0 place-items-center rounded-xl bg-palm-50 text-palm-600"><x-icon name="coins" class="size-5" /></span>
                        <div><p class="text-sm font-bold text-ink-900">Como pagar</p><p class="text-sm text-ink-500">{{ $store->isDemo() ? 'Com Tropical Points, ganhos doando com Pix ou cartão em até 12x (disponível quando a loja for aberta).' : 'Com Tropical Points (TPP), ganhos doando com Pix ou cartão em até 12x pela InfinitePay. R$ 1 = 1 TPP.' }}</p></div>
                    </li>
                </ul>
            </div>
        </article>

        <section class="mt-14 grid gap-6 lg:grid-cols-[1.4fr_1fr] lg:gap-8">
            <article class="rounded-3xl border border-sand-200 bg-white p-6 sm:p-8" aria-labelledby="descricao-title">
                <h2 id="descricao-title" class="text-lg font-extrabold tracking-tight text-ink-950">Descrição</h2>
                <div class="rich-text mt-4">{!! $product->descriptionHtml() !!}</div>
                <p class="mt-6 flex gap-3 rounded-2xl bg-sand-100 p-4 text-sm leading-6 text-bark-600">
                    <x-icon name="info" class="mt-0.5 size-[18px]" />
                    @if ($store->isDemo())
                        <span>Doações em breve: os itens são trocados por Tropical Points, e as doações ainda não estão disponíveis. Nenhum valor é cobrado. Itens 100% virtuais, válidos apenas dentro do servidor.</span>
                    @else
                        <span>Troque seus Tropical Points por este item: doe com Pix ou cartão, ganhe TPP (R$ 1 = 1 TPP) e finalize na hora. Itens 100% virtuais, válidos apenas dentro do servidor.</span>
                    @endif
                </p>
            </article>

            @if ($product->benefits || $product->details)
                <div class="space-y-6">
                    @if ($product->benefits)
                        <article class="rounded-3xl border border-sand-200 bg-white p-6 sm:p-8">
                            <h2 class="text-lg font-extrabold tracking-tight text-ink-950">Benefícios inclusos</h2>
                            <ul class="mt-4 space-y-3 text-[15px] text-ink-700">
                                @foreach ($product->benefits as $benefit)
                                    <li class="flex gap-3"><x-icon name="check" class="mt-1 size-4 text-palm-600" /> {{ $benefit }}</li>
                                @endforeach
                            </ul>
                        </article>
                    @endif
                    @if ($product->details)
                        <article class="rounded-3xl border border-sand-200 bg-white p-6 sm:p-8">
                            <h2 class="text-lg font-extrabold tracking-tight text-ink-950">Informações adicionais</h2>
                            <dl class="mt-4 divide-y divide-sand-200 text-sm">
                                @foreach ($product->details as $label => $value)
                                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-ink-500">{{ $label }}</dt><dd class="text-right font-semibold text-ink-900">{{ $value }}</dd></div>
                                @endforeach
                            </dl>
                        </article>
                    @endif
                </div>
            @endif
        </section>

        @if ($related)
            <section class="mt-16" aria-labelledby="similares-title">
                <h2 id="similares-title" class="text-2xl font-extrabold tracking-tight text-ink-950">Você também pode gostar</h2>
                <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                    @foreach (array_slice($related, 0, 4) as $item)
                        <x-store.product-card :product="$item" :variant="$loop->index + 2" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.store>
