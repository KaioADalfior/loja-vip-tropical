<?php

namespace App\Support;

/**
 * Troca as menções à cidade "Los Santos" pelo nome do servidor (Tropical),
 * ajustando a preposição: "em Los Santos" → "na Tropical", "de Los Santos" → "da Tropical".
 */
final class TropicalText
{
    private const PHRASES = [
        'Bem-vindo a Los Santos' => 'Bem-vindo à Tropical',
        'o clima tropical de Los Santos' => 'o clima da Tropical',
        'Atravesse Los Santos' => 'Atravesse a Tropical',
        'conhecer Los Santos' => 'conhecer a Tropical',
        'Pacote Los Santos Clássico' => 'Pacote Tropical Clássico',
        ' em Los Santos' => ' na Tropical',
        ' de Los Santos' => ' da Tropical',
        ' a Los Santos' => ' à Tropical',
        'Los Santos' => 'Tropical',
    ];

    public static function fromLosSantos(?string $text): ?string
    {
        return $text === null ? null : strtr($text, self::PHRASES);
    }
}
