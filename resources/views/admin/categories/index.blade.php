<x-layouts.admin title="Categorias">
    <x-admin.page-header title="Categorias" subtitle="Organize o catálogo em categorias e subcategorias.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.categories.create')" size="sm" icon="plus">Nova categoria</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>


    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Categoria</th>
                    <th scope="col" class="num">Produtos</th>
                    <th scope="col">Situação</th>
                    <th scope="col" class="actions"><span class="visually-hidden">Ações</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    @foreach ([$category, ...$category->children] as $row)
                        @php $isSub = $row->isSubcategory(); @endphp
                        <tr @class(['admin-row-sub' => $isSub])>
                            <td>
                                <div class="admin-cell-product">
                                    @if ($isSub)<span class="admin-tree" aria-hidden="true"></span>@endif
                                    <span class="admin-thumb"><x-icon :name="$row->icon" /></span>
                                    <span>
                                        <strong>{{ $row->name }}</strong>
                                        <small>
                                            @if ($isSub)
                                                Subcategoria de {{ $category->name }}
                                            @elseif ($row->children_count)
                                                {{ $row->children_count }} subcategoria(s)
                                            @else
                                                {{ $row->description }}
                                            @endif
                                        </small>
                                    </span>
                                </div>
                            </td>
                            <td class="num">
                                @if (! $isSub && $row->children->isNotEmpty())
                                    {{ $row->products_count + $row->children->sum('products_count') }}
                                    <small class="admin-muted">(nas subcategorias)</small>
                                @else
                                    {{ $row->products_count }}
                                @endif
                            </td>
                            <td><span @class(['admin-badge', 'is-on' => $row->is_active])>{{ $row->is_active ? 'Ativa' : 'Inativa' }}</span></td>
                            <td class="actions">
                                @unless ($isSub)
                                    <a href="{{ route('admin.categories.create', ['pai' => $row->id]) }}" class="admin-icon-btn" title="Nova subcategoria"><x-icon name="plus" /><span class="visually-hidden">Nova subcategoria em {{ $row->name }}</span></a>
                                @endunless
                                <a href="{{ route('admin.categories.edit', $row) }}" class="admin-icon-btn" title="Editar"><x-icon name="pencil" /><span class="visually-hidden">Editar {{ $row->name }}</span></a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $row) }}" data-confirm="Excluir a categoria “{{ $row->name }}”? Só é possível excluir categorias sem produtos e sem subcategorias.">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="admin-icon-btn is-danger" title="Excluir"><x-icon name="trash-2" /><span class="visually-hidden">Excluir {{ $row->name }}</span></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="4" class="admin-empty">Nenhuma categoria cadastrada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.admin>
