<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * "Código de entrega" de um produto: o que o servidor FiveM entrega quando o pedido é pago.
 * Várias entregas no mesmo produto são separadas por ";". Exemplos:
 *
 *   veiculo:adder                      → 1 veículo na garagem
 *   vip:Ouro:30                        → grupo Ouro por 30 dias (somados se já tiver)
 *   diamantes:500                      → 500 diamantes na conta
 *   dinheiro:100000                    → R$ 100.000 no banco do personagem
 *   item:dollar:5000                   → item no inventário (só com o jogador na cidade)
 *   vip:Ouro:30;diamantes:500;veiculo:adder
 *
 * A quantidade do pedido multiplica tudo (2x "diamantes:500" = 1.000 diamantes; 2x VIP 30 dias = 60 dias).
 * O mesmo formato é lido pelo recurso tropical_lojavip do servidor (config.lua → Lua).
 */
final class DeliveryCode
{
    public const MAX_LENGTH = 500;

    /** tipo => [rótulo, padrão do 1º argumento, mínimo e máximo do número] */
    private const TYPES = [
        'veiculo' => ['Veículo', '/^[a-z0-9_]{1,40}$/', null, null],
        'vip' => ['VIP', '/^[A-Za-z0-9_]{1,40}$/', 1, 3650],
        'diamantes' => ['Diamantes', null, 1, 10_000_000],
        'dinheiro' => ['Dinheiro no banco', null, 1, 1_000_000_000],
        'item' => ['Item', '/^[A-Za-z0-9_\-]{1,60}$/', 1, 100_000],
    ];

    /**
     * @return list<array{type: string, target: ?string, amount: ?int}>
     *
     * @throws InvalidArgumentException com a mensagem para o painel
     */
    public static function parse(?string $code): array
    {
        $code = trim((string) $code);

        if ($code === '') {
            return [];
        }

        if (mb_strlen($code) > self::MAX_LENGTH) {
            throw new InvalidArgumentException('O código de entrega pode ter no máximo '.self::MAX_LENGTH.' caracteres.');
        }

        $actions = [];

        foreach (preg_split('/[;\r\n]+/', $code) as $raw) {
            $raw = trim($raw);
            if ($raw === '') {
                continue;
            }

            $parts = array_map('trim', explode(':', $raw));
            $type = mb_strtolower($parts[0]);

            if (! isset(self::TYPES[$type])) {
                throw new InvalidArgumentException("\"{$parts[0]}\" não é um tipo de entrega. Use veiculo, vip, diamantes, dinheiro ou item.");
            }

            [, $pattern, $min, $max] = self::TYPES[$type];

            $expected = match ($type) {
                'veiculo' => 2,
                'diamantes', 'dinheiro' => 2,
                default => 3,
            };

            if (count($parts) !== $expected) {
                throw new InvalidArgumentException("\"{$raw}\": formato inválido. ".self::example($type));
            }

            $target = null;
            $amount = null;

            if ($type === 'veiculo') {
                $target = mb_strtolower($parts[1]);
            } elseif ($type === 'diamantes' || $type === 'dinheiro') {
                $amount = self::number($parts[1], $min, $max, $raw);
            } else {
                $target = $parts[1];
                $amount = self::number($parts[2], $min, $max, $raw);
            }

            if ($pattern !== null && ! preg_match($pattern, (string) $target)) {
                throw new InvalidArgumentException("\"{$raw}\": nome inválido. ".self::example($type));
            }

            $actions[] = ['type' => $type, 'target' => $target, 'amount' => $amount];
        }

        if (count($actions) > 10) {
            throw new InvalidArgumentException('Use no máximo 10 entregas por produto.');
        }

        return $actions;
    }

    /** Código padronizado (minúsculas nos tipos, sem espaços), ou null se vazio. */
    public static function normalize(?string $code): ?string
    {
        $actions = self::parse($code);

        if ($actions === []) {
            return null;
        }

        return implode(';', array_map(fn (array $a) => match ($a['type']) {
            'veiculo' => "veiculo:{$a['target']}",
            'diamantes', 'dinheiro' => "{$a['type']}:{$a['amount']}",
            default => "{$a['type']}:{$a['target']}:{$a['amount']}",
        }, $actions));
    }

    public static function isValid(?string $code): bool
    {
        try {
            self::parse($code);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /** Texto para pessoas: "VIP Ouro (30 dias) + 500 diamantes". */
    public static function describe(?string $code, int $quantity = 1): string
    {
        try {
            $actions = self::parse($code);
        } catch (InvalidArgumentException) {
            return 'Código de entrega inválido';
        }

        $q = max(1, $quantity);

        return implode(' + ', array_map(fn (array $a) => match ($a['type']) {
            'veiculo' => ($q > 1 ? "{$q}x " : '')."veículo {$a['target']}",
            'vip' => "VIP {$a['target']} (".number_format($a['amount'] * $q, 0, ',', '.').' dias)',
            'diamantes' => number_format($a['amount'] * $q, 0, ',', '.').' diamantes',
            'dinheiro' => 'R$ '.number_format($a['amount'] * $q, 0, ',', '.').' no banco',
            default => number_format($a['amount'] * $q, 0, ',', '.')."x {$a['target']}",
        }, $actions));
    }

    private static function number(string $value, int $min, int $max, string $raw): int
    {
        if (! preg_match('/^\d{1,10}$/', $value) || (int) $value < $min || (int) $value > $max) {
            throw new InvalidArgumentException("\"{$raw}\": o número precisa estar entre ".number_format($min, 0, ',', '.').' e '.number_format($max, 0, ',', '.').'.');
        }

        return (int) $value;
    }

    private static function example(string $type): string
    {
        return 'Exemplo: '.match ($type) {
            'veiculo' => 'veiculo:adder',
            'vip' => 'vip:Ouro:30',
            'diamantes' => 'diamantes:500',
            'dinheiro' => 'dinheiro:100000',
            default => 'item:dollar:5000',
        };
    }
}
