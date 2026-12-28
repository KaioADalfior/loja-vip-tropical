<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\NormalizesAdminInput;
use App\Models\VipPlan;
use App\View\Components\Icon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VipPlanRequest extends FormRequest
{
    use NormalizesAdminInput;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeSlug();
        $this->normalizePrice();
        $this->normalizeLines('benefits');
        $this->normalizeBooleans(['is_recommended', 'is_active']);
        $this->merge(['tagline' => (string) $this->input('tagline', '')]); // coluna não aceita nulo
    }

    public function rules(): array
    {
        $id = $this->route('plan')?->id ?? $this->route('plan');

        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/', Rule::unique('vip_plans', 'slug')->ignore($id)],
            'tier' => ['required', Rule::in(array_keys(VipPlan::TIERS))],
            'icon' => ['required', 'string', Rule::in(Icon::choices())],
            'tagline' => ['nullable', 'string', 'max:255'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:'.ProductRequest::MAX_PRICE_CENTS],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'benefits' => ['required', 'array', 'min:1', 'max:15'],
            'benefits.*' => ['string', 'max:120'],
            'is_recommended' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function messages(): array
    {
        return [
            'price_cents.required' => 'Informe o preço em Tropical Points inteiros (ex.: 40).',
            'price_cents.integer' => 'Informe o preço em Tropical Points inteiros (ex.: 40).',
            'benefits.required' => 'Informe ao menos um benefício (um por linha).',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome', 'tier' => 'nível', 'icon' => 'ícone', 'tagline' => 'frase',
            'duration_days' => 'duração', 'benefits' => 'benefícios',
        ];
    }
}
