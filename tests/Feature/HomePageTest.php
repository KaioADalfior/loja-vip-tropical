<?php

namespace Tests\Feature;

use App\Contracts\CatalogRepository;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_banner_exibe_frase_imagem_e_botoes(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('O sol se põe.')
            ->assertSee('A cidade acorda.')
            ->assertSee('images/banners/hero-praia-2560.webp', false)
            ->assertSee('href="'.route('products.index').'"', false)
            ->assertSee('href="'.route('vip').'"', false);
    }

    public function test_destaques_listam_produtos_marcados_como_destaque(): void
    {
        $featured = app(CatalogRepository::class)->featuredProducts(4);

        $this->assertNotEmpty($featured);

        $response = $this->get('/');
        foreach ($featured as $product) {
            $response->assertSee($product->name)
                ->assertSee(route('products.show', $product->slug), false)
                ->assertSee($product->formattedPrice());
        }
        $response->assertSee('data-shop-panel="destaques"', false)->assertSee('Destaques');
    }

    public function test_todas_as_categorias_aparecem_com_link_para_o_catalogo(): void
    {
        $response = $this->get('/');

        foreach (app(CatalogRepository::class)->categories() as $category) {
            $response->assertSee($category->name)
                ->assertSee(route('products.index', ['categoria' => $category->slug]), false);
        }
    }

    public function test_secoes_de_garantias_e_duvidas_sao_exibidas(): void
    {
        $this->get('/')
            ->assertSee('Ativação pela equipe')
            ->assertSee('Ficou com alguma dúvida?')
            ->assertSee(app(\App\Contracts\VipRepository::class)->faq()[0]['q']);
    }

    public function test_ranking_e_avaliacoes_ficam_para_depois(): void
    {
        // Sem compras reais ainda: nenhuma seção com compradores ou avaliações fictícias.
        $this->get('/')
            ->assertDontSee('maiores apoiadores')
            ->assertDontSee('id="avaliacoes"', false);
    }

    public function test_vitrine_tem_aba_para_cada_categoria_e_subcategoria(): void
    {
        $response = $this->get('/');

        foreach (app(CatalogRepository::class)->categories() as $category) {
            $response->assertSee('data-shop-panel="'.$category->slug.'"', false);
            foreach ($category->children as $child) {
                $response->assertSee('data-shop-panel="'.$child->slug.'"', false);
            }
        }
    }

    public function test_nenhuma_categoria_de_venda_de_moeda_do_jogo(): void
    {
        $this->get('/')->assertDontSee('Dinheiro fictício');
    }
}
