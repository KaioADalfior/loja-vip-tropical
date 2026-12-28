<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Support\Points;
use Illuminate\Support\Str;

/**
 * Conversões comuns dos formulários do painel, aplicadas antes da validação.
 */
trait NormalizesAdminInput
{
    /** Gera o slug a partir do nome quando não informado. */
    protected function normalizeSlug(string $from = 'name'): void
    {
        $slug = $this->input('slug');
        $this->merge(['slug' => Str::slug(filled($slug) ? (string) $slug : (string) $this->input($from))]);
    }

    /** "90" ou "69,90" (Tropical Points) → price_cents = 9000 / 6990 (null se inválido, para a validação acusar). */
    protected function normalizePrice(string $field = 'price'): void
    {
        $this->merge(['price_cents' => Points::parseDecimal($this->input($field))]);
    }

    /** Textarea com um item por linha → lista. Aceita também array. */
    protected function normalizeLines(string $field): void
    {
        $value = $this->input($field);

        if (is_string($value)) {
            $value = preg_split('/\R/u', $value) ?: [];
        }

        if (is_array($value)) {
            $value = array_values(array_filter(array_map(
                fn ($line) => is_string($line) ? Str::squish($line) : $line,
                $value,
            ), fn ($line) => $line !== '' && $line !== null));
        }

        $this->merge([$field => $value]);
    }

    /** Textarea "Rótulo: valor" por linha → mapa associativo. */
    protected function normalizeKeyValueLines(string $field): void
    {
        $value = $this->input($field);

        if (! is_string($value)) {
            return;
        }

        $pairs = [];
        foreach (preg_split('/\R/u', $value) ?: [] as $line) {
            if (! str_contains($line, ':')) {
                continue;
            }
            [$label, $text] = array_map(fn ($v) => Str::squish($v), explode(':', $line, 2));
            if ($label !== '' && $text !== '') {
                $pairs[$label] = $text;
            }
        }

        $this->merge([$field => $pairs]);
    }

    protected function normalizeBooleans(array $fields): void
    {
        foreach ($fields as $field) {
            $this->merge([$field => $this->boolean($field)]);
        }
    }
}
