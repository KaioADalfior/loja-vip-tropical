<?php

namespace App\Http\Requests\Store;

use App\Support\Cpf;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** Dados do jogador usados nas compras (Minha conta e finalização). O Discord vem do login. */
class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn (string $key) => preg_replace('/\s+/u', ' ', trim((string) $this->input($key)));

        $this->merge([
            'customer_name' => $clean('customer_name'),
            'customer_cpf' => Cpf::digits($this->input('customer_cpf')),
            'character_id' => $clean('character_id') ?: null,
            'customer_email' => mb_strtolower($clean('customer_email')) ?: null,
            'customer_phone' => preg_replace('/\D/', '', (string) $this->input('customer_phone')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            // Nome e sobrenome, só letras (com acentos), espaços, apóstrofo e hífen.
            'customer_name' => ['required', 'string', 'min:5', 'max:120', "regex:/^[\\p{L}][\\p{L}'\\-]*(?: [\\p{L}][\\p{L}'\\-]*)+$/u"],
            'customer_cpf' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail) {
                if (! Cpf::isValid($value)) {
                    $fail('Informe um CPF válido.');
                }
            }],
            'character_id' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'customer_email' => ['required', 'string', 'email:rfc', 'max:160'],
            'customer_phone' => ['nullable', 'regex:/^[1-9]{2}9?\d{8}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.regex' => 'Informe nome e sobrenome, apenas com letras.',
            'character_id.regex' => 'Use apenas letras, números, hífen ou sublinhado.',
            'customer_phone.regex' => 'Informe o telefone com DDD, ex.: (11) 98765-4321.',
            'consent.accepted' => 'Para concluir a compra, você precisa concordar com o uso dos seus dados.',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => 'nome completo',
            'customer_cpf' => 'CPF',
            'character_id' => 'ID do personagem',
            'customer_email' => 'e-mail',
            'customer_phone' => 'telefone',
        ];
    }

    /** @return array{name: string, cpf: string, cpf_last_digits: string, email: string, phone: ?string, character_id: ?string} */
    public function profile(): array
    {
        $cpf = Cpf::digits($this->validated('customer_cpf'));

        return [
            'name' => $this->validated('customer_name'),
            'cpf' => $cpf,
            'cpf_last_digits' => substr($cpf, -2),
            'email' => $this->validated('customer_email'),
            'phone' => $this->validated('customer_phone'),
            'character_id' => $this->validated('character_id'),
        ];
    }
}
