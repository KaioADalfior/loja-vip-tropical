<?php

namespace App\Services\Cart;

use App\Models\Product;
use App\Support\Points;
use Illuminate\Contracts\Session\Session;

/**
 * Carrinho guardado na sessão do visitante: apenas [slug => quantidade].
 * Preços e disponibilidade são SEMPRE lidos do banco (o navegador não define valores).
 */
class Cart
{
    public const SESSION_KEY = 'cart.v1';

    public const MAX_QUANTITY = 10;

    public const MAX_LINES = 20;

    /** @var list<CartLine>|null */
    private ?array $lines = null;

    public function __construct(private Session $session) {}

    /** @return array<string, int> */
    private function raw(): array
    {
        $raw = $this->session->get(self::SESSION_KEY, []);

        return is_array($raw) ? array_filter($raw, fn ($q, $slug) => is_string($slug) && is_int($q) && $q > 0, ARRAY_FILTER_USE_BOTH) : [];
    }

    private function save(array $raw): void
    {
        $this->session->put(self::SESSION_KEY, $raw);
        $this->lines = null;
    }

    /** Adiciona (soma à quantidade existente). Retorna false se o produto não estiver disponível. */
    public function add(string $slug, int $quantity = 1): bool
    {
        if (! Product::active()->where('slug', $slug)->exists()) {
            return false;
        }

        $raw = $this->raw();

        if (! isset($raw[$slug]) && count($raw) >= self::MAX_LINES) {
            return false;
        }

        $raw[$slug] = min(self::MAX_QUANTITY, ($raw[$slug] ?? 0) + max(1, $quantity));
        $this->save($raw);

        return true;
    }

    public function update(string $slug, int $quantity): void
    {
        $raw = $this->raw();

        if (! isset($raw[$slug])) {
            return;
        }

        if ($quantity < 1) {
            unset($raw[$slug]);
        } else {
            $raw[$slug] = min(self::MAX_QUANTITY, $quantity);
        }

        $this->save($raw);
    }

    public function remove(string $slug): void
    {
        $this->update($slug, 0);
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
        $this->lines = null;
    }

    /**
     * Itens válidos do carrinho. Produtos desativados ou excluídos somem automaticamente.
     *
     * @return list<CartLine>
     */
    public function lines(): array
    {
        if ($this->lines !== null) {
            return $this->lines;
        }

        $raw = $this->raw();

        if ($raw === []) {
            return $this->lines = [];
        }

        $products = Product::active()->with('category.parent')->whereIn('slug', array_keys($raw))->get()->keyBy('slug');

        $lines = [];
        foreach ($raw as $slug => $quantity) {
            if ($product = $products->get($slug)) {
                $lines[] = new CartLine($product->id, $product->toData(), $quantity);
            }
        }

        // Limpa da sessão o que não está mais disponível.
        if (count($lines) !== count($raw)) {
            $this->session->put(self::SESSION_KEY, collect($lines)->mapWithKeys(fn (CartLine $l) => [$l->product->slug => $l->quantity])->all());
        }

        return $this->lines = $lines;
    }

    /**
     * O carrinho tem produto entregue automaticamente no servidor FiveM?
     * Nesse caso o passaporte (ID do personagem) é obrigatório na finalização.
     */
    public function needsCharacter(): bool
    {
        $ids = array_map(fn (CartLine $l) => $l->productId, $this->lines());

        return $ids !== [] && Product::whereIn('id', $ids)->whereNotNull('delivery_code')->where('delivery_code', '!=', '')->exists();
    }

    /** Quantidade total de itens (para o ícone do carrinho). Não consulta o banco. */
    public function count(): int
    {
        return array_sum($this->raw());
    }

    public function isEmpty(): bool
    {
        return $this->lines() === [];
    }

    public function totalCents(): int
    {
        return array_sum(array_map(fn (CartLine $l) => $l->totalCents(), $this->lines()));
    }

    public function formattedTotal(): string
    {
        return Points::format($this->totalCents());
    }
}
