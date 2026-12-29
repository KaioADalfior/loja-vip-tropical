<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\Audit\AuditLogger;
use App\Support\Points;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    use ManagesUploads;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('busca', ''));
        $categoryId = $request->integer('categoria') ?: null;
        $status = in_array($request->query('status'), ['ativos', 'inativos'], true) ? $request->query('status') : null;

        $familyIds = $categoryId ? (Category::find($categoryId)?->familyIds() ?? [0]) : null;

        $products = Product::with('category.parent')
            ->withSum(['viewStats as views_30d' => fn ($q) => $q->where('date', '>=', now()->subDays(29)->toDateString())], 'views')
            ->when($search !== '', fn ($q) => $q->where('search_index', 'like', '%'.str_replace(['%', '_'], '', Product::normalizeForSearch($search)).'%'))
            ->when($familyIds, fn ($q) => $q->whereIn('category_id', $familyIds))
            ->when($status, fn ($q) => $q->where('is_active', $status === 'ativos'))
            ->orderBy('category_id')->ordered()
            ->paginate(15)->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => $this->categoryTree(),
            'filters' => compact('search', 'categoryId', 'status'),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'sort_order' => 0]),
            'categories' => $this->categoryTree(),
        ]);
    }

    public function store(ProductRequest $request, AuditLogger $audit): RedirectResponse
    {
        $data = $this->payload($request);

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeUpload($request->file('image'), 'products');
        }

        $product = Product::create($data);

        $audit->record('product.created', "Produto \"{$product->name}\" cadastrado", $product, [
            'categoria' => $product->category->fullName(),
            'preço' => Points::format($product->price_cents),
        ]);

        return redirect()->route('admin.products.index')->with('success', "Produto \"{$product->name}\" cadastrado.");
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => $this->categoryTree(),
        ]);
    }

    public function update(ProductRequest $request, Product $product, AuditLogger $audit): RedirectResponse
    {
        $product->fill($this->payload($request));

        if ($request->hasFile('image')) {
            $this->deleteUpload($product->getOriginal('image'));
            $product->image = $this->storeUpload($request->file('image'), 'products');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteUpload($product->image);
            $product->image = null;
        }

        $product->refreshSearchIndex();
        $changes = AuditLogger::diff($product);
        $product->save();

        if (isset($changes['price_cents'])) {
            $audit->record('product.price_changed', "Preço de \"{$product->name}\" alterado", $product, [
                'de' => Points::format((int) $changes['price_cents']['de']),
                'para' => Points::format((int) $changes['price_cents']['para']),
            ]);
        }

        if ($changes) {
            $audit->record('product.updated', "Produto \"{$product->name}\" editado", $product, [
                'campos' => array_keys($changes),
            ]);
        }

        return redirect()->route('admin.products.index')->with('success', "Produto \"{$product->name}\" atualizado.");
    }

    public function destroy(Product $product, AuditLogger $audit): RedirectResponse
    {
        $name = $product->name;
        $this->deleteUpload($product->image);
        $product->delete();

        $audit->record('product.deleted', "Produto \"{$name}\" excluído", properties: [
            'produto' => $name,
            'slug' => $product->slug,
        ]);

        return redirect()->route('admin.products.index')->with('success', "Produto \"{$name}\" excluído.");
    }

    /** Categorias principais com subcategorias, para selects agrupados. */
    private function categoryTree()
    {
        return Category::topLevel()->ordered()->with(['children' => fn ($q) => $q->ordered()])->get();
    }

    private function payload(ProductRequest $request): array
    {
        $data = $request->safe()->except(['image', 'remove_image', 'compare_price']);
        $data['benefits'] = $data['benefits'] ?? [];
        $data['details'] = $data['details'] ?? [];
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['delivery_code'] = \App\Support\DeliveryCode::normalize($data['delivery_code'] ?? null);

        return $data;
    }
}
