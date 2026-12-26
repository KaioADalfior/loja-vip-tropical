<?php

namespace Tests\Feature;

use App\Contracts\CatalogRepository;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    public function test_todos_os_produtos_possuem_pagina_de_detalhes(): void
    {
        foreach (app(CatalogRepository::class)->products() as $product) {
            $response = $this->get(route('products.show', $product->slug));

            $response->assertOk()
                ->assertSee($product->name)
                ->assertSee($product->formattedPrice())
                ->assertSee('Benefícios inclusos')
                ->assertSee('Voltar ao catálogo')
                ->assertSee('Pagamento online em breve');

            foreach ($product->benefits as $benefit) {
                $response->assertSee($benefit);
            }
        }
    }

    public function test_botoes_de_compra_enviam_o_produto_ao_carrinho(): void
    {
        $this->get(route('products.show', 'vortex-gt-r'))
            ->assertSee('Comprar agora')
            ->assertSee('Adicionar ao carrinho')
            ->assertSee('action="'.route('cart.add').'"', false)
            ->assertSee('name="produto" value="vortex-gt-r"', false);
    }

    public function test_preco_original_mostra_valor_riscado_e_desconto(): void
    {
        // Kaiser GT Coupé: de R$ 79,90 por R$ 69,90 → 12% (arredondado para baixo)
        $this->get('/produtos/kaiser-gt-coupe')
            ->assertSee('-12%')
            ->assertSee('R$ 79,90')
            ->assertSee('R$ 69,90');

        $this->get('/produtos/vortex-gt-r')->assertDontSee('discount-tag--lg', false);
    }

    public function test_descricao_aceita_formatacao_simples_e_remove_html(): void
    {
        \App\Models\Product::where('slug', 'vortex-gt-r')->update([
            'description' => "**Benefícios permanentes:**\n\n- Garagem +5\n- Nome no chat\n\n---\n\n<script>alert(1)</script> [link](javascript:alert(2))",
        ]);

        $this->get('/produtos/vortex-gt-r')
            ->assertSee('<strong>Benefícios permanentes:</strong>', false)
            ->assertSee('<li>Garagem +5</li>', false)
            ->assertSee('<hr />', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('javascript:alert(2)', false);
    }

    public function test_pagina_do_produto_nao_mostra_avaliacoes(): void
    {
        $this->get('/produtos/vortex-gt-r')->assertOk()->assertDontSee('Avaliações');
    }

    public function test_produto_inexistente_retorna_404(): void
    {
        $this->get('/produtos/produto-que-nao-existe')->assertNotFound();
    }

    public function test_slug_com_caracteres_invalidos_retorna_404(): void
    {
        $this->get('/produtos/..%2F..%2Fenv')->assertNotFound();
        $this->get('/produtos/<script>')->assertNotFound();
    }

    public function test_mostra_produtos_relacionados_da_mesma_categoria(): void
    {
        $this->get('/produtos/vortex-gt-r')
            ->assertSee('Você também pode gostar')
            ->assertSee('Phantom S Coupé')
            ->assertSee('Raptor Street');
    }

    public function test_voltar_ao_catalogo_preserva_filtros_quando_vem_do_catalogo(): void
    {
        $from = route('products.index', ['categoria' => 'carros-vip', 'ordem' => 'nome']);

        $this->from($from)->get('/produtos/vortex-gt-r')
            ->assertSee('href="'.e($from).'"', false);
    }

    public function test_voltar_ao_catalogo_ignora_origem_externa_ou_outro_produto(): void
    {
        $this->from('https://site-malicioso.com/produtos')->get('/produtos/vortex-gt-r')
            ->assertDontSee('site-malicioso')
            ->assertSee('href="'.route('products.index').'"', false);

        $this->from(route('products.show', 'raptor-street'))->get('/produtos/vortex-gt-r')
            ->assertViewHas('backUrl', route('products.index'));
    }

    public function test_botao_copiar_link_aponta_para_o_produto(): void
    {
        $this->get('/produtos/vortex-gt-r')
            ->assertSee('data-copy-link="'.route('products.show', 'vortex-gt-r').'"', false);
    }
}
