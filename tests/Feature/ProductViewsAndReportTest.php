<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductViewStat;
use Tests\TestCase;

class ProductViewsAndReportTest extends TestCase
{
    public function test_conta_uma_visualizacao_por_visitante_por_dia(): void
    {
        $this->get('/produtos/vortex-gt-r')->assertOk();
        $session = session()->all();
        $this->withSession($session)->get('/produtos/vortex-gt-r')->assertOk(); // mesmo visitante
        $this->withSession($session)->get('/produtos/falcon-executivo')->assertOk();

        $vortex = Product::where('slug', 'vortex-gt-r')->value('id');
        $this->assertSame(1, ProductViewStat::where('product_id', $vortex)->value('views'));
        $this->assertSame(2, (int) ProductViewStat::sum('views'));
    }

    public function test_visitantes_diferentes_somam(): void
    {
        $this->get('/produtos/vortex-gt-r');
        $this->flushSession();
        session()->flush(); // outra sessão = outro visitante
        $this->get('/produtos/vortex-gt-r');

        $this->assertSame(2, ProductViewStat::first()->views);
    }

    public function test_robos_nao_contam(): void
    {
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/produtos/vortex-gt-r')->assertOk();
        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Discordbot/2.0)')->get('/produtos/vortex-gt-r')->assertOk();

        $this->assertSame(0, ProductViewStat::count());
    }
}
