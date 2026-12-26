<?php

namespace App\Data;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Parâmetros de busca do catálogo, já sanitizados.
 * Valores inválidos são descartados silenciosamente (a página nunca quebra).
 */
final readonly class CatalogQuery
{
    public const SORTS = [
        'relevancia' => 'Relevância',
        'menor-preco' => 'Menor preço',
        'maior-preco' => 'Maior preço',
        'nome' => 'Nome (A–Z)',
    ];

    public const MAX_TERM_LENGTH = 60;

    public function __construct(
        public ?string $category = null,
        public ?string $term = null,
        public string $sort = 'relevancia',
    ) {}

    public static function fromRequest(Request $request): self
    {
        return self::fromValues($request->query('categoria'), $request->query('busca'), $request->query('ordem'));
    }

    /** Aceita qualquer valor (vindo da URL ou do Livewire) e descarta o que for inválido. */
    public static function fromValues(mixed $category, mixed $term, mixed $sort): self
    {
        $category = is_string($category) && preg_match('/^[a-z0-9-]{1,80}$/', $category) ? $category : null;
        $term = is_string($term) ? Str::of($term)->squish()->limit(self::MAX_TERM_LENGTH, '')->toString() : '';
        $sort = is_string($sort) && array_key_exists($sort, self::SORTS) ? $sort : 'relevancia';

        return new self($category, $term !== '' ? $term : null, $sort);
    }

    public function hasFilters(): bool
    {
        return $this->category !== null || $this->term !== null;
    }

    /** Parâmetros para montar URLs, sem valores padrão. */
    public function toQuery(array $overrides = []): array
    {
        $params = array_merge([
            'categoria' => $this->category,
            'busca' => $this->term,
            'ordem' => $this->sort === 'relevancia' ? null : $this->sort,
        ], $overrides);

        return array_filter($params, fn ($v) => $v !== null && $v !== '');
    }
}
