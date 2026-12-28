<?php

namespace Tests\Unit;

use App\Data\VipPlanData;
use PHPUnit\Framework\TestCase;

class VipPlanDataTest extends TestCase
{
    private function plan(int $cents): VipPlanData
    {
        return new VipPlanData('x', 'X', 'gold', 'crown', 't', $cents, 30, []);
    }

    public function test_preco_trimestral_em_pontos_inteiros_e_respeita_o_desconto(): void
    {
        foreach ([2000, 4000, 7000, 1000, 100] as $cents) {
            $quarterly = $this->plan($cents)->quarterlyPriceCents(10);

            $this->assertSame(0, $quarterly % 100, "Preço {$cents}"); // TPP inteiros
            // nunca mais caro que 3 meses com 10% de desconto
            $this->assertLessThanOrEqual($cents * 3 * 0.9, $quarterly);
            $this->assertGreaterThanOrEqual(100, $quarterly);
        }
    }

    public function test_valores_conhecidos(): void
    {
        $this->assertSame(5400, $this->plan(2000)->quarterlyPriceCents(10));   // 3 × 20 × 0,9 = 54
        $this->assertSame('108 TPP', $this->plan(4000)->formattedQuarterlyPrice(10));
        $this->assertSame(3600, $this->plan(4000)->quarterlyMonthlyCents(10)); // 108 / 3
        $this->assertSame(3100, $this->plan(3500)->quarterlyMonthlyCents(10)); // 94,5 → 94 TPP; 94 / 3 = 31,33 → 31
        $this->assertSame('40 TPP', $this->plan(4000)->formattedPrice());
        $this->assertSame('30 dias', $this->plan(2000)->durationLabel());
    }
}
