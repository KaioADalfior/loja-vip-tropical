<?php

namespace Tests\Feature\Admin;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\VipPlan;

class PagesAndPermissionsTest extends AdminTestCase
{
    public function test_todas_as_telas_abrem_para_o_dono(): void
    {
        $this->asOwner();

        foreach ([
            '/painel', '/painel/produtos', '/painel/produtos/create', '/painel/produtos/'.Product::first()->id.'/edit',
            '/painel/categorias', '/painel/categorias/create', '/painel/categorias/'.Category::first()->id.'/edit',
            '/painel/planos', '/painel/planos/create', '/painel/planos/'.VipPlan::first()->id.'/edit',
            '/painel/banners', '/painel/banners/create', '/painel/banners/'.Banner::first()->id.'/edit',
            '/painel/configuracoes', '/painel/logs',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_administrador_comum_nao_acessa_configuracoes(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->get('/painel/configuracoes')->assertForbidden();
        $this->put('/painel/configuracoes', ['name' => 'Hack'])->assertForbidden();
        $this->get('/painel')->assertOk()->assertDontSee('/painel/configuracoes', false);
    }

    public function test_filtros_da_lista_de_produtos(): void
    {
        $this->asOwner();
        $heli = Category::where('slug', 'helicopteros')->first();

        $this->get('/painel/produtos?categoria='.$heli->id)->assertSee('Falcon Executivo')->assertDontSee('Vortex GT-R');
        $this->get('/painel/produtos?busca=mansao')->assertSee('Mansão Vista Mar')->assertDontSee('Falcon Executivo');

        Product::where('slug', 'vortex-gt-r')->update(['is_active' => false]);
        $this->get('/painel/produtos?status=inativos')->assertSee('Vortex GT-R')->assertDontSee('Falcon Executivo');
    }

    public function test_filtro_de_logs(): void
    {
        $this->asOwner();
        $this->post('/painel/logout');
        $this->asOwner();

        $this->get('/painel/logs?evento=admin.logout')->assertOk()->assertSee('saiu do painel');
        $this->get('/painel/logs?evento=invalido')->assertOk();
    }
}
