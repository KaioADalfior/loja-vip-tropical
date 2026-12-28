<?php

namespace Tests\Unit;

use App\Support\Money;
use App\Support\Points;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Tropical Points: 1 TPP = R$ 1 doado, guardado em centavos (100). Preços aceitam centavos; doações são inteiras. */
class PointsTest extends TestCase
{
    public function test_formatacao(): void
    {
        $this->assertSame('90 TPP', Points::format(9000));
        $this->assertSame('1.250 TPP', Points::format(125000));
        $this->assertSame('0 TPP', Points::format(0));
        $this->assertSame('89,90 TPP', Points::format(8990)); // preço com centavos
        $this->assertSame('1.249,50 TPP', Points::format(124950));
        $this->assertSame('69,90', Points::toInput(6990));
        $this->assertSame(90, Points::value(9000));
        $this->assertSame(69.9, Points::value(6990));
        $this->assertSame('+ 25 TPP', Points::signed(2500));
        $this->assertSame('− 90 TPP', Points::signed(-9000));
        $this->assertSame('90', Points::toInput(9000));
        $this->assertSame('R$ 25', Money::brlShort(2500));
        $this->assertSame('R$ 25,50', Money::brlShort(2550));
    }

    public static function inputs(): array
    {
        return [
            ['90', 9000], ['90 TPP', 9000], [' 1.250 ', 125000], ['R$ 25', 2500], ['25,00', 2500], [25, 2500],
            ['89,90', null], ['25,5', null], ['abc', null], ['', null], [null, null], ['-5', null],
        ];
    }

    #[DataProvider('inputs')]
    public function test_leitura_aceita_so_valores_inteiros(mixed $input, ?int $expected): void
    {
        $this->assertSame($expected, Points::parse($input)); // doações e faixas de bônus
    }

    public static function decimalInputs(): array
    {
        return [
            ['69,90', 6990], ['69.90', 6990], ['69,9', 6990], ['90', 9000], ['90 TPP', 9000], ['69,90 TPP', 6990],
            ['1.249,90', 124990], ['1249.90', 124990], ['1.250', 125000], ['0,01', 1],
            ['69,999', null], ['abc', null], ['', null], [null, null], ['-5', null],
        ];
    }

    #[DataProvider('decimalInputs')]
    public function test_leitura_com_centavos_para_precos(mixed $input, ?int $expected): void
    {
        $this->assertSame($expected, Points::parseDecimal($input));
    }

    public function test_arredondamento_para_baixo(): void
    {
        $this->assertSame(1200, Points::floor(1299));
        $this->assertSame(0, Points::floor(99));
        $this->assertTrue(Points::isWhole(500));
        $this->assertFalse(Points::isWhole(550));
    }
}
