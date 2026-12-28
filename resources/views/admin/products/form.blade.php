@php
    $editing = $product->exists;
    $benefits = old('benefits', implode("\n", $product->benefits ?? []));
    $details = old('details', collect($product->details ?? [])->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n"));
    if (is_array($benefits)) { $benefits = implode("\n", $benefits); }
    if (is_array($details)) { $details = collect($details)->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n"); }
@endphp
<x-layouts.admin :title="$editing ? 'Editar produto' : 'Novo produto'">
    <x-admin.page-header :title="$editing ? 'Editar produto' : 'Novo produto'" :subtitle="$editing ? $product->name : 'Cadastre um item demonstrativo da loja.'" :back="route('admin.products.index')">
        @if ($editing)
            <x-slot:actions>
                <x-ui.button :href="route('products.show', $product->slug)" variant="ghost" size="sm" icon="eye" external>Ver na loja</x-ui.button>
            </x-slot:actions>
        @endif
    </x-admin.page-header>

    <form method="POST" enctype="multipart/form-data" class="admin-form admin-form--split"
          action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="admin-form__main">
            <section class="admin-card">
                <h2 class="admin-card__title">Informações</h2>

                <x-admin.field name="name" label="Nome" required>
                    <input type="text" id="name" name="name" value="{{ old('name', $product->name) }}" required maxlength="120" data-slug-source>
                </x-admin.field>

                <x-admin.field name="slug" label="Identificador na URL" hint="Gerado automaticamente a partir do nome. Use apenas letras minúsculas, números e hífens.">
                    <div class="admin-input-prefix"><span>/produtos/</span><input type="text" id="slug" name="slug" value="{{ old('slug', $product->slug) }}" maxlength="120" pattern="[a-z0-9\-]+" data-slug-target></div>
                </x-admin.field>

                <x-admin.field name="summary" label="Resumo" required hint="Frase curta exibida no card do produto (até 255 caracteres).">
                    <input type="text" id="summary" name="summary" value="{{ old('summary', $product->summary) }}" required maxlength="255">
                </x-admin.field>

                <x-admin.field name="description" label="Descrição completa" required hint="Aceita formatação simples: **negrito**, listas com “- item” e linha separadora com “---”.">
                    <textarea id="description" name="description" rows="5" required maxlength="5000">{{ old('description', $product->description) }}</textarea>
                </x-admin.field>

                <div class="admin-row">
                    <x-admin.field name="benefits" label="Benefícios" hint="Um benefício por linha (até 12).">
                        <textarea id="benefits" name="benefits" rows="6">{{ $benefits }}</textarea>
                    </x-admin.field>
                    <x-admin.field name="details" label="Informações adicionais" hint="Uma por linha no formato “Rótulo: valor”. Ex.: Lugares: 4">
                        <textarea id="details" name="details" rows="6">{{ $details }}</textarea>
                    </x-admin.field>
                </div>
            </section>
        </div>

        <aside class="admin-form__side">
            <section class="admin-card">
                <h2 class="admin-card__title">Publicação</h2>
                <x-admin.toggle name="is_active" label="Ativo na loja" :checked="$product->is_active" hint="Produtos inativos não aparecem para os jogadores." />
                <x-admin.toggle name="is_featured" label="Destaque na página inicial" :checked="$product->is_featured" />

                <x-admin.field name="category_id" label="Categoria" required>
                    <div class="field field--select">
                        <x-icon name="folder" class="field__icon" />
                        <select id="category_id" name="category_id" required>
                            <option value="">Selecione…</option>
                            @foreach ($categories as $category)
                                @if ($category->children->isEmpty())
                                    <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' (inativa)' }}</option>
                                @else
                                    <optgroup label="{{ $category->name }}{{ $category->is_active ? '' : ' (inativa)' }}">
                                        <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->name }} (geral)</option>
                                        @foreach ($category->children as $child)
                                            <option value="{{ $child->id }}" @selected((int) old('category_id', $product->category_id) === $child->id)>{{ $child->name }}{{ $child->is_active ? '' : ' (inativa)' }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </x-admin.field>

                <x-admin.field name="price" label="Preço (Tropical Points)" required hint="Pode ter centavos. Ex.: 90 ou 69,90 (1 TPP = R$ 1 doado).">
                    <div class="admin-input-prefix"><span>TPP</span><input type="text" id="price" name="price" inputmode="decimal" value="{{ old('price', $editing ? \App\Support\Points::toInput($product->price_cents) : '') }}" required maxlength="10" placeholder="0"></div>
                </x-admin.field>
                @error('price_cents')<p class="admin-field__error">{{ $message }}</p>@enderror

                <x-admin.field name="compare_price" label="Preço original “De” (opcional)" hint="Aparece riscado, com o selo de desconto (ex.: -31%). Deixe vazio se não houver promoção.">
                    <div class="admin-input-prefix"><span>TPP</span><input type="text" id="compare_price" name="compare_price" inputmode="decimal" value="{{ old('compare_price', $product->compare_price_cents ? \App\Support\Points::toInput($product->compare_price_cents) : '') }}" maxlength="10" placeholder="0"></div>
                </x-admin.field>
                @error('compare_price_cents')<p class="admin-field__error">{{ $message }}</p>@enderror

                <div class="admin-row">
                    <x-admin.field name="badge" label="Selo" hint="Ex.: Novo">
                        <input type="text" id="badge" name="badge" value="{{ old('badge', $product->badge) }}" maxlength="40">
                    </x-admin.field>
                    <x-admin.field name="sort_order" label="Ordem">
                        <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $product->sort_order) }}" min="0" max="65535">
                    </x-admin.field>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card__title">Imagem</h2>
                <x-admin.field name="image" label="Imagem do produto" hint="JPG, PNG ou WEBP, até 4 MB. Sem imagem, a loja usa uma arte ilustrativa.">
                    <x-admin.image-input name="image" :current="$product->image ? asset($product->image) : null" removable />
                </x-admin.field>
            </section>

            <div class="admin-form__actions">
                <x-ui.button type="submit" icon="check">{{ $editing ? 'Salvar alterações' : 'Cadastrar produto' }}</x-ui.button>
                <x-ui.button :href="route('admin.products.index')" variant="ghost">Cancelar</x-ui.button>
            </div>
        </aside>
    </form>
</x-layouts.admin>
