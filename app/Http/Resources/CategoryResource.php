<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Data\CategoryData */
class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Atenção: webhooks NUNCA fazem parte da resposta pública.
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'icon' => $this->icon,
            'product_count' => $this->productCount,
            'parent' => $this->parentSlug ? ['slug' => $this->parentSlug, 'name' => $this->parentName] : null,
            'children' => $this->when($this->hasChildren(), fn () => CategoryResource::collection($this->children)->resolve($request), []),
        ];
    }
}
