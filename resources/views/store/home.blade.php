<x-layouts.store>
    @php
        [$taglineMain, $taglineAccent] = $banner->titleParts();
    @endphp

    {{-- ===================== BANNER ===================== --}}
    <section class="mx-auto max-w-7xl px-4 pt-6 sm:px-6" aria-labelledby="hero-title">
        <div class="relative isolate overflow-hidden rounded-[28px] bg-ocean-200">
            <picture>
                <source media="(max-width: 900px)" srcset="{{ $banner->imageSmallUrl() }}" @if (str_ends_with($banner->imageSmallUrl(), '.webp')) type="image/webp" @endif>
                <source srcset="{{ $banner->imageUrl() }}" @if (str_ends_with($banner->imageUrl(), '.webp')) type="image/webp" @endif>
                <img src="{{ $banner->imageFallbackUrl() }}" alt="" class="absolute inset-0 -z-10 size-full object-cover object-[70%_50%]" fetchpriority="high" decoding="async">
            </picture>
            <div class="absolute inset-0 -z-10 bg-gradient-to-r from-sand-50/95 via-sand-50/75 to-sand-50/0 md:via-sand-50/45" aria-hidden="true"></div>

            <div class="max-w-xl px-6 py-14 sm:px-12 sm:py-24">
                <x-ui.badge color="white" class="backdrop-blur">
                    <span class="size-1.5 rounded-full bg-palm-500"></span> Bem-vindo à Tropical · Loja oficial
                </x-ui.badge>

                <h1 id="hero-title" class="mt-5 text-4xl font-extrabold leading-[1.05] tracking-tight text-ink-950 sm:text-6xl">
                    {{ $taglineMain }}
                    @if ($taglineAccent)
                        <span class="text-ocean-600">{{ $taglineAccent }}</span>
                    @endif
                </h1>

                @if ($banner->subtitle)
                    <p class="mt-5 max-w-md text-base leading-7 text-ink-700 sm:text-lg">{{ $banner->subtitle }}</p>
                @endif

                <div class="mt-8 flex flex-wrap gap-3">
                    <x-ui.button :href="route('products.index')" size="lg" icon-end="arrow-right">Explorar produtos</x-ui.button>
                    <x-ui.button :href="route('vip')" variant="secondary" size="lg" icon="crown">Planos VIP</x-ui.button>
                </div>
            </div>
        </div>

        <ul class="mt-4 grid gap-3 sm:grid-cols-3" aria-label="Por que comprar aqui">
            @foreach ([
                ['coins', $store->paymentsEnabled() ? 'Tropical Points na hora' : 'Doações em breve', $store->paymentsEnabled() ? 'Doe com Pix ou cartão: R$ 1 = 1 TPP' : 'Pagamento online em preparação'],
                ['user-check', 'Ativação pela equipe', 'Itens vinculados ao seu personagem'],
                ['headset', 'Suporte no Discord', 'Atendimento direto com a staff'],
            ] as [$icon, $title, $text])
                <li class="flex items-center gap-3.5 rounded-2xl border border-sand-200 bg-white px-5 py-4">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-ocean-50 text-ocean-700"><x-icon :name="$icon" class="size-5" /></span>
                    <span>
                        <span class="block text-sm font-bold text-ink-900">{{ $title }}</span>
                        <span class="block text-xs text-ink-500">{{ $text }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- ===================== CATEGORIAS ===================== --}}
    @if ($categories)
        <section class="mx-auto mt-20 max-w-7xl px-4 sm:px-6" aria-labelledby="categorias-title">
            <x-ui.section-heading eyebrow="Categorias" title="Encontre o que você procura" title-id="categorias-title" />
            <ul class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-4">
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ route('products.index', ['categoria' => $category->slug]) }}"
                           class="cat-tile group flex h-full items-center gap-3 rounded-2xl border border-sand-200 bg-white p-3.5 transition hover:border-ocean-200 hover:shadow-md hover:shadow-ink-900/5">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-ocean-50 text-ocean-700 transition group-hover:bg-ocean-600 group-hover:text-white">
                                <x-icon :name="$category->icon" class="size-5" />
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-bold text-ink-900">{{ $category->name }}</span>
                                <span class="block text-xs text-ink-500">{{ $category->productCount }} {{ $category->productCount === 1 ? 'item' : 'itens' }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- ===================== VITRINE (abas por categoria) ===================== --}}
    <section class="mx-auto mt-20 max-w-7xl px-4 sm:px-6" id="destaques" aria-labelledby="vitrine-title" data-shop>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <x-ui.section-heading eyebrow="Vitrine" title="Produtos em destaque" title-id="vitrine-title" />
            <x-ui.button :href="route('products.index')" variant="link" icon-end="arrow-right">Ver catálogo completo</x-ui.button>
        </div>

        @php $mainTabs = collect($tabs)->filter(fn ($t) => $t['slug'] === 'destaques' || collect($categories)->contains('slug', $t['slug'])); @endphp
        @if ($tabs)
            <div class="-mx-4 mt-6 overflow-x-auto px-4 sm:mx-0 sm:px-0" role="tablist" aria-label="Categorias da vitrine" data-shop-nav>
                <div class="flex w-max gap-2">
                    @foreach ($mainTabs as $tab)
                        <button type="button" role="tab" data-shop-tab="{{ $tab['slug'] }}" aria-controls="loja-{{ $tab['slug'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                class="h-10 rounded-full px-4 text-sm font-semibold text-ink-600 ring-1 ring-sand-300 transition hover:text-ink-900 aria-selected:bg-ink-900 aria-selected:text-white aria-selected:ring-ink-900">
                            {{ $tab['title'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Subcategorias de cada categoria principal --}}
            @foreach ($categories as $category)
                @if ($category->hasChildren())
                    <div class="mt-3 flex flex-wrap gap-2" id="sub-{{ $category->slug }}-tabs" data-shop-sub="{{ $category->slug }}" hidden>
                        <button type="button" data-shop-tab="{{ $category->slug }}" class="h-8 rounded-full px-3 text-xs font-semibold text-ocean-700 ring-1 ring-ocean-200 aria-selected:bg-ocean-600 aria-selected:text-white aria-selected:ring-ocean-600">Todos</button>
                        @foreach ($category->children as $child)
                            <button type="button" data-shop-tab="{{ $child->slug }}" class="h-8 rounded-full px-3 text-xs font-semibold text-ocean-700 ring-1 ring-ocean-200 aria-selected:bg-ocean-600 aria-selected:text-white aria-selected:ring-ocean-600">{{ $child->name }}</button>
                        @endforeach
                    </div>
                @endif
            @endforeach
        @endif

        <div class="mt-6">
            @forelse ($tabs as $tab)
                <div id="loja-{{ $tab['slug'] }}" role="tabpanel" data-shop-panel="{{ $tab['slug'] }}" @unless ($loop->first) hidden @endunless>
                    <h3 class="sr-only">{{ $tab['title'] }}</h3>
                    @if ($tab['products'])
                        <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                            @foreach ($tab['products'] as $product)
                                <x-store.product-card :product="$product" :variant="$loop->index" />
                            @endforeach
                        </div>
                        @if ($tab['total'] > count($tab['products']))
                            <div class="mt-6 text-center">
                                <x-ui.button :href="$tab['url']" variant="secondary" icon-end="arrow-right">Ver todos ({{ $tab['total'] }})</x-ui.button>
                            </div>
                        @endif
                    @else
                        <p class="rounded-2xl border border-dashed border-sand-300 px-6 py-12 text-center text-sm text-ink-500">Ainda não há produtos nesta categoria.</p>
                    @endif
                </div>
            @empty
                <p class="rounded-2xl border border-dashed border-sand-300 px-6 py-12 text-center text-sm text-ink-500">Nenhum produto disponível no momento.</p>
            @endforelse
        </div>
    </section>

    {{-- ===================== PLANOS VIP ===================== --}}
    @if ($plans)
        <section class="mt-24 bg-sand-100 py-20" aria-labelledby="vip-teaser-title">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <x-ui.section-heading center eyebrow="Planos VIP" title="Benefícios VIP" title-id="vip-teaser-title"
                    subtitle="Prioridade na fila, vagas extras, tags exclusivas e muito mais. Escolha o plano que combina com a sua história." />

                <div class="mt-12 grid gap-6 md:grid-cols-3">
                    @foreach ($plans as $plan)
                        <article @class([
                            'relative flex flex-col rounded-3xl bg-white p-7',
                            'border-2 border-ocean-600 shadow-xl shadow-ocean-900/10' => $plan->recommended,
                            'border border-sand-200' => ! $plan->recommended,
                        ])>
                            @if ($plan->recommended)
                                <span class="absolute -top-3 left-7 rounded-full bg-ocean-600 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white">Mais escolhido</span>
                            @endif
                            <div class="flex items-center gap-3">
                                <span @class(['grid size-10 place-items-center rounded-xl',
                                    'bg-ocean-50 text-diamond' => $plan->tier === 'diamond',
                                    'bg-amber-50 text-gold' => $plan->tier === 'gold',
                                    'bg-sand-100 text-silver' => ! in_array($plan->tier, ['gold', 'diamond'])])>
                                    <x-icon :name="$plan->icon" class="size-5" />
                                </span>
                                <h3 class="text-lg font-bold text-ink-900">{{ $plan->name }}</h3>
                            </div>
                            <p class="mt-5 flex items-baseline gap-1">
                                <span class="text-4xl font-extrabold tracking-tight text-ink-950">{{ $plan->formattedPrice() }}</span>
                                <span class="text-sm text-ink-500">/ {{ $plan->durationLabel() }}</span>
                            </p>
                            <ul class="mt-6 flex-1 space-y-3 text-sm text-ink-700">
                                @foreach (array_slice($plan->benefits, 0, 4) as $benefit)
                                    <li class="flex gap-3"><x-icon name="check" class="mt-0.5 size-4 text-palm-600" /> {{ $benefit }}</li>
                                @endforeach
                            </ul>
                            <x-ui.button :href="route('vip')" :variant="$plan->recommended ? 'primary' : 'secondary'" block class="mt-8">Ver detalhes</x-ui.button>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ===================== DÚVIDAS ===================== --}}
    <section class="mx-auto mt-20 grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[1fr_1.4fr]" aria-labelledby="duvidas-title">
        <div>
            <x-ui.section-heading eyebrow="Dúvidas" title="Perguntas frequentes" title-id="duvidas-title"
                subtitle="Tudo o que você precisa saber antes de comprar." />
            <x-ui.button :href="route('info')" variant="link" icon-end="arrow-right" class="mt-4">Mais informações</x-ui.button>
        </div>
        <div class="divide-y divide-sand-200 rounded-2xl border border-sand-200 bg-white">
            @foreach ($faq as $item)
                <details class="group px-5 py-1" name="faq-home">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-4 text-[15px] font-semibold text-ink-900 [&::-webkit-details-marker]:hidden">
                        {{ $item['q'] }}
                        <x-icon name="chevron-down" class="size-5 text-ink-400 transition group-open:rotate-180" />
                    </summary>
                    <p class="pb-5 text-sm leading-6 text-ink-600">{{ $item['a'] }}</p>
                </details>
            @endforeach
        </div>
    </section>

    @if ($store->discordUrl())
        <section class="mx-auto mt-20 max-w-7xl px-4 sm:px-6">
            <div class="flex flex-col items-start justify-between gap-6 rounded-3xl bg-ocean-600 px-8 py-10 text-white sm:flex-row sm:items-center sm:px-12">
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight">Ficou com alguma dúvida?</h2>
                    <p class="mt-2 max-w-lg text-ocean-100">Nossa equipe responde no Discord. Informe o código do pedido para agilizar o atendimento.</p>
                </div>
                <a href="{{ $store->discordUrl() }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex h-12 shrink-0 items-center gap-2 rounded-xl bg-white px-6 text-sm font-semibold text-ocean-700 transition hover:bg-ocean-50">
                    <x-icon name="discord" class="size-[18px]" /> Abrir o Discord
                </a>
            </div>
        </section>
    @endif
</x-layouts.store>
