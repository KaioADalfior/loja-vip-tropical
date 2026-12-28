<?php

namespace App\Support;

/**
 * Valores monetários são armazenados em centavos (inteiros) para evitar
 * erros de arredondamento. Não depende da extensão intl do PHP.
 */
final class Money
{
    public static function brl(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }

    /** Reais inteiros sem centavos: 2500 → "R$ 25" (com centavos, igual a brl()). Usado nas doações. */
    public static function brlShort(int $cents): string
    {
        return $cents % 100 === 0 ? 'R$ '.number_format(intdiv($cents, 100), 0, ',', '.') : self::brl($cents);
    }

    /**
     * Converte um valor digitado em reais para centavos.
     * Aceita: "89,90", "1.249,90", "1249.90", "R$ 89", "89". Retorna null se inválido.
     */
    public static function parseBrl(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value * 100;
        }

        if (! is_string($value)) {
            return null;
        }

        $clean = trim(str_ireplace(['R$', ' ', "\u{00A0}"], '', $value));

        if ($clean === '' || ! preg_match('/^\d{1,3}(\.\d{3})*(,\d{1,2})?$|^\d+([.,]\d{1,2})?$/', $clean)) {
            return null;
        }

        // "1.249,90" → "1249.90"; "89,90" → "89.90"; "1249.90" permanece.
        if (str_contains($clean, ',')) {
            $clean = str_replace(['.', ','], ['', '.'], $clean);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $clean)) {
            $clean = str_replace('.', '', $clean); // "1.249" = mil duzentos e quarenta e nove
        }

        return (int) round(((float) $clean) * 100);
    }

    /** Valor em centavos para preencher campos de formulário: 8990 → "89,90". */
    public static function toInput(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '');
    }
}
