<?php

namespace Tests\Unit;

use App\Data\CatalogQuery;
use App\Services\Catalog\ArrayCatalogRepository;
use App\Support\Money;
use PHPUnit\Framework\TestCase;

class CatalogRepositoryTest extends TestCase
{
    private function repo(): ArrayCatalogRepository
    {
        return new ArrayCatalogRepository([
            'categories' => [
                ['slug' => 'carros', 'name' => 'Carros', 'description' => 'd', 'icon' => 'car'],
                ['slug' => 'casas', 'name' => 'Casas', 'description' => 'd', 'icon' => 'house'],
            ],
            'products' => [
                ['slug' => 'a', 'name' => 'A', 'category' => 'carros', 'summary' => 's', 'description' => 'd', 'price_cents' => 1000, 'featured' => true],
                ['slug' => 'b', 'name' => 'B', 'category' => 'carros', 'summary' => 's', 'description' => 'd', 'price_cents' => 2000],
                ['slug' => 'c', 'name' => 'C', 'category' => 'inexistente', 'summary' => 's', 'description' => 'd', 'price_cents' => 3000, 'featured' => true],
            ],
        ]);
    }

    public function test_conta_produtos_por_categoria(): void
    {
        $categories = $this->repo()->categories();

        $this->assertSame(2, $categories[0]->productCount);
        $this->assertSame(0, $categories[1]->productCount);
    }

    public function test_ignora_produto_com_categoria_inexistente(): void
    {
        $this->assertNull($this->repo()->findProduct('c'));
        $this->assertCount(2, $this->repo()->products());
    }

    public function test_destaques_e_filtro_por_categoria(): void
    {
        $this->assertSame(['a'], array_map(fn ($p) => $p->slug, $this->repo()->featuredProducts()));
        $this->assertCount(2, $this->repo()->products('carros'));
        $this->assertCount(0, $this->repo()->products('casas'));
    }

    public function test_formata_preco_em_reais(): void
    {
        $this->assertSame('R$ 89,90', Money::brl(8990));
        $this->assertSame('R$ 1.249,00', Money::brl(124900));
        $this->assertSame('R$ 0,00', Money::brl(0));
    }

    public function test_busca_exige_todos_os_termos(): void
    {
        $repo = new ArrayCatalogRepository([
            'categories' => [['slug' => 'x', 'name' => 'Veículos', 'description' => 'd', 'icon' => 'car']],
            'products' => [
                ['slug' => 'p1', 'name' => 'Carro Azul', 'category' => 'x', 'summary' => 'rápido', 'description' => 'd', 'price_cents' => 1],
                ['slug' => 'p2', 'name' => 'Carro Vermelho', 'category' => 'x', 'summary' => 'lento', 'description' => 'd', 'price_cents' => 2],
            ],
        ]);

        $slugs = fn ($r) => array_map(fn ($p) => $p->slug, $r);

        $this->assertSame(['p1', 'p2'], $slugs($repo->search(new CatalogQuery(term: 'carro'))));
        $this->assertSame(['p1'], $slugs($repo->search(new CatalogQuery(term: 'carro rapido'))));
        $this->assertSame(['p1', 'p2'], $slugs($repo->search(new CatalogQuery(term: 'veiculos'))));
        $this->assertSame([], $slugs($repo->search(new CatalogQuery(term: 'moto'))));
        $this->assertSame(['p2', 'p1'], $slugs($repo->search(new CatalogQuery(sort: 'maior-preco'))));
    }

    public function test_relacionados_nao_incluem_o_proprio_produto(): void
    {
        $repo = $this->repo();
        $related = $repo->related($repo->findProduct('a'));

        $this->assertNotContains('a', array_map(fn ($p) => $p->slug, $related));
        $this->assertSame('b', $related[0]->slug);
    }
}
