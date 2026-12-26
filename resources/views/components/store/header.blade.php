<header class="site-header" data-header>
    <div class="container site-header__inner">
        <a href="{{ route('home') }}" class="brand" aria-label="{{ $store->name() }} — página inicial">
            <picture>
                <source srcset="{{ $store->logoUrl() }}" type="image/webp">
                <img src="{{ $store->logoFallbackUrl() }}" alt="" width="175" height="126" class="brand__logo">
            </picture>
            <span class="brand__name">{{ $store->get('short_name', 'TROPICAL') }}</span>
            <x-icon name="verified" class="brand__verified" label="Loja oficial verificada" />
        </a>

        <form method="GET" action="{{ route('products.index') }}" class="header-search" role="search">
            <label for="header-busca" class="visually-hidden">Buscar produto</label>
            <input type="search" id="header-busca" name="busca" placeholder="Buscar produto" maxlength="{{ \App\Data\CatalogQuery::MAX_TERM_LENGTH }}" autocomplete="off" enterkeyhint="search"
                   value="{{ request()->routeIs('products.index') && is_string(request()->query('busca')) ? \Illuminate\Support\Str::limit(request()->query('busca'), \App\Data\CatalogQuery::MAX_TERM_LENGTH, '') : '' }}">
            <button type="submit" class="header-search__btn"><x-icon name="search" /><span class="visually-hidden">Buscar</span></button>
        </form>

        <nav class="main-nav" aria-label="Navegação principal">
            <ul class="main-nav__list">
                <x-store.nav-items class="main-nav__link" />
            </ul>
        </nav>

        <div class="site-header__actions">
            <a href="{{ route('cart.show') }}" @class(['cart-btn', 'is-active' => request()->routeIs('cart.*', 'checkout.*')]) aria-label="Carrinho{{ $cartCount ? ' ('.$cartCount.' '.($cartCount === 1 ? 'item' : 'itens').')' : '' }}">
                <x-icon name="shopping-cart" />
                @if ($cartCount)
                    <span class="cart-btn__count" aria-hidden="true">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
                @endif
            </a>

            @if ($store->discordUrl())
                <x-ui.button :href="$store->discordUrl()" variant="primary" size="sm" icon="discord" external class="site-header__discord">
                    Discord
                </x-ui.button>
            @endif

            <button type="button" class="menu-toggle" data-menu-open aria-controls="menu-mobile" aria-expanded="false">
                <x-icon name="menu" />
                <span class="visually-hidden">Abrir menu</span>
            </button>
        </div>
    </div>
</header>

{{-- Menu mobile (gaveta lateral) --}}
<div class="drawer" id="menu-mobile" data-drawer hidden>
    <div class="drawer__backdrop" data-menu-close></div>
    <div class="drawer__panel" role="dialog" aria-modal="true" aria-label="Menu">
        <div class="drawer__head">
            <span class="eyebrow">Menu</span>
            <button type="button" class="menu-toggle" data-menu-close>
                <x-icon name="x" />
                <span class="visually-hidden">Fechar menu</span>
            </button>
        </div>
        <form method="GET" action="{{ route('products.index') }}" class="header-search header-search--drawer" role="search">
            <label for="drawer-busca" class="visually-hidden">Buscar produto</label>
            <input type="search" id="drawer-busca" name="busca" placeholder="Buscar produto" maxlength="{{ \App\Data\CatalogQuery::MAX_TERM_LENGTH }}" autocomplete="off" enterkeyhint="search">
            <button type="submit" class="header-search__btn"><x-icon name="search" /><span class="visually-hidden">Buscar</span></button>
        </form>
        <nav aria-label="Navegação mobile">
            <ul class="drawer__list">
                <x-store.nav-items class="drawer__link" />
            </ul>
        </nav>
        @if ($store->discordUrl())
            <x-ui.button :href="$store->discordUrl()" variant="primary" icon="discord" external class="drawer__cta">
                Entrar no Discord
            </x-ui.button>
        @endif
    </div>
</div>
