<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\NormalizesAdminInput;
use Illuminate\Foundation\Http\FormRequest;

class BannerRequest extends FormRequest
{
    use NormalizesAdminInput;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleans(['is_active']);
    }

    public function rules(): array
    {
        $creating = $this->route('banner') === null;

        return [
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => [$creating ? 'required' : 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144', 'dimensions:min_width=1200,max_width=5000,max_height=5000'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.dimensions' => 'A imagem do banner deve ter pelo menos 1200 px de largura (recomendado: 2560 × 1280).',
            'image.max' => 'A imagem deve ter no máximo 6 MB.',
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'frase principal', 'subtitle' => 'subtítulo', 'image' => 'imagem'];
    }
}
