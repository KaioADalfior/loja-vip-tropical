<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PublicApiTest extends TestCase
{
    public function test_lista_categorias(): void
    {
        $topLevel = collect((require database_path('data/catalog.php'))['categories'])->whereNull('parent')->count();

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('meta.demo', true)
            ->assertJsonCount($topLevel, 'data')
            ->assertJsonStructure(['data' => [['slug', 'name', 'description', 'icon', 'product_count']]]);
    }

    public function test_api_nunca_expoe_webhooks(): void
    {
        \App\Models\DiscordWebhook::create(['event' => 'paid', 'url' => 'https://discord.com/api/webhooks/123456789012345678/segredo-super-secreto-1234567890']);

        foreach (['/api/v1/categories', '/api/v1/products', '/api/v1/products/vortex-gt-r', '/api/v1/vip/plans'] as $uri) {
            $body = $this->getJson($uri)->assertOk()->getContent();
            $this->assertStringNotContainsString('webhook', $body, $uri);
            $this->assertStringNotContainsString('segredo', $body, $uri);
        }
    }

    public function test_lista_produtos_com_filtros_e_paginacao(): void
    {
        $this->getJson('/api/v1/products?categoria=helicopteros&ordem=menor-preco')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.filters.categoria', 'helicopteros')
            ->assertJsonPath('data.0.slug', 'kestrel-turismo')
            ->assertJsonPath('data.0.price.demo', true);

        $this->getJson('/api/v1/products?busca=mansao')->assertJsonPath('data.0.slug', 'mansao-grosse-pointe');
    }

    public function test_detalhe_do_produto_e_404_em_json(): void
    {
        $this->getJson('/api/v1/products/vortex-gt-r')
            ->assertOk()
            ->assertJsonPath('data.name', 'Vortex GT-R')
            ->assertJsonPath('data.price.cents', 9000)
            ->assertJsonPath('data.price.points', 90)
            ->assertJsonPath('data.price.currency', 'TPP')
            ->assertJsonPath('data.price.formatted', '90 TPP');

        $this->getJson('/api/v1/products/nao-existe')->assertNotFound()->assertJsonPath('message', 'Produto não encontrado.');
    }

    public function test_lista_planos_vip(): void
    {
        $this->getJson('/api/v1/vip/plans')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.1.slug', 'ouro')
            ->assertJsonPath('data.1.recommended', true)
            ->assertJsonPath('meta.quarterly_discount', 10);
    }

    public function test_api_e_somente_leitura(): void
    {
        $this->postJson('/api/v1/products', ['name' => 'x'])->assertStatus(405);
        $this->deleteJson('/api/v1/products/vortex-gt-r')->assertStatus(405);
    }

    public function test_limite_de_requisicoes(): void
    {
        RateLimiter::clear('api-public');

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/categories')->assertOk();
        }

        $this->getJson('/api/v1/categories')->assertStatus(429);
    }

    public function test_produto_em_promocao_informa_preco_original_e_desconto(): void
    {
        \App\Models\Product::where('slug', 'vortex-gt-r')->update(['price_cents' => 7500, 'compare_price_cents' => 10000]);

        $this->getJson('/api/v1/products/vortex-gt-r')
            ->assertJsonPath('data.price.compare_cents', 10000)
            ->assertJsonPath('data.price.discount_percent', 25);
    }
}
