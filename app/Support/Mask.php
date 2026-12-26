<?php

namespace App\Support;

/** Máscaras para exibir dados pessoais parcialmente (logs, listas). */
final class Mask
{
    /** jogador.exemplo@gmail.com → jo***@gmail.com */
    public static function email(?string $email): ?string
    {
        if (! $email || ! str_contains($email, '@')) {
            return null;
        }

        [$user, $domain] = explode('@', $email, 2);

        return mb_substr($user, 0, 2).'***@'.$domain;
    }

    /** 11987654321 → (11) *****-4321 */
    public static function phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone) ?? '';

        if (strlen($digits) < 10) {
            return null;
        }

        return '('.substr($digits, 0, 2).') *****-'.substr($digits, -4);
    }

    /** 11987654321 → (11) 98765-4321 */
    public static function formatPhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone) ?? '';

        return match (strlen($digits)) {
            11 => '('.substr($digits, 0, 2).') '.substr($digits, 2, 5).'-'.substr($digits, 7),
            10 => '('.substr($digits, 0, 2).') '.substr($digits, 2, 4).'-'.substr($digits, 6),
            default => $phone ?: null,
        };
    }
}
