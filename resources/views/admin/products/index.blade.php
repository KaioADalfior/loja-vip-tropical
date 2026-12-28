<x-layouts.admin title="Produtos">
    <x-admin.page-header title="Produtos" subtitle="{{ $products->total() }} produto(s) encontrados.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.products.create')" size="sm" icon="plus">Novo produto</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    <form method="GET" class="admin-filters" role="search">
        <div class="field field--search">
            <x-icon name="search" class="field__icon" />
            <label for="busca" class="visually-hidden">Buscar</label>
            <input type="search" id="busca" name="busca" value="{{ $filters['search'] }}" placeholder="Buscar produto" maxlength="60">
        </div>
        <div class="field field--select">
            <x-icon name="folder" class="field__icon" />
            <label for="categoria" class="visually-hidden">Categoria</label>
            <select id="categoria" name="categoria" data-autosubmit>
                <option value="">Todas as categorias</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['categoryId'] === $category->id)>{{ $category->name }}</option>
                    @foreach ($category->children as $child)
                        <option value="{{ $child->id }}" @selected($filters['categoryId'] === $child->id)>&nbsp;&nbsp;└ {{ $child->name }}</option>
                    @endforeach
                @endforeach
            </select>
        </div>
        <div class="field field--select">
            <x-icon name="list-filter" class="field__icon" />
            <label for="status" class="visually-hidden">Situação</label>
            <select id="status" name="status" data-autosubmit>
                <option value="">Todas as situações</option>
                <option value="ativos" @selected($filters['status'] === 'ativos')>Ativos</option>
                <option value="inativos" @selected($filters['status'] === 'inativos')>Inativos</option>
            </select>
        </div>
        <x-ui.button type="submit" variant="ghost" size="sm" icon="search">Filtrar</x-ui.button>
    </form>

    @if ($products->isEmpty())
        <div class="admin-card admin-empty-state">
            <x-icon name="package" />
            <p>Nenhum produto encontrado.</p>
            <x-ui.button :href="route('admin.products.create')" size="sm" icon="plus">Cadastrar produto</x-ui.button>
        </div>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Produto</th>
                        <th scope="col">Categoria</th>
                        <th scope="col" class="num">Preço</th>
                        <th scope="col" class="num" title="Visualizações nos últimos 30 dias">Visitas (30d)</th>
                        <th scope="col">Situação</th>
                        <th scope="col" class="actions"><span class="visually-hidden">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        <tr>
                            <td>
                                <div class="admin-cell-product">
                                    <span class="admin-thumb">
                                        @if ($product->image)
                                            <img src="{{ asset($product->image) }}" alt="" loading="lazy">
                                        @else
                                            <x-icon :name="$product->category->icon" />
                                        @endif
                                    </span>
                                    <span>
                                        <strong>{{ $product->name }}</strong>
                                        <small>/{{ $product->slug }}</small>
                                    </span>
                                </div>
                            </td>
                            <td>{{ $product->category->fullName() }}</td>
                            <td class="num admin-money">{{ \App\Support\Points::format($product->price_cents) }}</td>
                            <td class="num admin-muted">{{ number_format((int) $product->views_30d, 0, ',', '.') }}</td>
                            <td>
                                <span @class(['admin-badge', 'is-on' => $product->is_active])>{{ $product->is_active ? 'Ativo' : 'Inativo' }}</span>
                                @if ($product->is_featured)<span class="admin-badge is-accent">Destaque</span>@endif
                            </td>
                            <td class="actions">
                                <a href="{{ route('admin.products.edit', $product) }}" class="admin-icon-btn" title="Editar"><x-icon name="pencil" /><span class="visually-hidden">Editar {{ $product->name }}</span></a>
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Excluir o produto “{{ $product->name }}”? Esta ação não pode ser desfeita.">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="admin-icon-btn is-danger" title="Excluir"><x-icon name="trash-2" /><span class="visually-hidden">Excluir {{ $product->name }}</span></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $products->onEachSide(1)->links('components.ui.pagination') }}
    @endif
</x-layouts.admin>
