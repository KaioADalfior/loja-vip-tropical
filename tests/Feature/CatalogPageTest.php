<?php

namespace Tests\Feature;

use App\Contracts\CatalogRepository;
use App\Http\Controllers\Store\CatalogController;
use Tests\TestCase;

class CatalogPageTest extends TestCase
{
    private function total(): int
    {
        return count(app(CatalogRepository::class)->products());
    }

    public function test_lista_produtos_com_contagem_e_paginacao(): void
    {
        $response = $this->get('/produtos')->assertOk()
            ->assertSee($this->total().'</strong>', false)
            ->assertSee('produtos encontrados');

        $this->assertCount(CatalogController::PER_PAGE, $response->viewData('products')->items());
        $response->assertSee('pagina=2', false);
    }

    public function test_segunda_pagina_mostra_o_restante(): void
    {
        $response = $this->get('/produtos?pagina=2')->assertOk();
        $this->assertCount($this->total() - CatalogController::PER_PAGE, $response->viewData('products')->items());
    }

    public function test_filtra_por_categoria(): void
    {
        $response = $this->get('/produtos?categoria=helicopteros')->assertOk()
            ->assertSee('Falcon Executivo')
            ->assertSee('Kestrel Turismo')
            ->assertDontSee('Vortex GT-R')
            ->assertSee('aria-current="page"', false);

        $this->assertSame('Helicópteros', $response->viewData('activeCategory')->name);
    }

    public function test_busca_ignora_acentos_e_maiusculas(): void
    {
        $this->get('/produtos?busca=MANSAO')->assertOk()->assertSee('Mansão Vista Mar');
        $this->get('/produtos?busca=helicóptero')->assertOk()->assertSee('Falcon Executivo');
    }

    public function test_busca_encontra_por_beneficio(): void
    {
        $this->get('/produtos?busca=heliponto privativo')
            ->assertSee('Falcon Executivo')
            ->assertDontSee('Kestrel Turismo');
    }

    public function test_busca_combinada_com_categoria(): void
    {
        $response = $this->get('/produtos?categoria=carros-vip&busca=placa');
        $slugs = array_map(fn ($p) => $p->slug, $response->viewData('products')->items());

        $this->assertContains('vortex-gt-r', $slugs);
        $this->assertNotContains('pacote-recomeco', $slugs);
    }

    public function test_estado_vazio(): void
    {
        $this->get('/produtos?busca=nada-existe-aqui')
            ->assertOk()
            ->assertSee('Nada encontrado')
            ->assertSee('Limpar filtros');
    }

    public function test_ordena_por_preco(): void
    {
        $asc = $this->get('/produtos?ordem=menor-preco')->viewData('products')->items();
        $desc = $this->get('/produtos?ordem=maior-preco')->viewData('products')->items();

        $this->assertLessThanOrEqual($asc[1]->priceCents, $asc[0]->priceCents);
        $this->assertGreaterThanOrEqual($desc[1]->priceCents, $desc[0]->priceCents);
        $this->assertSame('pacote-organizacao', $desc[0]->slug);
    }

    public function test_parametros_invalidos_nao_quebram_a_pagina(): void
    {
        $this->get('/produtos?categoria=nao-existe')->assertOk()->assertSee($this->total().'</strong>', false);
        $this->get('/produtos?ordem=DROP TABLE')->assertOk();
        $this->get('/produtos?busca[]=a&categoria[]=b')->assertOk();
        $this->get('/produtos?pagina=-5')->assertOk();
        $this->get('/produtos?pagina=999')->assertOk()->assertSee('Nada encontrado');
    }

    public function test_busca_e_escapada_contra_xss(): void
    {
        $this->get('/produtos?busca='.urlencode('<script>alert(1)</script>'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_busca_muito_longa_e_truncada(): void
    {
        $response = $this->get('/produtos?busca='.str_repeat('a', 500));
        $this->assertSame(60, mb_strlen($response->viewData('query')->term));
    }

    public function test_links_de_paginacao_preservam_filtros(): void
    {
        $this->get('/produtos?ordem=nome')->assertSee('ordem=nome&amp;pagina=2', false);
    }
}
