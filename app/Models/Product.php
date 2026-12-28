<?php

namespace App\Models;

use App\Data\ProductData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'slug', 'name', 'summary', 'description', 'price_cents', 'compare_price_cents', 'image', 'badge',
        'benefits', 'details', 'is_featured', 'is_active', 'sort_order', 'external_ref', 'delivery_code',
    ];

    protected $hidden = ['search_index'];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'compare_price_cents' => 'integer',
            'benefits' => 'array',
            'details' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (Product $product) => $product->refreshSearchIndex());
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function viewStats(): HasMany
    {
        return $this->hasMany(ProductViewStat::class);
    }

    /** Produto ativo cuja categoria (e categoria-pai, se houver) também está ativa. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereHas('category', fn (Builder $q) => $q->visible());
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** Minúsculas e sem acentos: "Mansão" → "mansao". */
    public static function normalizeForSearch(string $value): string
    {
        return Str::of($value)->ascii()->lower()->squish()->toString();
    }

    public function refreshSearchIndex(): static
    {
        // Categoria trocada: recarrega para indexar o nome da nova categoria.
        if ($this->isDirty('category_id')) {
            $this->unsetRelation('category');
        }

        $this->search_index = self::normalizeForSearch(implode(' ', array_filter([
            $this->name,
            $this->summary,
            $this->description,
            $this->badge,
            $this->category?->name,
            $this->category?->parent?->name,
            ...((array) ($this->benefits ?? [])),
        ])));

        return $this;
    }

    public function toData(): ProductData
    {
        return new ProductData(
            slug: $this->slug,
            name: $this->name,
            category: $this->category->toData(),
            summary: $this->summary,
            description: $this->description,
            priceCents: $this->price_cents,
            benefits: array_values((array) ($this->benefits ?? [])),
            details: (array) ($this->details ?? []),
            image: $this->image,
            badge: $this->badge,
            featured: $this->is_featured,
            comparePriceCents: $this->compare_price_cents,
        );
    }
}
