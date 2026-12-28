<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\NormalizesAdminInput;
use App\Support\DeliveryCode;
use App\Support\Points;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    use NormalizesAdminInput;

    public const MAX_PRICE_CENTS = 10_000_000; // R$ 100.000,00

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeSlug();
        $this->normalizePrice();
        $this->merge(['compare_price_cents' => filled($this->input('compare_price')) ? Points::parseDecimal($this->input('compare_price')) : null]);
        $this->normalizeLines('benefits');
        $this->normalizeKeyValueLines('details');
        $this->normalizeBooleans(['is_featured', 'is_active', 'remove_image']);
        $this->merge(['delivery_code' => filled($this->input('delivery_code')) ? trim((string) $this->input('delivery_code')) : null]);
    }

    public function rules(): array
    {
        $id = $this->route('product')?->id ?? $this->route('product');

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/', Rule::unique('products', 'slug')->ignore($id)],
            'summary' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:'.self::MAX_PRICE_CENTS],
            'compare_price' => ['nullable', 'string', 'max:14'],
            'compare_price_cents' => [Rule::requiredIf(filled($this->input('compare_price'))), 'nullable', 'integer', 'gt:price_cents', 'max:'.self::MAX_PRICE_CENTS],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=4000,max_height=4000'],
            'remove_image' => ['boolean'],
            'badge' => ['nullable', 'string', 'max:40'],
            'benefits' => ['nullable', 'array', 'max:12'],
            'benefits.*' => ['string', 'max:120'],
            'details' => ['nullable', 'array', 'max:12'],
            'details.*' => ['string', 'max:120'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            // Entrega automática no servidor FiveM (veja App\Support\DeliveryCode).
            'delivery_code' => ['nullable', 'string', 'max:'.DeliveryCode::MAX_LENGTH, function (string $attribute, mixed $value, \Closure $fail) {
                try {
                    DeliveryCode::parse((string) $value);
                } catch (\InvalidArgumentException $e) {
                    $fail($e->getMessage());
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'price_cents.required' => 'Informe o preço em Tropical Points (ex.: 90 ou 69,90).',
            'price_cents.integer' => 'Informe o preço em Tropical Points (ex.: 90 ou 69,90).',
            'price_cents.max' => 'O preço máximo é 100.000 TPP.',
            'compare_price_cents.required' => 'Informe o preço original em TPP (ex.: 150 ou 149,90) ou deixe em branco.',
            'compare_price_cents.integer' => 'Informe o preço original em TPP (ex.: 150 ou 149,90) ou deixe em branco.',
            'compare_price_cents.gt' => 'O preço original deve ser maior que o preço atual (ou fique em branco).',
            'compare_price_cents.max' => 'O preço máximo é 100.000 TPP.',
            'slug.regex' => 'O identificador deve conter apenas letras minúsculas, números e hífens.',
            'image.max' => 'A imagem deve ter no máximo 4 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'categoria', 'name' => 'nome', 'slug' => 'identificador', 'summary' => 'resumo',
            'description' => 'descrição', 'image' => 'imagem', 'badge' => 'selo', 'benefits' => 'benefícios',
            'details' => 'informações adicionais', 'sort_order' => 'ordem', 'delivery_code' => 'código de entrega',
        ];
    }
}
