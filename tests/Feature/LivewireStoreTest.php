<?php

namespace Tests\Feature;

use App\Livewire\AddToCart;
use App\Livewire\CartCounter;
use App\Livewire\CartPage;
use App\Livewire\ProductCatalog;
use App\Services\Cart\Cart;
use Livewire\Livewire;
use Tests\TestCase;

/** Componentes Livewire da loja: carrinho, catálogo e contador do cabeçalho. */
class LivewireStoreTest extends TestCase
{
    private function cartQuantity(string $slug): int
    {
        return session(Cart::SESSION_KEY, [])[$slug] ?? 0;
    }

    public function test_adicionar_ao_carrinho_com_quantidade(): void
    {
        Livewire::test(AddToCart::class, ['slug' => 'vortex-gt-r', 'name' => 'Vortex GT-R'])
            ->call('increment')
            ->assertSet('quantity', 2)
            ->call('add')
            ->assertDispatched('cart-updated')
            ->assertDispatched('toast')
            ->assertSet('quantity', 1);

        $this->assertSame(2, $this->cartQuantity('vortex-gt-r'));
    }

    public function test_quantidade_fica_entre_1_e_o_maximo(): void
    {
        Livewire::test(AddToCart::class, ['slug' => 'vortex-gt-r', 'name' => 'Vortex GT-R'])
            ->set('quantity', 999)->assertSet('quantity', Cart::MAX_QUANTITY)
            ->set('quantity', -3)->assertSet('quantity', 1)
            ->call('decrement')->assertSet('quantity', 1);
    }

    public function test_produto_fixo_nao_pode_ser_trocado_pelo_navegador(): void
    {
        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);

        Livewire::test(AddToCart::class, ['slug' => 'vortex-gt-r', 'name' => 'Vortex GT-R'])->set('slug', 'outro-produto');
    }

    public function test_produto_indisponivel_mostra_aviso_e_nao_entra_no_carrinho(): void
    {
        Livewire::test(AddToCart::class, ['slug' => 'nao-existe', 'name' => 'X'])
            ->call('add')
            ->assertNotDispatched('cart-updated')
            ->assertDispatched('toast', type: 'error');

        $this->assertSame([], session(Cart::SESSION_KEY, []));
    }

    public function test_comprar_agora_leva_para_a_finalizacao(): void
    {
        Livewire::test(AddToCart::class, ['slug' => 'vortex-gt-r', 'name' => 'Vortex GT-R'])
            ->call('buy')
            ->assertRedirect(route('checkout.show'));

        $this->assertSame(1, $this->cartQuantity('vortex-gt-r'));
    }

    public function test_acoes_do_carrinho_tem_limite_por_minuto(): void
    {
        $component = Livewire::test(AddToCart::class, ['slug' => 'vortex-gt-r', 'name' => 'Vortex GT-R']);
        for ($i = 0; $i < 60; $i++) {
            \Illuminate\Support\Facades\RateLimiter::hit('livewire-cart:127.0.0.1', 60);
        }

        $component->call('add')->assertNotDispatched('cart-updated')->assertDispatched('toast', type: 'error');
    }

    public function test_pagina_do_carrinho_altera_e_remove_itens(): void
    {
        app(Cart::class)->add('vortex-gt-r', 2);

        Livewire::test(CartPage::class)
            ->assertSee('Vortex GT-R')
            ->call('increment', 'vortex-gt-r')
            ->assertDispatched('cart-updated');
        $this->assertSame(3, $this->cartQuantity('vortex-gt-r'));

        Livewire::test(CartPage::class)->call('decrement', 'vortex-gt-r');
        $this->assertSame(2, $this->cartQuantity('vortex-gt-r'));

        Livewire::test(CartPage::class)
            ->call('remove', 'vortex-gt-r')
            ->assertSee('Seu carrinho está vazio');
        $this->assertSame(0, $this->cartQuantity('vortex-gt-r'));
    }

    public function test_contador_do_cabecalho_mostra_a_quantidade(): void
    {
        app(Cart::class)->add('vortex-gt-r', 3);

        Livewire::test(CartCounter::class)->assertSee('3');
    }

    public function test_catalogo_filtra_sem_recarregar(): void
    {
        Livewire::test(ProductCatalog::class)
            ->set('categoria', 'helicopteros')
            ->assertSee('Falcon Executivo')
            ->assertDontSee('Vortex GT-R')
            ->set('busca', 'heliponto privativo')
            ->assertSee('Falcon Executivo')
            ->assertDontSee('Kestrel Turismo')
            ->call('clearFilters')
            ->assertSet('categoria', '')
            ->assertSet('busca', '')
            ->assertSee('Vortex GT-R');
    }

    public function test_catalogo_le_os_filtros_da_url_e_ignora_valores_invalidos(): void
    {
        Livewire::withQueryParams(['busca' => 'MANSAO', 'ordem' => 'DROP TABLE', 'pagina' => '-5'])
            ->test(ProductCatalog::class)
            ->assertSet('busca', 'MANSAO')
            ->assertSet('ordem', 'relevancia')
            ->assertSet('pagina', 1)
            ->assertSee('Mansão Vista Mar');

        Livewire::test(ProductCatalog::class)
            ->set('categoria', 'nao-existe')
            ->assertSet('categoria', '')
            ->set('busca', ['injecao'])
            ->assertOk();
    }

    public function test_catalogo_pagina_e_ordena(): void
    {
        Livewire::test(ProductCatalog::class)
            ->call('gotoPage', 2)
            ->assertSet('pagina', 2)
            ->set('ordem', 'maior-preco')
            ->assertSet('pagina', 1)
            ->assertSee('Pacote Organização');
    }

    public function test_busca_no_catalogo_e_escapada(): void
    {
        Livewire::test(ProductCatalog::class)
            ->set('busca', '<script>alert(1)</script>')
            ->assertDontSeeHtml('<script>alert(1)</script>')
            ->assertSeeHtml('&lt;script&gt;');
    }
}
