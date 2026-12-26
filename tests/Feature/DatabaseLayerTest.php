<?php

namespace Tests\Feature;

use App\Contracts\BannerRepository;
use App\Contracts\CatalogRepository;
use App\Data\CatalogQuery;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\VipPlan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseLayerTest extends TestCase
{
    public function test_seed_importa_todo_o_conteudo_demonstrativo(): void
    {
        $catalog = require database_path('data/catalog.php');
        $vip = require database_path('data/vip.php');

        $this->assertSame(count($catalog['categories']), Category::count());
        $this->assertSame(count($catalog['products']), Product::count());
        $this->assertSame(count($vip['plans']), VipPlan::count());
        $this->assertSame(1, Banner::count());
    }

    public function test_seed_pode_rodar_novamente_sem_duplicar(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(count((require database_path('data/catalog.php'))['products']), Product::count());
        $this->assertSame(1, Banner::count());
    }

    public function test_produto_inativo_some_da_loja_e_da_api(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['is_active' => false]);

        $this->get('/produtos')->assertDontSee('Vortex GT-R');
        $this->get('/produtos/vortex-gt-r')->assertNotFound();
        $this->getJson('/api/v1/products/vortex-gt-r')->assertNotFound();
        $this->get('/')->assertDontSee('Vortex GT-R');
    }

    public function test_categoria_inativa_esconde_seus_produtos(): void
    {
        Category::where('slug', 'helicopteros')->update(['is_active' => false]);

        $this->get('/produtos')->assertDontSee('Falcon Executivo')->assertDontSee('Helicópteros');
        $this->get('/produtos/falcon-executivo')->assertNotFound();
    }

    public function test_contagem_por_categoria_considera_apenas_produtos_ativos(): void
    {
        Product::where('slug', 'falcon-executivo')->update(['is_active' => false]);

        $category = app(CatalogRepository::class)->findCategory('helicopteros');
        $this->assertSame(1, $category->productCount);
    }

    public function test_busca_no_banco_ignora_acentos_e_maiusculas(): void
    {
        $repo = app(CatalogRepository::class);
        $slugs = fn (string $term) => array_map(fn ($p) => $p->slug, $repo->search(new CatalogQuery(term: $term)));

        $this->assertContains('mansao-grosse-pointe', $slugs('MANSÃO'));
        $this->assertContains('mansao-grosse-pointe', $slugs('mansao'));
        $this->assertContains('falcon-executivo', $slugs('helicoptero'));
    }

    public function test_curingas_do_like_nao_retornam_tudo(): void
    {
        $this->assertCount(0, app(CatalogRepository::class)->search(new CatalogQuery(term: '%%%')));
        $this->assertCount(0, app(CatalogRepository::class)->search(new CatalogQuery(term: '___')));
    }

    public function test_renomear_categoria_atualiza_indice_de_busca(): void
    {
        Category::where('slug', 'helicopteros')->first()->update(['name' => 'Aeronaves']);

        $slugs = array_map(fn ($p) => $p->slug, app(CatalogRepository::class)->search(new CatalogQuery(term: 'aeronaves')));
        $this->assertContains('falcon-executivo', $slugs);
    }

    public function test_alteracao_no_banco_aparece_na_loja(): void
    {
        Product::where('slug', 'vortex-gt-r')->first()->update(['price_cents' => 12345, 'name' => 'Vortex GT-R Turbo']);

        $this->get('/produtos/vortex-gt-r')->assertSee('Vortex GT-R Turbo')->assertSee('R$ 123,45');
    }

    public function test_banner_do_banco_e_usado_na_home_e_tem_padrao(): void
    {
        Banner::first()->update(['title' => 'Bem-vindo a Detroit. A cidade é sua.']);
        $this->get('/')->assertSee('Bem-vindo a Detroit.')->assertSee('A cidade é sua.');

        Banner::query()->update(['is_active' => false]);
        $this->app->forgetInstance(BannerRepository::class);
        $this->get('/')->assertSee('O sol se põe.');
    }

    public function test_configuracoes_do_banco_sobrescrevem_o_padrao(): void
    {
        app(\App\Services\Settings\StoreSettings::class)->set('discord_url', 'https://discord.gg/novo-link');

        $this->get('/')->assertSee('https://discord.gg/novo-link', false)->assertDontSee('N5zBf9FB');
    }

    public function test_desconto_trimestral_vem_das_configuracoes(): void
    {
        app(\App\Services\Settings\StoreSettings::class)->set('vip_quarterly_discount', '20');

        $this->get('/vip')->assertSee('-20%');
    }
}
