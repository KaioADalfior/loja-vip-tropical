<?php

namespace App\Services\Wallet;

use App\Services\Settings\StoreSettings;

/**
 * Regras das doações (em reais inteiros), editáveis em Painel → Doações e bônus: valores prontos,
 * mínimo/máximo e bônus em Tropical Points.
 * Guardadas na tabela "settings" (dados públicos, sem segredos).
 */
class CreditSettings
{
    public const DEFAULT_PACKAGES = [1000, 2500, 5000, 10000];
    public const DEFAULT_MIN = 500;
    public const DEFAULT_MAX = 50000;
    public const LIMIT_MIN = 100;      // mínimo da InfinitePay: R$ 1,00
    public const LIMIT_MAX = 500000;   // teto de segurança por recarga: R$ 5.000,00
    // Bônus pode passar de 100% (100% dobra, 500% = 6x). O teto só evita erro de digitação (um zero a mais).
    public const BONUS_MAX_PERCENT = 10000;

    public function __construct(private StoreSettings $settings) {}

    /** @return list<int> valores em centavos, em ordem crescente */
    public function packages(): array
    {
        $values = $this->decode('credits_packages');
        $values = array_values(array_unique(array_filter(array_map('intval', $values), fn ($v) => $v >= $this->min() && $v <= $this->max())));
        sort($values);

        return $values ?: array_values(array_filter(self::DEFAULT_PACKAGES, fn ($v) => $v >= $this->min() && $v <= $this->max()));
    }

    public function min(): int
    {
        return max(self::LIMIT_MIN, (int) $this->settings->get('credits_min', self::DEFAULT_MIN));
    }

    public function max(): int
    {
        return min(self::LIMIT_MAX, max($this->min(), (int) $this->settings->get('credits_max', self::DEFAULT_MAX)));
    }

    /** @return list<array{min: int, percent: int}> faixas em ordem crescente de valor mínimo */
    public function bonusTiers(): array
    {
        $tiers = [];

        foreach ($this->decode('credits_bonus') as $tier) {
            $min = (int) ($tier['min'] ?? 0);
            $percent = (int) ($tier['percent'] ?? 0);

            if ($min >= self::LIMIT_MIN && $percent >= 1 && $percent <= self::BONUS_MAX_PERCENT) {
                $tiers[$min] = ['min' => $min, 'percent' => $percent];
            }
        }

        ksort($tiers);

        return array_values($tiers);
    }

    /** Bônus em centavos para um valor de recarga (maior faixa alcançada). */
    public function bonusFor(int $cents): int
    {
        $percent = 0;

        foreach ($this->bonusTiers() as $tier) {
            if ($cents >= $tier['min']) {
                $percent = $tier['percent'];
            }
        }

        // Bônus em Tropical Points inteiros (arredondado para baixo).
        return \App\Support\Points::floor(intdiv($cents * $percent, 100));
    }

    /**
     * @param  list<int>  $packages
     * @param  list<array{min: int, percent: int}>  $bonus
     */
    public function save(array $packages, int $min, int $max, array $bonus): void
    {
        $this->settings->set('credits_min', (string) $min);
        $this->settings->set('credits_max', (string) $max);
        $this->settings->set('credits_packages', json_encode(array_values($packages)));
        $this->settings->set('credits_bonus', json_encode(array_values($bonus)));
    }

    private function decode(string $key): array
    {
        $value = json_decode((string) $this->settings->get($key, '[]'), true);

        return is_array($value) ? $value : [];
    }
}
