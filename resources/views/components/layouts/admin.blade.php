@props(['title' => 'Painel'])
@php
    $admin = auth('admin')->user();
    // Cada item aparece só para quem tem a área (o Dono vê tudo). "Equipe" é só do Dono.
    $nav = array_values(array_filter([
        ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'icon' => 'layout-dashboard', 'label' => 'Dashboard', 'area' => null],
        ['route' => 'admin.orders.index', 'match' => 'admin.orders.*', 'icon' => 'receipt', 'label' => 'Pedidos', 'area' => 'orders'],
        ['route' => 'admin.customers.index', 'match' => 'admin.customers.*', 'icon' => 'users', 'label' => 'Jogadores', 'area' => 'customers'],
        ['route' => 'admin.topups.index', 'match' => 'admin.topups.*', 'icon' => 'heart', 'label' => 'Doações', 'area' => 'topups'],
        ['route' => 'admin.products.index', 'match' => 'admin.products.*', 'icon' => 'package', 'label' => 'Produtos', 'area' => 'products'],
        ['route' => 'admin.categories.index', 'match' => 'admin.categories.*', 'icon' => 'folder', 'label' => 'Categorias', 'area' => 'categories'],
        ['route' => 'admin.plans.index', 'match' => 'admin.plans.*', 'icon' => 'crown', 'label' => 'Planos VIP', 'area' => 'plans'],
        ['route' => 'admin.banners.index', 'match' => 'admin.banners.*', 'icon' => 'image', 'label' => 'Banners', 'area' => 'banners'],
        ['route' => 'admin.logs.index', 'match' => 'admin.logs.*', 'icon' => 'scroll-text', 'label' => 'Logs', 'area' => 'logs'],
        ['route' => 'admin.coupons.index', 'match' => 'admin.coupons.*', 'icon' => 'ticket', 'label' => 'Cupons', 'area' => 'coupons'],
        ['route' => 'admin.credits.edit', 'match' => 'admin.credits.*', 'icon' => 'gift', 'label' => 'Doações e bônus', 'area' => 'credits'],
        ['route' => 'admin.webhooks.edit', 'match' => 'admin.webhooks.*', 'icon' => 'webhook', 'label' => 'Webhooks', 'area' => 'webhooks'],
        ['route' => 'admin.settings.edit', 'match' => 'admin.settings.*', 'icon' => 'settings', 'label' => 'Configurações', 'area' => 'settings'],
        $admin?->isOwner() ? ['route' => 'admin.team.index', 'match' => 'admin.team.*', 'icon' => 'shield', 'label' => 'Equipe', 'area' => null] : null,
    ], fn ($item) => $item && ($item['area'] === null || $admin?->canAccess($item['area']))));
@endphp
<!DOCTYPE html>
<html lang="pt-BR" class="admin-scale">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Painel · {{ $store->name() }}</title>
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('images/brand/favicon-48.png') }}">
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">document.documentElement.classList.add('js')</script>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin">
    <a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

    <aside class="admin-sidebar" id="admin-menu" data-admin-sidebar>
        <a href="{{ route('admin.dashboard') }}" class="admin-sidebar__brand">
            <span class="admin-sidebar__logo"><img src="{{ $store->logoUrl() }}" alt="{{ $store->name() }}" width="175" height="126"></span>
            <span class="admin-sidebar__name"><strong>{{ $store->get('short_name', 'TROPICAL') }}</strong><small>Painel da loja</small></span>
        </a>

        <nav aria-label="Menu do painel">
            <ul class="admin-nav">
                @foreach ($nav as $item)
                    @php $active = request()->routeIs($item['match']); @endphp
                    <li>
                        <a href="{{ route($item['route']) }}" @class(['admin-nav__link', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
                            <x-icon :name="$item['icon']" /> {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="admin-sidebar__footer">
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="admin-nav__link">
                <x-icon name="external-link" /> Ver loja
            </a>
        </div>
    </aside>
    <div class="admin-backdrop" data-admin-backdrop hidden></div>

    <div class="admin-main">
        <header class="admin-topbar">
            <button type="button" class="admin-topbar__menu" data-admin-menu aria-controls="admin-menu" aria-expanded="false">
                <x-icon name="menu" /><span class="visually-hidden">Abrir menu</span>
            </button>

            @if ($store->isDemo())
                <span class="admin-topbar__demo"><x-icon name="info" /> Loja em modo demonstrativo (pagamentos desligados)</span>
            @else
                <span class="admin-topbar__demo is-live"><x-icon name="circle-check" /> Pagamentos ativos (InfinitePay)</span>
            @endif

            <div class="admin-topbar__user">
                <span class="admin-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span>
                <span class="admin-topbar__who">
                    <strong>{{ $admin->name }}</strong>
                    <small>{{ \App\Models\Admin::ROLES[$admin->role] ?? $admin->role }}</small>
                </span>
                <a href="{{ route('admin.password.edit') }}" @class(['admin-icon-btn', 'is-active' => request()->routeIs('admin.password.*')]) title="Minha senha">
                    <x-icon name="key-round" /><span class="visually-hidden">Minha senha</span>
                </a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="admin-icon-btn" title="Sair">
                        <x-icon name="log-out" /><span class="visually-hidden">Sair</span>
                    </button>
                </form>
            </div>
        </header>

        <main id="conteudo" class="admin-content" tabindex="-1">
            <x-admin.flash />
            {{ $slot }}
        </main>
    </div>

    {{-- Diálogo de confirmação reutilizável (exclusões) --}}
    <dialog class="admin-dialog" data-confirm-dialog aria-labelledby="confirm-title">
        <form method="dialog" class="admin-dialog__box">
            <span class="admin-dialog__icon"><x-icon name="triangle-alert" /></span>
            <h2 id="confirm-title" class="admin-dialog__title">Confirmar exclusão</h2>
            <p class="admin-dialog__text" data-confirm-text>Esta ação não pode ser desfeita.</p>
            <div class="admin-dialog__actions">
                <button value="cancel" class="btn btn--ghost btn--sm"><span>Cancelar</span></button>
                <button value="confirm" class="btn btn--danger btn--sm" data-confirm-ok><span>Excluir</span></button>
            </div>
        </form>
    </dialog>
</body>
</html>
