<?php

namespace App\Support;

/**
 * Tropical Points (TPP): a moeda da loja. Cada R$ 1,00 doado vale 1 TPP.
 *
 * Os valores são guardados em centavos (1 TPP = 100), igual ao dinheiro. Preços, cupons e saldo
 * aceitam centavos de TPP (ex.: 69,90 TPP). Só as doações (reais inteiros) e o bônus delas são
 * sempre pontos inteiros.
 */
final class Points
{
    public const SYMBOL = 'TPP';

    public const NAME = 'Tropical Points';

    /** Centavos por ponto (1 TPP = R$ 1,00). */
    public const CENTS = 100;

    /** 9000 → "90 TPP"; 125000 → "1.250 TPP"; com centavos mostra as casas: 6990 → "69,90 TPP". */
    public static function format(int $cents): string
    {
        return self::number($cents).' '.self::SYMBOL;
    }

    /** Só o número, sem "TPP": 9000 → "90". */
    public static function number(int $cents): string
    {
        return $cents % self::CENTS === 0
            ? number_format(intdiv($cents, self::CENTS), 0, ',', '.')
            : number_format($cents / self::CENTS, 2, ',', '.');
    }

    /** Com sinal, para o extrato: "+ 25 TPP" / "− 90 TPP". */
    public static function signed(int $cents): string
    {
        return ($cents >= 0 ? '+ ' : '− ').self::format(abs($cents));
    }

    public static function toCents(int $points): int
    {
        return $points * self::CENTS;
    }

    /** Arredonda PARA BAIXO até um ponto inteiro (bônus das doações e preço trimestral do VIP). */
    public static function floor(int $cents): int
    {
        return intdiv($cents, self::CENTS) * self::CENTS;
    }

    public static function isWhole(int $cents): bool
    {
        return $cents % self::CENTS === 0;
    }

    /**
     * Valor INTEIRO digitado (doações em reais e faixas de bônus) → centavos.
     * Aceita "90", "90 TPP", "1.250", "R$ 25", "25,00". Fração (ex.: "89,90") ou texto inválido → null.
     */
    public static function parse(mixed $value): ?int
    {
        $cents = self::parseDecimal($value);

        return $cents !== null && self::isWhole($cents) ? $cents : null;
    }

    /**
     * Valor em TPP com ou sem centavos (preços, cupons, ajuste de saldo) → centavos.
     * Aceita "90", "69,90", "69.90", "1.249,90", "90 TPP". Mais de 2 casas ou texto inválido → null.
     */
    public static function parseDecimal(mixed $value): ?int
    {
        if (is_string($value)) {
            $value = trim(str_ireplace([self::SYMBOL, 'pontos', 'pts'], '', $value));
        }

        return Money::parseBrl($value);
    }

    /** Número para a API: 9000 → 90 (inteiro); 6990 → 69.9. */
    public static function value(int $cents): int|float
    {
        return self::isWhole($cents) ? intdiv($cents, self::CENTS) : $cents / self::CENTS;
    }

    /** Para preencher campos: 9000 → "90"; 6990 → "69,90". */
    public static function toInput(int $cents): string
    {
        return self::isWhole($cents) ? (string) intdiv($cents, self::CENTS) : Money::toInput($cents);
    }
}
