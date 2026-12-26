<?php

namespace App\Http\Requests\Store;

use App\Support\Cpf;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** Dados do jogador ao finalizar o pedido. */
class CheckoutRequest extends FormRequest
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
            'discord_id' => preg_replace('/\D/', '', (string) $this->input('discord_id')),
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
            // ID do Discord ("snowflake"): 17 a 20 dígitos.
            'discord_id' => ['required', 'regex:/^\d{17,20}$/'],
            'character_id' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9_\-]+$/'],
            // Obrigatório: o Mercado Pago exige o e-mail do pagador para gerar o Pix.
            'customer_email' => ['required', 'string', 'email:rfc', 'max:160'],
            'customer_phone' => ['nullable', 'regex:/^[1-9]{2}9?\d{8}$/'],
            'consent' => ['accepted'],
            // Campo invisível para pessoas: robôs que preenchem tudo são barrados.
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.regex' => 'Informe nome e sobrenome, apenas com letras.',
            'discord_id.regex' => 'O ID do Discord tem de 17 a 20 números. Veja abaixo como encontrá-lo.',
            'character_id.regex' => 'Use apenas letras, números, hífen ou sublinhado.',
            'customer_phone.regex' => 'Informe o telefone com DDD, ex.: (11) 98765-4321.',
            'consent.accepted' => 'Para registrar o pedido, você precisa concordar com o uso dos seus dados.',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => 'nome completo',
            'customer_cpf' => 'CPF',
            'discord_id' => 'ID do Discord',
            'character_id' => 'ID do personagem',
            'customer_email' => 'e-mail',
            'customer_phone' => 'telefone',
        ];
    }
}
