<?php

namespace App\Http\Requests\Admin;

use App\Models\DiscordWebhook;
use App\Services\Discord\DiscordWebhookClient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class WebhooksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-settings');
    }

    protected function prepareForValidation(): void
    {
        $clean = [];
        foreach (array_keys(DiscordWebhook::EVENTS) as $event) {
            $clean["url_{$event}"] = trim((string) $this->input("url_{$event}")) ?: null;
            $clean["remove_{$event}"] = $this->boolean("remove_{$event}");
        }

        $this->merge($clean);
    }

    public function rules(): array
    {
        $rules = [];
        foreach (array_keys(DiscordWebhook::EVENTS) as $event) {
            $rules["url_{$event}"] = ['nullable', 'string', 'max:255', 'regex:'.DiscordWebhookClient::URL_PATTERN];
            $rules["remove_{$event}"] = ['boolean'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return collect(DiscordWebhook::EVENTS)->mapWithKeys(fn ($v, $event) => [
            "url_{$event}.regex" => 'Informe uma URL de webhook válida do Discord (https://discord.com/api/webhooks/...).',
        ])->all();
    }

    public function attributes(): array
    {
        return collect(DiscordWebhook::EVENTS)->mapWithKeys(fn ($v, $event) => ["url_{$event}" => 'webhook '.$v[0]])->all();
    }
}
