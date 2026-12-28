@php
    $searchValue = request()->routeIs('products.index') && is_string(request()->query('busca'))
        ? \Illuminate\Support\Str::limit(request()->query('busca'), \App\Data\CatalogQuery::MAX_TERM_LENGTH, '')
        : '';
    $customer = auth('customer')->user();
@endphp
<header class="site-header sticky top-0 z-40 border-b border-sand-200 bg-white/90 backdrop-blur transition-shadow data-[scrolled]:shadow-sm data-[scrolled]:shadow-ink-900/5" data-header>
    <div class="mx-auto flex h-[72px] max-w-7xl items-center gap-4 px-4 sm:px-6 lg:gap-8">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="{{ $store->name() }} — página inicial">
            <span class="grid h-11 w-14 place-items-center rounded-xl bg-ink-900">
                <picture>
                    <source srcset="{{ $store->logoUrl() }}" type="image/webp">
                    <img src="{{ $store->logoFallbackUrl() }}" alt="" width="175" height="126" class="h-8 w-auto">
                </picture>
            </span>
            <span class="flex flex-col leading-none">
                <span class="flex items-center gap-1 text-[15px] font-extrabold tracking-tight text-ink-900">
                    {{ $store->get('short_name', 'TROPICAL') }}
                    <x-icon name="verified" class="brand__verified size-4 text-ocean-600" label="Loja oficial verificada" />
                </span>
                <span class="mt-1 text-xs font-medium text-ink-500">Loja oficial</span>
            </span>
        </a>

        <nav class="hidden lg:block" aria-label="Navegação principal">
            <ul class="flex items-center gap-1 text-sm font-semibold">
                <x-store.nav-items class="rounded-lg px-3 py-2 transition" active-class="bg-sand-100 text-ink-950" idle-class="text-ink-600 hover:bg-sand-100 hover:text-ink-950" />
            </ul>
        </nav>

        <div class="ml-auto flex items-center gap-2">
            <form method="GET" action="{{ route('products.index') }}" class="relative hidden md:block" role="search">
                <label for="header-busca" class="sr-only">Buscar produto</label>
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-400" />
                <input type="search" id="header-busca" name="busca" value="{{ $searchValue }}" placeholder="Buscar produtos"
                       maxlength="{{ \App\Data\CatalogQuery::MAX_TERM_LENGTH }}" autocomplete="off" enterkeyhint="search"
                       class="h-10 w-44 rounded-xl border border-sand-200 bg-sand-50 pl-9 pr-3 text-sm placeholder:text-ink-400 focus:border-ocean-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-ocean-100 xl:w-56">
            </form>

            @if ($store->discordUrl())
                <a href="{{ $store->discordUrl() }}" target="_blank" rel="noopener noreferrer"
                   class="hidden size-10 place-items-center rounded-xl text-ink-600 ring-1 ring-sand-200 transition hover:bg-sand-100 hover:text-ink-900 sm:grid"
                   title="Discord">
                    <x-icon name="discord" class="size-[18px]" /><span class="sr-only">Discord</span>
                </a>
            @endif

            @if ($customer)
                <a href="{{ route('topups.index') }}" class="wallet-chip hidden h-10 items-center gap-2 rounded-xl bg-palm-50 px-3 text-sm font-bold text-palm-700 ring-1 ring-palm-100 transition hover:bg-palm-100 sm:inline-flex" title="Seus Tropical Points — doar e ganhar mais">
                    <x-icon name="coins" class="size-[18px]" /> {{ $customer->formattedBalance() }}
                </a>
                <a href="{{ route('account.show') }}" class="account-link grid size-10 shrink-0 place-items-center overflow-hidden rounded-xl bg-ocean-50 text-sm font-bold text-ocean-700 ring-1 ring-sand-200 transition hover:ring-ocean-300" title="Minha conta">
                    @if ($customer->avatarUrl())
                        <img src="{{ $customer->avatarUrl() }}" alt="" width="40" height="40" class="size-full object-cover" referrerpolicy="no-referrer">
                    @else
                        {{ mb_strtoupper(mb_substr($customer->displayName(), 0, 1)) }}
                    @endif
                    <span class="sr-only">Minha conta</span>
                </a>
            @else
                <a href="{{ route('auth.discord', ['voltar' => '/'.ltrim(request()->path(), '/')]) }}" class="login-link inline-flex h-10 items-center gap-2 rounded-xl bg-[#5865F2] px-3 text-sm font-semibold text-white transition hover:bg-[#4752C4] sm:px-4">
                    <x-icon name="discord" class="size-[18px]" /> <span class="hidden sm:inline">Entrar</span><span class="sr-only sm:hidden">Entrar com Discord</span>
                </a>
            @endif

            <livewire:cart-counter />

            <button type="button" class="grid size-10 place-items-center rounded-xl text-ink-700 ring-1 ring-sand-200 lg:hidden" data-menu-open aria-controls="menu-mobile" aria-expanded="false">
                <x-icon name="menu" class="size-5" /><span class="sr-only">Abrir menu</span>
            </button>
        </div>
    </div>
</header>

{{-- Menu do celular --}}
<div class="group fixed inset-0 z-50 lg:hidden" id="menu-mobile" data-drawer hidden>
    <div class="absolute inset-0 bg-ink-950/40 opacity-0 transition-opacity duration-200 group-data-[open]:opacity-100" data-menu-close></div>
    <div class="absolute inset-y-0 right-0 flex w-full max-w-xs translate-x-full flex-col gap-6 bg-white p-5 shadow-2xl transition-transform duration-200 group-data-[open]:translate-x-0" role="dialog" aria-modal="true" aria-label="Menu">
        <div class="flex items-center justify-between">
            <span class="text-sm font-bold text-ink-500">Menu</span>
            <button type="button" class="grid size-10 place-items-center rounded-xl ring-1 ring-sand-200" data-menu-close>
                <x-icon name="x" class="size-5" /><span class="sr-only">Fechar menu</span>
            </button>
        </div>
        <form method="GET" action="{{ route('products.index') }}" class="relative" role="search">
            <label for="drawer-busca" class="sr-only">Buscar produto</label>
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-400" />
            <input type="search" id="drawer-busca" name="busca" placeholder="Buscar produtos" maxlength="{{ \App\Data\CatalogQuery::MAX_TERM_LENGTH }}" autocomplete="off" enterkeyhint="search" class="input pl-9">
        </form>
        @if ($customer)
            <div class="rounded-2xl bg-sand-100 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-500">Seus Tropical Points</p>
                <p class="mt-1 text-2xl font-extrabold tracking-tight text-ink-950">{{ $customer->formattedBalance() }}</p>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <x-ui.button :href="route('topups.index')" size="sm" icon="heart">Doar</x-ui.button>
                    <x-ui.button :href="route('account.show')" variant="secondary" size="sm" icon="user">Minha conta</x-ui.button>
                </div>
            </div>
        @else
            <x-ui.button :href="route('auth.discord', ['voltar' => '/'.ltrim(request()->path(), '/')])" icon="discord" block>Entrar com Discord</x-ui.button>
        @endif
        <nav aria-label="Navegação mobile">
            <ul class="space-y-1 text-[15px] font-semibold">
                <x-store.nav-items class="block rounded-xl px-3 py-2.5" active-class="bg-ocean-50 text-ocean-700" idle-class="text-ink-700 hover:bg-sand-100" />
            </ul>
        </nav>
        @if ($customer)
            <form method="POST" action="{{ route('auth.logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-3 py-2.5 text-[15px] font-semibold text-ink-600 hover:bg-sand-100"><x-icon name="log-out" class="size-[18px]" /> Sair</button>
            </form>
        @endif
        @if ($store->discordUrl())
            <x-ui.button :href="$store->discordUrl()" variant="secondary" icon="discord" external block class="mt-auto">Comunidade no Discord</x-ui.button>
        @endif
    </div>
</div>
