<?php

namespace App\Support;

/** CPF: limpeza, validação dos dígitos verificadores, formatação e máscara. */
final class Cpf
{
    public static function digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value) ?? '';
    }

    public static function isValid(?string $value): bool
    {
        $cpf = self::digits($value);

        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        foreach ([9, 10] as $length) {
            $sum = 0;
            for ($i = 0; $i < $length; $i++) {
                $sum += (int) $cpf[$i] * ($length + 1 - $i);
            }
            $check = ($sum * 10) % 11 % 10;

            if ((int) $cpf[$length] !== $check) {
                return false;
            }
        }

        return true;
    }

    /** 12345678909 → 123.456.789-09 */
    public static function format(?string $value): string
    {
        $cpf = self::digits($value);

        return strlen($cpf) === 11
            ? substr($cpf, 0, 3).'.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-'.substr($cpf, 9, 2)
            : $cpf;
    }

    /** 12345678909 → ***.456.789-** (padrão usado por órgãos públicos para exibição parcial). */
    public static function mask(?string $value): string
    {
        $cpf = self::digits($value);

        return strlen($cpf) === 11 ? '***.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-**' : '***';
    }
}
