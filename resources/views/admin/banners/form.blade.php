@php $editing = $banner->exists; @endphp
<x-layouts.admin :title="$editing ? 'Editar banner' : 'Novo banner'">
    <x-admin.page-header :title="$editing ? 'Editar banner' : 'Novo banner'" :back="route('admin.banners.index')" />

    <form method="POST" enctype="multipart/form-data" class="admin-form admin-form--split" action="{{ $editing ? route('admin.banners.update', $banner) : route('admin.banners.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="admin-form__main">
            <section class="admin-card">
                <h2 class="admin-card__title">Imagem</h2>
                <x-admin.field name="image" label="Imagem do banner" :required="! $editing" hint="JPG, PNG ou WEBP até 6 MB, com pelo menos 1200 px de largura (recomendado 2560 × 1280). Deixe o lado esquerdo mais escuro para o texto ficar legível.">
                    <x-admin.image-input name="image" wide :current="$editing ? \App\Services\Settings\StoreSettings::assetUrl($banner->image) : null" />
                </x-admin.field>
            </section>
            <section class="admin-card">
                <h2 class="admin-card__title">Textos</h2>
                <x-admin.field name="title" label="Frase principal" required hint="A segunda frase (após o ponto) aparece em azul. Ex.: “A cidade não dorme. Seu nome também não precisa.”">
                    <input type="text" id="title" name="title" value="{{ old('title', $banner->title) }}" required maxlength="160">
                </x-admin.field>
                <x-admin.field name="subtitle" label="Subtítulo">
                    <input type="text" id="subtitle" name="subtitle" value="{{ old('subtitle', $banner->subtitle) }}" maxlength="255">
                </x-admin.field>
            </section>
        </div>
        <aside class="admin-form__side">
            <section class="admin-card">
                <h2 class="admin-card__title">Publicação</h2>
                <x-admin.toggle name="is_active" label="Ativo" :checked="$banner->is_active" />
                <x-admin.field name="sort_order" label="Ordem" hint="O menor número ativo é exibido.">
                    <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $banner->sort_order) }}" min="0" max="65535">
                </x-admin.field>
            </section>
            <div class="admin-form__actions">
                <x-ui.button type="submit" icon="check">{{ $editing ? 'Salvar alterações' : 'Criar banner' }}</x-ui.button>
                <x-ui.button :href="route('admin.banners.index')" variant="ghost">Cancelar</x-ui.button>
            </div>
        </aside>
    </form>
</x-layouts.admin>
