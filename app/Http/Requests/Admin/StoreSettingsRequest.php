<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreSettingsRequest extends FormRequest
{
    /** Somente o Dono (antes mesmo de validar os campos). */
    public function authorize(): bool
    {
        return Gate::allows('manage-settings');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'discord_url' => trim((string) $this->input('discord_url')) ?: null,
            'instagram_url' => trim((string) $this->input('instagram_url')) ?: null,
            'contact_email' => trim((string) $this->input('contact_email')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'discord_url' => ['nullable', 'url:https', 'max:255'],
            'instagram_url' => ['nullable', 'url:https', 'max:255', 'regex:#^https://(www\.)?instagram\.com/[A-Za-z0-9._]+/?$#'],
            'contact_email' => ['nullable', 'email:rfc', 'max:160'],
            'logo' => ['nullable', 'file', 'mimes:png,webp', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
            'vip_quarterly_discount' => ['nullable', 'integer', 'min:0', 'max:90'],
        ];
    }

    public function messages(): array
    {
        return [
            'discord_url.url' => 'Informe um link do Discord válido começando com https://.',
            'instagram_url.regex' => 'Informe o link do perfil, ex.: https://instagram.com/tropicalroleplay.',
            'instagram_url.url' => 'Informe o link do perfil, ex.: https://instagram.com/tropicalroleplay.',
            'logo.mimes' => 'O logo deve ser PNG ou WEBP (de preferência com fundo transparente).',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome da loja', 'short_description' => 'descrição', 'discord_url' => 'link do Discord',
            'contact_email' => 'e-mail de contato', 'instagram_url' => 'link do Instagram',
            'vip_quarterly_discount' => 'desconto trimestral',
        ];
    }
}
