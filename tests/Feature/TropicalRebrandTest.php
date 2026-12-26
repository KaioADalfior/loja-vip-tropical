<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Settings\StoreSettings;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Nova identidade TROPICAL ROLEPLAY: dados antigos convertidos, loja renovada e painel intacto. */
class TropicalRebrandTest extends TestCase
{
    private function runRebrand(): void
    {
        $migration = require database_path('migrations/2026_11_25_000100_rebrand_to_tropical_roleplay.php');
        $migration->up();
    }

    public function test_migracao_converte_dados_antigos_de_detroit(): void
    {
        // Simula um banco da versão anterior
        Setting::updateOrCreate(['key' => 'name'], ['value' => 'DETROIT ROLEPLAY']);
        Setting::updateOrCreate(['key' => 'logo'], ['value' => 'storage/brand/antiga.png']);
        Setting::updateOrCreate(['key' => 'hero_subtitle'], ['value' => 'VIPs, veículos, propriedades e personalização para quem quer deixar marca nas ruas de Detroit.']);
        Setting::updateOrCreate(['key' => 'short_description'], ['value' => 'Texto próprio sobre Detroit.']);
        Banner::query()->update([
            'title' => 'A cidade não dorme. Seu nome também não precisa.',
            'image' => 'images/banners/hero-detroit-2560.webp',
            'image_small' => 'images/banners/hero-detroit-1440.webp',
            'image_fallback' => 'images/banners/hero-detroit-1440.jpg',
        ]);
        $mansion = Product::where('slug', 'mansao-grosse-pointe')->firstOrFail();
        $mansion->update([
            'name' => 'Mansão Grosse Pointe',
            'description' => 'Ampla, reservada e com vista para o lago. A Mansão Grosse Pointe é o endereço de quem já conquistou a cidade. Inclui garagem para seis veículos e baú de armazenamento ampliado.',
            'details' => ['Tipo' => 'Mansão', 'Região' => 'Grosse Pointe'],
        ]);
        Category::where('slug', 'helicopteros')->update(['description' => 'Atravesse Detroit por cima do trânsito.']);
        $custom = Product::where('slug', 'vortex-gt-r')->firstOrFail();
        $custom->update(['summary' => 'Texto editado no painel, sem cidade.']);

        $this->runRebrand();
        app(StoreSettings::class)->flush();

        $this->assertSame('TROPICAL ROLEPLAY', app(StoreSettings::class)->name());
        $this->assertNull(Setting::find('logo'));
        $this->assertNull(Setting::find('hero_subtitle'));
        $this->assertSame('Texto próprio sobre Tropical.', Setting::find('short_description')->value);

        $banner = Banner::first();
        $this->assertSame('O sol se põe. A cidade acorda.', $banner->title);
        $this->assertSame('images/banners/hero-tropical-2560.webp', $banner->image);

        $mansion->refresh();
        $this->assertSame('Mansão Vista Mar', $mansion->name);
        $this->assertSame('mansao-grosse-pointe', $mansion->slug, 'o endereço do produto não muda');
        $this->assertStringContainsString('vista para o mar', $mansion->description);
        $this->assertSame('Orla Oeste', $mansion->details['Região']);
        $this->assertSame('Atravesse a Tropical por cima do trânsito.', Category::where('slug', 'helicopteros')->value('description'));
        $this->assertSame('Texto editado no painel, sem cidade.', $custom->fresh()->summary);

        // Busca continua funcionando com o novo nome
        $this->get('/produtos?busca=vista mar')->assertOk()->assertSee('Mansão Vista Mar');
        $this->assertSame(0, DB::table('products')->where('description', 'like', '%Detroit%')->count());
        $this->assertSame(0, DB::table('products')->where('description', 'like', '%Los Santos%')->count());
    }

    public function test_migracao_mantem_nome_personalizado(): void
    {
        Setting::updateOrCreate(['key' => 'name'], ['value' => 'Outro Nome RP']);

        $this->runRebrand();

        $this->assertSame('Outro Nome RP', Setting::find('name')->value);
    }

    public function test_loja_exibe_nova_identidade(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('TROPICAL ROLEPLAY')
            ->assertSee('images/brand/logo-tropical.webp', false)
            ->assertSee('Bem-vindo à Tropical')
            ->assertSee('brand__verified', false)
            ->assertSee('Conheça a nossa loja! Aqui você nos ajuda a manter o servidor online e ainda recebe benefícios em troca!')
            ->assertDontSee('Los Santos')
            ->assertSee('cat-tile', false)
            ->assertSee('Benefícios VIP')
            ->assertSee('VIP Ouro')
            ->assertDontSee('DETROIT')
            ->assertDontSee('logo-detroit', false);
    }

    public function test_painel_mantem_o_visual_e_so_troca_a_logo(): void
    {
        $admin = Admin::create(['name' => 'Dono', 'email' => 'dono@tropical.test', 'password' => 'SenhaForte!2026x', 'role' => 'owner', 'is_active' => true]);

        $page = $this->actingAs($admin, 'admin')->get('/painel')->assertOk();
        $page->assertSee('images/brand/logo-tropical.webp', false)
            ->assertSee('class="admin-scale"', false)
            ->assertDontSee('tropical-heading', false)
            ->assertDontSee('Bem-vindo à Tropical');

        // O tema tropical só é importado pela loja
        $this->assertStringNotContainsString('theme.css', file_get_contents(resource_path('css/admin.css')));
        $this->assertStringNotContainsString('tropical.css', file_get_contents(resource_path('css/admin.css')));
        $this->assertStringContainsString("@import './store/theme.css';", file_get_contents(resource_path('css/store.css')));
    }

    public function test_segunda_migracao_troca_los_santos_por_tropical(): void
    {
        Setting::updateOrCreate(['key' => 'hero_subtitle'], ['value' => 'Viva o melhor do Roleplay em Los Santos.']);
        Product::where('slug', 'pacote-motor-city')->firstOrFail()->update([
            'name' => 'Pacote Los Santos Clássico',
            'description' => 'O clima de Los Santos em um único pacote.',
        ]);

        $migration = require database_path('migrations/2026_11_25_000200_tropical_texts_and_footer.php');
        $migration->up();

        $this->assertSame('Viva o melhor do Roleplay na Tropical.', Setting::find('hero_subtitle')->value);
        $product = Product::where('slug', 'pacote-motor-city')->firstOrFail();
        $this->assertSame('Pacote Tropical Clássico', $product->name);
        $this->assertSame('O clima da Tropical em um único pacote.', $product->description);
        $this->assertSame(config('store.short_description'), Setting::find('short_description')->value);
    }

    public function test_card_e_pagina_do_produto_no_novo_layout(): void
    {
        $this->get('/produtos')->assertOk()
            ->assertSee('À vista no Pix')
            ->assertSee('Comprar agora')
            ->assertSee('pcard__pix', false);

        $this->get('/produtos/vortex-gt-r')->assertOk()
            ->assertSee('pdp-hero__buybox', false)
            ->assertSee('Segurança total')
            ->assertSee('side-card__pay', false)
            ->assertSee('>Descrição<', false);
    }

    public function test_termos_de_compra_publicados(): void
    {
        $this->get('/informacoes')->assertOk()
            ->assertSee('Termos de Compra · TROPICAL RP')
            ->assertSee('Doações e ausência de reembolso')
            ->assertSee('Ao efetuar uma doação, você está de acordo com os termos acima!')
            ->assertDontSee('Brasilândia');
    }
}
