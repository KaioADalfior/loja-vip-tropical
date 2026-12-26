<x-layouts.admin title="Banners">
    <x-admin.page-header title="Banners" subtitle="O primeiro banner ativo (pela ordem) é exibido no topo da página inicial.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.banners.create')" size="sm" icon="plus">Novo banner</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="admin-banner-list">
        @forelse ($banners as $banner)
            <article class="admin-card admin-banner">
                <div class="admin-banner__img">
                    <img src="{{ \App\Services\Settings\StoreSettings::assetUrl($banner->image_small ?: $banner->image) }}" alt="" loading="lazy">
                    @if ($banner->id === $liveId)<span class="admin-badge is-accent admin-banner__live">No ar</span>@endif
                </div>
                <div class="admin-banner__body">
                    <h2>{{ $banner->title }}</h2>
                    @if ($banner->subtitle)<p>{{ $banner->subtitle }}</p>@endif
                    <div class="admin-plan__badges">
                        <span @class(['admin-badge', 'is-on' => $banner->is_active])>{{ $banner->is_active ? 'Ativo' : 'Inativo' }}</span>
                        <span class="admin-badge">Ordem {{ $banner->sort_order }}</span>
                    </div>
                </div>
                <div class="admin-banner__actions">
                    <x-ui.button :href="route('admin.banners.edit', $banner)" variant="ghost" size="sm" icon="pencil">Editar</x-ui.button>
                    <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" data-confirm="Excluir este banner?">
                        @csrf @method('DELETE')
                        <button type="submit" class="admin-icon-btn is-danger" title="Excluir"><x-icon name="trash-2" /><span class="visually-hidden">Excluir banner</span></button>
                    </form>
                </div>
            </article>
        @empty
            <div class="admin-card admin-empty-state"><x-icon name="image" /><p>Nenhum banner cadastrado. A loja está usando a arte padrão.</p></div>
        @endforelse
    </div>
</x-layouts.admin>
