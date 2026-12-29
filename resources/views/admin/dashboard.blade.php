<x-layouts.admin title="Dashboard">
    <x-admin.page-header title="Olá, {{ strtok(auth('admin')->user()->name, ' ') }}" subtitle="Visão geral da loja {{ $store->name() }}.">
        @if ($can('products'))
            <x-slot:actions>
                <x-ui.button :href="route('admin.products.create')" size="sm" icon="plus">Novo produto</x-ui.button>
            </x-slot:actions>
        @endif
    </x-admin.page-header>

    @if ($stats === [] && ! $recentLogs && ! $recentProducts)
        <div class="admin-card admin-empty-state">
            <x-icon name="layout-dashboard" />
            <p>Use o menu ao lado para abrir as áreas liberadas para você.</p>
        </div>
    @endif

    @if ($stats !== [])
        <section class="admin-stats" aria-label="Resumo">
            @foreach ($stats as $stat)
                <a href="{{ route($stat['route']) }}" class="admin-stat">
                    <span class="admin-stat__icon"><x-icon :name="$stat['icon']" /></span>
                    <span class="admin-stat__value">{{ number_format($stat['value'], 0, ',', '.') }}@if ($stat['total'] !== null)<small>/ {{ $stat['total'] }}</small>@endif</span>
                    <span class="admin-stat__label">{{ $stat['label'] }}</span>
                </a>
            @endforeach
        </section>
    @endif

    @if ($securityWarnings && auth('admin')->user()->isOwner())
        <div class="admin-alert admin-alert--danger">
            <x-icon name="shield-alert" />
            <span>
                <strong>Configuração do servidor a revisar:</strong>
                @foreach ($securityWarnings as $warning)
                    <br>• {{ $warning }}
                @endforeach
            </span>
        </div>
    @endif

    @if ($notificationFailures > 0)
        <div class="admin-alert admin-alert--danger">
            <x-icon name="webhook" />
            <span><strong>{{ $notificationFailures }} aviso(s) de pedido não chegaram ao Discord.</strong>
                Abra o pedido em <a href="{{ route('admin.orders.index') }}">Pedidos</a> para ver o motivo e reenviar.</span>
        </div>
    @endif

    @if ($missingWebhooks->isNotEmpty())
        <div class="admin-alert admin-alert--warning">
            <x-icon name="triangle-alert" />
            <span>
                <strong>Webhook(s) do Discord não configurado(s):</strong> {{ $missingWebhooks->join(', ', ' e ') }}.
                @if ($can('webhooks'))
                    <a href="{{ route('admin.webhooks.edit') }}">Configurar</a>
                @else
                    Peça ao Dono para configurar.
                @endif
            </span>
        </div>
    @endif

    <div class="admin-grid-2">
        @if ($recentLogs !== null)
        <section class="admin-card">
            <header class="admin-card__head">
                <h2>Atividade recente</h2>
                <a href="{{ route('admin.logs.index') }}" class="link-arrow">Ver todos <x-icon name="arrow-right" /></a>
            </header>
            @if ($recentLogs->isEmpty())
                <p class="admin-empty">Nenhuma atividade registrada ainda.</p>
            @else
                <ul class="admin-timeline">
                    @foreach ($recentLogs as $log)
                        <li class="admin-timeline__item tone-{{ \App\Support\AuditEvents::tone($log->event) }}">
                            <span class="admin-timeline__dot" aria-hidden="true"></span>
                            <div>
                                <p>{{ $log->description }}</p>
                                <small>{{ $log->admin?->name ?? 'Sistema' }} · <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->diffForHumans() }}</time></small>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        @endif

        @if ($recentProducts !== null)
        <section class="admin-card">
            <header class="admin-card__head">
                <h2>Produtos atualizados</h2>
                <a href="{{ route('admin.products.index') }}" class="link-arrow">Ver todos <x-icon name="arrow-right" /></a>
            </header>
            <ul class="admin-mini-list">
                @foreach ($recentProducts as $product)
                    <li>
                        <a href="{{ route('admin.products.edit', $product) }}">
                            <span>
                                <strong>{{ $product->name }}</strong>
                                <small>{{ $product->category->fullName() }}</small>
                            </span>
                            <span class="admin-money">{{ \App\Support\Points::format($product->price_cents) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
        @endif
    </div>
</x-layouts.admin>
