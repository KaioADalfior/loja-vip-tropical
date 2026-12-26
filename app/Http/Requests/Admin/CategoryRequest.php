<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\NormalizesAdminInput;
use App\Models\Category;
use App\View\Components\Icon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CategoryRequest extends FormRequest
{
    use NormalizesAdminInput;

    public function authorize(): bool
    {
        return true; // a autenticação do painel (Etapa 7) protege a rota
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeSlug();
        $this->normalizeBooleans(['is_active']);
        $this->merge([
            'description' => (string) $this->input('description', ''), // coluna não aceita nulo
            'parent_id' => $this->filled('parent_id') ? $this->input('parent_id') : null,
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('category')?->id ?? $this->route('category');

        return [
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/', Rule::unique('categories', 'slug')->ignore($id)],
            'description' => ['nullable', 'string', 'max:255'],
            'icon' => ['required', 'string', Rule::in(Icon::choices())],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Regras da hierarquia (um nível): a categoria-pai precisa ser principal,
     * não pode ser a própria categoria, e quem já tem subcategorias não pode virar subcategoria.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $parentId = $this->input('parent_id');
                if ($parentId === null || $validator->errors()->has('parent_id')) {
                    return;
                }

                $current = $this->route('category');
                $current = $current instanceof Category ? $current : null;
                $parent = Category::find($parentId);

                if ($current && (int) $parentId === $current->id) {
                    $validator->errors()->add('parent_id', 'Uma categoria não pode ser subcategoria dela mesma.');
                } elseif ($parent?->isSubcategory()) {
                    $validator->errors()->add('parent_id', 'Escolha uma categoria principal. Subcategorias não podem ter outras subcategorias.');
                } elseif ($current && $current->children()->exists()) {
                    $validator->errors()->add('parent_id', 'Esta categoria possui subcategorias e por isso precisa continuar como categoria principal.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'O identificador deve conter apenas letras minúsculas, números e hífens.',
            'icon.in' => 'Selecione um ícone da lista.',
        ];
    }

    public function attributes(): array
    {
        return [
            'parent_id' => 'categoria principal', 'name' => 'nome', 'slug' => 'identificador', 'description' => 'descrição', 'icon' => 'ícone',
            'sort_order' => 'ordem',
        ];
    }
}
