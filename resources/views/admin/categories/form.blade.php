@php $editing = $category->exists; @endphp
<x-layouts.admin :title="$editing ? 'Editar categoria' : 'Nova categoria'">
    <x-admin.page-header :title="$editing ? 'Editar categoria' : 'Nova categoria'" :subtitle="$editing ? $category->name : 'Ex.: Carro VIP, Carro Blindado, Mansão, Helicópteros.'" :back="route('admin.categories.index')" />

    <form method="POST" class="admin-form admin-form--split"
          action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="admin-form__main">
            <section class="admin-card">
                <h2 class="admin-card__title">Informações</h2>
                <x-admin.field name="parent_id" label="Categoria principal"
                    hint="{{ $editing && $category->children_count ? 'Esta categoria possui subcategorias, por isso continua como principal.' : 'Deixe em “Nenhuma” para criar uma categoria principal. Ex.: Carros → Carros Importados.' }}">
                    <div class="field field--select">
                        <x-icon name="folder" class="field__icon" />
                        <select id="parent_id" name="parent_id" @disabled($editing && $category->children_count)>
                            <option value="">Nenhuma (categoria principal)</option>
                            @foreach ($parents as $parent)
                                <option value="{{ $parent->id }}" @selected((int) old('parent_id', $category->parent_id) === $parent->id)>{{ $parent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-admin.field>

                <x-admin.field name="name" label="Nome" required>
                    <input type="text" id="name" name="name" value="{{ old('name', $category->name) }}" required maxlength="80" data-slug-source>
                </x-admin.field>
                <x-admin.field name="slug" label="Identificador na URL" hint="Gerado automaticamente a partir do nome.">
                    <div class="admin-input-prefix"><span>?categoria=</span><input type="text" id="slug" name="slug" value="{{ old('slug', $category->slug) }}" maxlength="80" pattern="[a-z0-9\-]+" data-slug-target></div>
                </x-admin.field>
                <x-admin.field name="description" label="Descrição" hint="Frase curta exibida no card da categoria.">
                    <input type="text" id="description" name="description" value="{{ old('description', $category->description) }}" maxlength="255">
                </x-admin.field>
                <x-admin.field name="icon" label="Ícone" required for="icon-picker">
                    <x-admin.icon-picker name="icon" :value="$category->icon" />
                </x-admin.field>
            </section>
        </div>

        <aside class="admin-form__side">
            <section class="admin-card">
                <h2 class="admin-card__title">Publicação</h2>
                <x-admin.toggle name="is_active" label="Ativa na loja" :checked="$category->is_active" hint="Categorias inativas escondem todos os seus produtos." />
                <x-admin.field name="sort_order" label="Ordem de exibição">
                    <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $category->sort_order) }}" min="0" max="65535">
                </x-admin.field>
            </section>
            <div class="admin-form__actions">
                <x-ui.button type="submit" icon="check">{{ $editing ? 'Salvar alterações' : 'Criar categoria' }}</x-ui.button>
                <x-ui.button :href="route('admin.categories.index')" variant="ghost">Cancelar</x-ui.button>
            </div>
        </aside>
    </form>

</x-layouts.admin>
