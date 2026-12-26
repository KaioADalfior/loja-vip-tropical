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

    public function test_preco_trimestral_termina_em_90_e_respeita_o_desconto(): void
    {
        foreach ([1990, 3990, 6990, 1000, 990] as $cents) {
            $quarterly = $this->plan($cents)->quarterlyPriceCents(10);

            $this->assertSame(90, $quarterly % 100, "Preço {$cents}");
            // nunca mais caro que 3 meses com 10% de desconto
            $this->assertLessThanOrEqual($cents * 3 * 0.9, $quarterly);
        }
    }

    public function test_valores_conhecidos(): void
    {
        $this->assertSame(5290, $this->plan(1990)->quarterlyPriceCents(10));
        $this->assertSame('R$ 106,90', $this->plan(3990)->formattedQuarterlyPrice(10));
        $this->assertSame('30 dias', $this->plan(1990)->durationLabel());
    }
}
