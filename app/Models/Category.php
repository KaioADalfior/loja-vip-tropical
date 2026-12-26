<?php

namespace App\Models;

use App\Data\CategoryData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Categoria da loja. Pode ser principal (parent_id nulo) ou subcategoria de uma principal.
 * Hierarquia de um nível: Carros → Carros Importados.
 */
class Category extends Model
{
    protected $fillable = [
        'parent_id', 'slug', 'name', 'description', 'icon', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'parent_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Nomes da categoria (e da categoria-pai) fazem parte da busca: reindexa ao renomear ou mover.
        static::updated(function (Category $category) {
            if ($category->wasChanged(['name', 'parent_id'])) {
                Product::whereIn('category_id', $category->familyIds())->with('category.parent')->get()
                    ->each(fn (Product $p) => $p->refreshSearchIndex()->saveQuietly());
            }
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Ativa e, se for subcategoria, com a categoria-pai também ativa. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('parent_id')
                ->orWhereHas('parent', fn (Builder $p) => $p->where('is_active', true)));
    }

    public function scopeTopLevel(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isSubcategory(): bool
    {
        return $this->parent_id !== null;
    }

    /** IDs desta categoria e das suas subcategorias. */
    public function familyIds(): array
    {
        return [$this->id, ...$this->children()->pluck('id')->all()];
    }

    /** "Carros › Carros Importados" */
    public function fullName(): string
    {
        return $this->isSubcategory() && $this->parent ? "{$this->parent->name} › {$this->name}" : $this->name;
    }

    /**
     * @param  list<CategoryData>  $children
     */
    public function toData(?int $productCount = null, array $children = []): CategoryData
    {
        $parent = $this->isSubcategory() ? $this->parent : null;

        return new CategoryData(
            slug: $this->slug,
            name: $this->name,
            description: $this->description,
            icon: $this->icon,
            productCount: $productCount ?? (int) ($this->active_products_count ?? 0),
            parentSlug: $parent?->slug,
            parentName: $parent?->name,
            children: $children,
        );
    }
}
