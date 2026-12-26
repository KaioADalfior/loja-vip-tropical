<?php

namespace Tests\Feature;

use App\Contracts\CatalogRepository;
use App\Data\CatalogQuery;
use App\Models\Category;
use App\Models\Product;
use Tests\Feature\Admin\AdminTestCase;

class SubcategoryTest extends AdminTestCase
{

    // ------------------------------------------------------------- Loja

    public function test_filtrar_pela_categoria_principal_inclui_subcategorias(): void
    {
        $response = $this->get('/produtos?categoria=carros')->assertOk();
        $slugs = array_map(fn ($p) => $p->slug, $response->viewData('products')->items());

        $this->assertContains('vortex-gt-r', $slugs);         // Carros VIP
        $this->assertContains('sentinel-blindado', $slugs);   // Carros Blindados
        $this->assertContains('kaiser-gt-coupe', $slugs);     // Carros Importados
        $this->assertContains('cometa-16-classico', $slugs);  // Carros Brasileiros
        $this->assertNotContains('falcon-executivo', $slugs);

        $response->assertSee('aria-controls="sub-carros-link"', false)->assertSee('Carros Importados')->assertSee('Carros Brasileiros');
    }

    public function test_filtrar_pela_subcategoria_mostra_so_ela_e_mantem_a_familia(): void
    {
        $response = $this->get('/produtos?categoria=carros-importados')->assertOk();
        $slugs = array_map(fn ($p) => $p->slug, $response->viewData('products')->items());

        $this->assertEqualsCanonicalizing(['kaiser-gt-coupe', 'ronin-r34-street'], $slugs);
        $response->assertSee('Catálogo · Carros')->assertSee('Carros › Carros Importados');
        // A família fica aberta na barra lateral e a subcategoria aparece como ativa.
        $this->assertMatchesRegularExpression('/id="sub-carros-link"(?![^>]*hidden)/', $response->getContent());
        $this->assertMatchesRegularExpression('/id="sub-carros-link"[^>]*>.*?setCategory\(\'carros-importados\'\)[^>]*aria-current="page"/s', $response->getContent());
    }

    public function test_pagina_do_produto_mostra_a_hierarquia_no_caminho(): void
    {
        $this->get('/produtos/kaiser-gt-coupe')
            ->assertSeeInOrder(['Produtos', 'Carros', 'Carros Importados', 'Kaiser GT Coupé'])
            ->assertSee('Carros › Carros Importados');
    }

    public function test_home_mostra_apenas_categorias_principais_com_subcategorias(): void
    {
        $categories = app(CatalogRepository::class)->categories();
        $carros = collect($categories)->firstWhere('slug', 'carros');

        $this->assertNull(collect($categories)->firstWhere('slug', 'carros-importados'));
        $this->assertSame(['carros-vip', 'carros-blindados', 'carros-importados', 'carros-brasileiros'], array_map(fn ($c) => $c->slug, $carros->children));
        $this->assertSame(9, $carros->productCount);

        $this->get('/')->assertSee('id="sub-carros-tabs"', false)->assertSee('Carros Brasileiros');
    }

    public function test_categoria_principal_inativa_esconde_produtos_das_subcategorias(): void
    {
        Category::where('slug', 'carros')->update(['is_active' => false]);

        $this->get('/produtos/kaiser-gt-coupe')->assertNotFound();
        $this->get('/produtos?categoria=carros-importados')->assertOk();
        $this->assertSame([], app(CatalogRepository::class)->products('carros-importados'));
    }

    public function test_busca_pelo_nome_da_categoria_principal_encontra_produtos_das_subcategorias(): void
    {
        $slugs = array_map(fn ($p) => $p->slug, app(CatalogRepository::class)->search(new CatalogQuery(term: 'carros')));

        $this->assertContains('kaiser-gt-coupe', $slugs);
        $this->assertContains('tupa-picape-4x4', $slugs);
    }

    public function test_api_exibe_subcategorias_e_categoria_pai(): void
    {
        $this->getJson('/api/v1/categories')
            ->assertJsonFragment(['slug' => 'carros-importados', 'parent' => ['slug' => 'carros', 'name' => 'Carros']]);

        $this->getJson('/api/v1/products/kaiser-gt-coupe')
            ->assertJsonPath('data.category.slug', 'carros-importados')
            ->assertJsonPath('data.category.parent.slug', 'carros');

        $this->getJson('/api/v1/products?categoria=carros')->assertJsonPath('meta.total', 9);
    }

    // ------------------------------------------------------------- Painel

    public function test_cria_subcategoria_pelo_painel(): void
    {
        $this->asOwner();
        $carros = Category::where('slug', 'carros')->first();

        $this->post('/painel/categorias', [
            'parent_id' => $carros->id, 'name' => 'Carros Elétricos', 'icon' => 'zap', 'is_active' => '1',
        ])->assertRedirect('/painel/categorias');

        $sub = Category::where('slug', 'carros-eletricos')->firstOrFail();
        $this->assertSame($carros->id, $sub->parent_id);
        $this->assertDatabaseHas('audit_logs', ['event' => 'category.created', 'description' => 'Categoria "Carros › Carros Elétricos" criada']);

        $this->get('/painel/categorias')->assertSeeInOrder(['Carros', 'Carros Elétricos', 'Helicópteros']);
    }

    public function test_hierarquia_tem_apenas_um_nivel(): void
    {
        $this->asOwner();
        $importados = Category::where('slug', 'carros-importados')->first();
        $carros = Category::where('slug', 'carros')->first();
        $heli = Category::where('slug', 'helicopteros')->first();

        // Subcategoria não pode ser pai
        $this->post('/painel/categorias', ['parent_id' => $importados->id, 'name' => 'Neta', 'icon' => 'car'])
            ->assertSessionHasErrors('parent_id');

        // Categoria com subcategorias não pode virar subcategoria
        $this->put("/painel/categorias/{$carros->id}", ['parent_id' => $heli->id, 'name' => 'Carros', 'slug' => 'carros', 'icon' => 'car'])
            ->assertSessionHasErrors('parent_id');

        // Não pode ser pai de si mesma
        $this->put("/painel/categorias/{$heli->id}", ['parent_id' => $heli->id, 'name' => $heli->name, 'slug' => $heli->slug, 'icon' => $heli->icon])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_nao_exclui_categoria_principal_com_subcategorias(): void
    {
        $this->asOwner();
        $carros = Category::where('slug', 'carros')->first();

        $this->delete("/painel/categorias/{$carros->id}")->assertSessionHas('error');
        $this->assertModelExists($carros);
    }

    public function test_formulario_de_produto_agrupa_subcategorias(): void
    {
        $this->asOwner()->get('/painel/produtos/create')
            ->assertSee('<optgroup label="Carros">', false)
            ->assertSee('Carros (geral)')
            ->assertSee('Carros Importados');
    }

    public function test_filtro_do_painel_pela_principal_inclui_subcategorias(): void
    {
        $carros = Category::where('slug', 'carros')->first();

        $this->asOwner()->get('/painel/produtos?categoria='.$carros->id)
            ->assertSee('Kaiser GT Coupé')->assertSee('Vortex GT-R')->assertDontSee('Falcon Executivo')
            ->assertSee('Carros › Carros Importados');
    }

    public function test_mover_categoria_atualiza_busca(): void
    {
        $heli = Category::where('slug', 'helicopteros')->first();
        $nova = Category::create(['slug' => 'aeronaves', 'name' => 'Aeronaves', 'icon' => 'zap']);
        $heli->update(['parent_id' => $nova->id]);

        $this->assertStringContainsString('aeronaves', Product::where('slug', 'falcon-executivo')->value('search_index'));
    }

    public function test_seed_nao_sobrescreve_edicoes_e_encaixa_hierarquia_em_banco_antigo(): void
    {
        // Simula banco anterior às subcategorias + edição feita no painel.
        Category::where('slug', 'carros-vip')->update(['parent_id' => null]);
        Product::where('slug', 'vortex-gt-r')->update(['price_cents' => 77700, 'name' => 'Vortex Editado']);

        $this->seed(\Database\Seeders\DemoCatalogSeeder::class);

        $this->assertSame(Category::where('slug', 'carros')->value('id'), Category::where('slug', 'carros-vip')->value('parent_id'));
        $this->assertSame(77700, Product::where('slug', 'vortex-gt-r')->value('price_cents'));
        $this->assertSame('Vortex Editado', Product::where('slug', 'vortex-gt-r')->value('name'));
    }
}
