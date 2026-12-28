<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\NormalizesAdminInput;
use App\Models\Coupon;
use App\Support\Points;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    use NormalizesAdminInput;

    public const MAX_MIN_ORDER_CENTS = 10_000_000; // 100.000 TPP

    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('manage-coupons');
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleans(['is_active']);

        $minOrder = $this->input('min_order');

        $this->merge([
            'code' => Coupon::normalize($this->input('code')),
            // "50" ou "49,90" (TPP) → 5000 / 4990. Texto inválido vira -1 para a validação acusar.
            'min_order_cents' => blank($minOrder) ? null : (Points::parseDecimal($minOrder) ?? -1),
            'max_uses' => blank($this->input('max_uses')) ? null : $this->input('max_uses'),
            'max_uses_per_customer' => blank($this->input('max_uses_per_customer')) ? null : $this->input('max_uses_per_customer'),
            'starts_at' => blank($this->input('starts_at')) ? null : $this->input('starts_at'),
            'expires_at' => blank($this->input('expires_at')) ? null : $this->input('expires_at'),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('coupon')?->id;

        return [
            'code' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($id)],
            'description' => ['nullable', 'string', 'max:160'],
            'percent' => ['required', 'integer', 'between:1,100'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'max_uses_per_customer' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'min_order_cents' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_MIN_ORDER_CENTS],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Use só letras sem acento, números, hífen ou sublinhado (ex.: TROPICAL10).',
            'code.unique' => 'Já existe um cupom com este código.',
            'expires_at.after' => 'O fim da validade precisa ser depois do início.',
            'min_order_cents.min' => 'Informe um valor em TPP (ex.: 50 ou 49,90) ou deixe vazio.',
            'min_order_cents.integer' => 'Informe um valor em TPP (ex.: 50 ou 49,90) ou deixe vazio.',
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'código',
            'description' => 'anotação',
            'percent' => 'desconto',
            'starts_at' => 'início da validade',
            'expires_at' => 'fim da validade',
            'max_uses' => 'limite de usos',
            'max_uses_per_customer' => 'limite por jogador',
            'min_order_cents' => 'compra mínima',
        ];
    }

    /** Dados prontos para o model (min_order_cents no lugar de min_order). */
    public function couponData(): array
    {
        return collect($this->validated())->only([
            'code', 'description', 'percent', 'is_active', 'starts_at', 'expires_at',
            'max_uses', 'max_uses_per_customer', 'min_order_cents',
        ])->all();
    }
}
