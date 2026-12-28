<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;

/** Preço original "De" no produto e Instagram nas configurações. */
class ComparePriceAndContactAdminTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->asOwner();
    }

    public function test_preco_original_deve_ser_maior_que_o_preco(): void
    {
        $base = [
            'category_id' => Category::where('slug', 'carros-vip')->value('id'),
            'name' => 'Promo', 'slug' => 'promo', 'summary' => 'Resumo', 'description' => 'Desc', 'price' => '100,00', 'is_active' => '1',
        ];

        $this->from('/painel/produtos/create')->post('/painel/produtos', $base + ['compare_price' => '90,00'])
            ->assertSessionHasErrors(['compare_price_cents' => 'O preço original deve ser maior que o preço atual (ou fique em branco).']);

        // Texto inválido é recusado (centavos são aceitos: ver FractionalPricesTest).
        $this->post('/painel/produtos', $base + ['compare_price' => 'abc'])->assertSessionHasErrors('compare_price_cents');

        $this->post('/painel/produtos', $base + ['compare_price' => '150'])->assertRedirect();
        $this->assertSame(15000, Product::where('slug', 'promo')->value('compare_price_cents'));
        $this->get('/produtos/promo')->assertSee('-33%')->assertSee('150 TPP');

        // Apagar o campo remove a promoção.
        $product = Product::where('slug', 'promo')->first();
        $this->put("/painel/produtos/{$product->id}", $base + ['compare_price' => ''])->assertRedirect();
        $this->assertNull($product->fresh()->compare_price_cents);
    }

    public function test_instagram_nas_configuracoes(): void
    {
        $payload = ['name' => 'DETROIT ROLEPLAY', 'instagram_url' => 'https://instagram.com/detroitrp'];

        $this->put('/painel/configuracoes', $payload)->assertRedirect('/painel/configuracoes')->assertSessionHasNoErrors();
        $this->get('/')->assertSee('href="https://instagram.com/detroitrp"', false);

        $this->from('/painel/configuracoes')->put('/painel/configuracoes', ['instagram_url' => 'https://site-falso.com/instagram.com/x'] + $payload)
            ->assertSessionHasErrors('instagram_url');
    }

    public function test_painel_nao_tem_mais_avaliacoes(): void
    {
        $this->get('/painel/avaliacoes')->assertNotFound();
        $this->get('/painel')->assertDontSee('Avaliações');
    }
}
