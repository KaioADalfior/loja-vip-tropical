<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StorePagesTest extends TestCase
{
    public static function pagesProvider(): array
    {
        return [
            'início' => ['/', 'O sol se põe.'],
            'produtos' => ['/produtos', 'Produtos'],
            'planos vip' => ['/vip', 'Planos VIP'],
            'informações' => ['/informacoes', 'Termos de Compra'],
        ];
    }

    #[DataProvider('pagesProvider')]
    public function test_pagina_carrega_com_layout_completo(string $uri, string $expected): void
    {
        $response = $this->get($uri);

        $response->assertOk()
            ->assertSee($expected)
            ->assertSee('class="site-header ', false)
            ->assertSee('class="site-footer ', false)
            ->assertSee('Versão demonstrativa')
            ->assertSee('images/brand/logo-tropical.webp', false);
    }

    #[DataProvider('pagesProvider')]
    public function test_aviso_legal_da_rockstar_presente_em_todas_as_paginas(string $uri, string $expected): void
    {
        $this->get($uri)->assertSee('Não é afiliado, aprovado, patrocinado ou endossado pela Rockstar Games');
    }

    public function test_link_do_discord_configurado_aparece_e_abre_em_nova_aba(): void
    {
        $this->get('/')
            ->assertSee('href="https://discord.gg/N5zBf9FB"', false)
            ->assertSee('rel="noopener noreferrer"', false);
    }

    public function test_link_do_discord_invalido_nao_e_renderizado(): void
    {
        app(\App\Services\Settings\StoreSettings::class)->set('discord_url', 'javascript:alert(1)');

        $this->get('/')->assertOk()->assertDontSee('javascript:alert(1)', false)->assertDontSee('Entrar no Discord');
    }

    public function test_item_ativo_do_menu_e_marcado(): void
    {
        $this->get('/vip')->assertSee('aria-current="page"', false);
    }

    public function test_email_de_contato_so_aparece_quando_definido(): void
    {
        $this->get('/')->assertDontSee('mailto:', false);

        app(\App\Services\Settings\StoreSettings::class)->set('contact_email', 'contato@exemplo.com');

        $this->get('/')->assertSee('mailto:contato@exemplo.com', false);
    }

    public function test_rota_inexistente_retorna_404(): void
    {
        $this->get('/pagina-que-nao-existe')->assertNotFound();
    }
}
