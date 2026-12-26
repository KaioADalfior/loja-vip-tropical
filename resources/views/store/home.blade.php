<x-layouts.store>
    @php
        [$taglineMain, $taglineAccent] = $banner->titleParts();
    @endphp

    {{-- ===================== HERO ===================== --}}
    <section class="hero" aria-labelledby="hero-title" data-hero>
        <div class="hero__media" aria-hidden="true">
            <picture>
                <source media="(max-width: 900px)" srcset="{{ $banner->imageSmallUrl() }}" @if (str_ends_with($banner->imageSmallUrl(), '.webp')) type="image/webp" @endif>
                <source srcset="{{ $banner->imageUrl() }}" @if (str_ends_with($banner->imageUrl(), '.webp')) type="image/webp" @endif>
                <img src="{{ $banner->imageFallbackUrl() }}" alt="" class="hero__img" fetchpriority="high" decoding="async" data-hero-img>
            </picture>
            <div class="hero__shade"></div>
            <div class="hero__sweep"></div>
            <div class="hero__sun" aria-hidden="true"></div>
            <div class="hero__fronds hero__fronds--left"></div>
            <div class="hero__fronds hero__fronds--right"></div>
        </div>

        <div class="container hero__inner">
            <div class="hero__content">
                <p class="hero__kicker hero__anim" style="--d: 0">
                    <span class="hero__script">Bem-vindo à Tropical</span>
                    <span class="tag-chip">Loja oficial · {{ $store->name() }}</span>
                </p>

                <h1 id="hero-title" class="hero__title hero__anim" style="--d: 1">
                    {{ $taglineMain }}
                    @if ($taglineAccent)
                        <span class="hero__title-accent">{{ $taglineAccent }}</span>
                    @endif
                </h1>

                @if ($banner->subtitle)
                    <p class="hero__subtitle hero__anim" style="--d: 2">{{ $banner->subtitle }}</p>
                @endif

                <div class="hero__actions hero__anim" style="--d: 3">
                    <x-ui.button :href="route('products.index')" size="lg" icon-end="arrow-right">Explorar produtos</x-ui.button>
                    <x-ui.button :href="route('vip')" variant="ghost" size="lg" icon="crown">Ver planos VIP</x-ui.button>
                </div>

                <ul class="hero__chips hero__anim" style="--d: 4" aria-label="Destaques da loja">
                    <li><x-icon name="layers-2" /> {{ count($categories) }} categorias</li>
                    <li><x-icon name="crown" /> Planos VIP</li>
                    <li><x-icon name="shield-check" /> Itens 100% virtuais</li>
                </ul>
            </div>
        </div>

        <a href="#destaques" class="hero__scroll" aria-label="Rolar para os produtos">
            <span></span>
        </a>
        <svg class="hero__wave" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <path d="M0 48 C 180 18 360 18 540 40 S 900 72 1080 46 S 1320 14 1440 34 L1440 80 L0 80 Z" />
        </svg>
    </section>

    {{-- ===================== CATEGORIAS ===================== --}}
    @if ($categories)
        <section class="section section--tight cat-tiles" aria-labelledby="categorias-title">
            <div class="container">
                <div class="tropical-heading">
                    <span class="tropical-heading__script">Escolha o seu estilo</span>
                    <h2 id="categorias-title" class="tropical-heading__title">Categorias</h2>
                </div>
                <ul class="cat-tiles__grid">
                    @foreach ($categories as $category)
                        <li data-reveal style="--stagger: {{ $loop->index }}">
                            <a href="{{ route('products.index', ['categoria' => $category->slug]) }}" class="cat-tile">
                                <span class="cat-tile__icon"><x-icon :name="$category->icon" /></span>
                                <span class="cat-tile__name">{{ $category->name }}</span>
                                <span class="cat-tile__count">{{ $category->productCount }} {{ $category->productCount === 1 ? 'item' : 'itens' }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- ===================== VITRINE ===================== --}}
    @php $firstTab = $tabs[0]['slug'] ?? null; @endphp
    <section class="section section--tight shop shop--home" id="destaques" aria-labelledby="vitrine-title" data-shop>
        <h2 id="vitrine-title" class="visually-hidden">Produtos</h2>
        <div class="container shop__layout">
            <x-store.category-sidebar
                mode="tabs"
                :categories="$categories"
                :active="$firstTab"
                :first="($tabs[0]['slug'] ?? null) === 'destaques' ? ['slug' => 'destaques', 'label' => 'Destaques'] : null" />

            <div class="shop__content">
                @forelse ($tabs as $tab)
                    <div class="shop__panel" id="loja-{{ $tab['slug'] }}" data-shop-panel="{{ $tab['slug'] }}" @unless ($loop->first) hidden @endunless>
                        <div class="shop__head">
                            <h3 class="block-title">{{ $tab['title'] }}</h3>
                            <a href="{{ $tab['url'] }}" class="link-arrow">
                                {{ $tab['total'] > count($tab['products']) ? 'Ver todos ('.$tab['total'].')' : 'Abrir no catálogo' }} <x-icon name="arrow-right" />
                            </a>
                        </div>
                        @if ($tab['products'])
                            <div class="pgrid pgrid--wide">
                                @foreach ($tab['products'] as $product)
                                    <x-store.product-card :product="$product" :variant="$loop->index" />
                                @endforeach
                            </div>
                        @else
                            <p class="empty-state">Ainda não há produtos nesta categoria.</p>
                        @endif
                    </div>
                @empty
                    <p class="empty-state">Nenhum produto disponível no momento.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- ===================== PLANOS VIP (resumo) ===================== --}}
    @if ($plans)
        <section class="section vip-teaser" aria-labelledby="vip-teaser-title">
            <div class="vip-teaser__bg" aria-hidden="true"></div>
            <div class="container">
                <div class="tropical-heading tropical-heading--center">
                    <span class="tropical-heading__script">Viva a cidade no topo</span>
                    <h2 id="vip-teaser-title" class="tropical-heading__title">Benefícios VIP</h2>
                    <p class="tropical-heading__text">Prioridade na fila, vagas extras, tags exclusivas e muito mais. Escolha o plano que combina com a sua história.</p>
                </div>
                <div class="vip-teaser__grid">
                    @foreach ($plans as $plan)
                        <article @class(['vip-card', 'vip-card--'.$plan->tier, 'vip-card--featured' => $plan->recommended]) data-reveal style="--stagger: {{ $loop->index }}">
                            @if ($plan->recommended)
                                <span class="vip-card__ribbon"><x-icon name="star" /> Mais escolhido</span>
                            @endif
                            <span class="vip-card__icon"><x-icon :name="$plan->icon" /></span>
                            <h3 class="vip-card__name">{{ $plan->name }}</h3>
                            <p class="vip-card__price">{{ $plan->formattedPrice() }} <small>/ {{ $plan->durationLabel() }}</small></p>
                            <ul class="vip-card__benefits">
                                @foreach (array_slice($plan->benefits, 0, 4) as $benefit)
                                    <li><x-icon name="check" /> {{ $benefit }}</li>
                                @endforeach
                            </ul>
                        </article>
                    @endforeach
                </div>
                <div class="vip-teaser__actions">
                    <x-ui.button :href="route('vip')" size="lg" icon="crown" icon-end="arrow-right">Ver todos os benefícios</x-ui.button>
                </div>
            </div>
        </section>
    @endif

    {{-- ===================== GARANTIAS ===================== --}}
    <section class="section section--tight" aria-label="Como funciona">
        <div class="container">
            <ul class="feature-grid">
                <li class="feature" data-reveal>
                    <span class="feature__badge"><x-icon name="check" class="feature__icon" /></span>
                    <h3 class="feature__title">Ativação acompanhada</h3>
                    <p class="feature__text">A equipe da cidade libera os benefícios direto no seu personagem.</p>
                </li>
                <li class="feature" data-reveal style="--stagger: 1">
                    <span class="feature__badge"><x-icon name="lock" class="feature__icon" /></span>
                    <h3 class="feature__title">Segurança</h3>
                    <p class="feature__text">Itens 100% virtuais, válidos apenas dentro do servidor. Seus dados ficam protegidos.</p>
                </li>
                <li class="feature" data-reveal style="--stagger: 2">
                    <span class="feature__badge"><x-icon name="headset" class="feature__icon" /></span>
                    <h3 class="feature__title">Suporte no Discord</h3>
                    <p class="feature__text">Dúvidas sobre algum item? A equipe responde pelo Discord oficial.</p>
                </li>
            </ul>
        </div>
    </section>


    {{-- ===================== DÚVIDAS E CONTATO ===================== --}}
    <section class="section section--tight help" aria-labelledby="duvidas-title">
        <div class="container help__grid">
            <div class="help__faq">
                <h2 id="duvidas-title" class="visually-hidden">Dúvidas frequentes</h2>
                @foreach ($faq as $item)
                    <details class="panel faq-item" name="faq-home">
                        <summary>{{ $item['q'] }} <x-icon name="chevron-down" /></summary>
                        <p>{{ $item['a'] }}</p>
                    </details>
                @endforeach
                <a href="{{ route('info') }}" class="link-arrow">Mais informações <x-icon name="arrow-right" /></a>
            </div>

            <div class="panel contact-card">
                <h2 class="contact-card__title">Entre em contato</h2>
                <p class="contact-card__text">Fale com a equipe pelas nossas redes.</p>
                <div class="contact-card__links">
                    @if ($store->instagramUrl())
                        <a href="{{ $store->instagramUrl() }}" target="_blank" rel="noopener noreferrer" class="contact-card__link"><x-icon name="instagram" /><span class="visually-hidden">Instagram</span></a>
                    @endif
                    @if ($store->discordUrl())
                        <a href="{{ $store->discordUrl() }}" target="_blank" rel="noopener noreferrer" class="contact-card__link"><x-icon name="discord" /><span class="visually-hidden">Discord</span></a>
                    @endif
                    @if ($store->contactEmail())
                        <a href="mailto:{{ $store->contactEmail() }}" class="contact-card__link"><x-icon name="mail" /><span class="visually-hidden">E-mail</span></a>
                    @endif
                </div>
            </div>
        </div>
    </section>
</x-layouts.store>
