<?php

namespace App\Support;

/**
 * Tropical Points (TPP): a moeda da loja. Cada R$ 1,00 doado vale 1 TPP.
 *
 * Os valores continuam guardados em centavos (1 TPP = 100), igual ao dinheiro, então saldo,
 * extrato e pedidos antigos continuam certos. A loja só trabalha com pontos INTEIROS: preços,
 * bônus e descontos são sempre múltiplos de 100.
 */
final class Points
{
    public const SYMBOL = 'TPP';

    public const NAME = 'Tropical Points';

    /** Centavos por ponto (1 TPP = R$ 1,00). */
    public const CENTS = 100;

    /** 9000 → "90 TPP"; 125000 → "1.250 TPP". Valores antigos com centavos mostram as casas (89,90 TPP). */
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

    /** Arredonda PARA BAIXO até um ponto inteiro (bônus e descontos nunca dão fração). */
    public static function floor(int $cents): int
    {
        return intdiv($cents, self::CENTS) * self::CENTS;
    }

    public static function isWhole(int $cents): bool
    {
        return $cents % self::CENTS === 0;
    }

    /**
     * Valor digitado em pontos (ou em reais inteiros, nas doações) → centavos.
     * Aceita "90", "90 TPP", "1.250", "R$ 25", "25,00". Fração (ex.: "89,90") ou texto inválido → null.
     */
    public static function parse(mixed $value): ?int
    {
        if (is_string($value)) {
            $value = trim(str_ireplace([self::SYMBOL, 'pontos', 'pts'], '', $value));
        }

        $cents = Money::parseBrl($value);

        return $cents !== null && self::isWhole($cents) ? $cents : null;
    }

    /** Para preencher campos: 9000 → "90". */
    public static function toInput(int $cents): string
    {
        return self::isWhole($cents) ? (string) intdiv($cents, self::CENTS) : Money::toInput($cents);
    }
}
