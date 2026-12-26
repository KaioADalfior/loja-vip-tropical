<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        // Lista hierárquica: categoria principal seguida das suas subcategorias.
        return view('admin.categories.index', [
            'categories' => Category::topLevel()->ordered()->withCount(['products', 'children'])
                ->with(['children' => fn ($q) => $q->ordered()->withCount('products')->with('parent')])
                ->get(),
        ]);
    }

    public function create(\Illuminate\Http\Request $request): View
    {
        $category = new Category(['is_active' => true, 'icon' => 'package', 'parent_id' => $request->integer('pai') ?: null]);

        return view('admin.categories.form', ['category' => $category, 'parents' => $this->parentOptions()]);
    }

    public function store(CategoryRequest $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] ??= (int) Category::max('sort_order') + 1;

        $category = Category::create($data);

        $audit->record('category.created', "Categoria \"{$category->fullName()}\" criada", $category, array_filter([
            'categoria principal' => $category->parent?->name,
        ]));

        return redirect()->route('admin.categories.index')->with('success', "Categoria \"{$category->name}\" criada.");
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category->loadCount('children')->load('parent'),
            'parents' => $this->parentOptions($category),
        ]);
    }

    public function update(CategoryRequest $request, Category $category, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] ??= $category->sort_order;
        $category->fill($data);

        $changes = array_keys(AuditLogger::diff($category));
        $category->save();

        if ($changes) {
            $audit->record('category.updated', "Categoria \"{$category->name}\" editada", $category, ['campos' => array_values($changes)]);
        }

        return redirect()->route('admin.categories.index')->with('success', "Categoria \"{$category->name}\" atualizada.");
    }

    public function destroy(Category $category, AuditLogger $audit): RedirectResponse
    {
        $subs = $category->children()->count();

        if ($subs > 0) {
            return back()->with('error', "A categoria \"{$category->name}\" possui {$subs} subcategoria(s). Mova ou exclua as subcategorias antes de excluí-la.");
        }

        $count = $category->products()->count();

        if ($count > 0) {
            return back()->with('error', "A categoria \"{$category->name}\" possui {$count} produto(s). Mova ou exclua os produtos antes de excluí-la.");
        }

        $name = $category->fullName();
        $category->delete();
        $audit->record('category.deleted', "Categoria \"{$name}\" excluída", properties: ['categoria' => $name]);

        return redirect()->route('admin.categories.index')->with('success', "Categoria \"{$name}\" excluída.");
    }

    /** Categorias principais que podem receber subcategorias (exceto a própria). */
    private function parentOptions(?Category $except = null)
    {
        return Category::topLevel()->ordered()
            ->when($except?->exists, fn ($q) => $q->where('id', '!=', $except->id))
            ->get(['id', 'name']);
    }
}
