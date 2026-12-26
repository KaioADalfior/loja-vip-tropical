<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\VipComparisonRow;
use App\Models\VipPlan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CrudTest extends AdminTestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->asOwner();
    }

    private function productPayload(array $override = []): array
    {
        return array_merge([
            'category_id' => Category::where('slug', 'carros-vip')->value('id'),
            'name' => 'Carro do Painel',
            'summary' => 'Resumo',
            'description' => 'Descrição completa',
            'price' => '1.234,56',
            'benefits' => "Benefício A\nBenefício B",
            'details' => 'Tipo: Teste',
            'is_active' => '1',
            'is_featured' => '0',
        ], $override);
    }

    // ------------------------------------------------------------- Produtos

    public function test_cadastra_produto_com_imagem_e_aparece_na_loja(): void
    {
        $this->post('/painel/produtos', $this->productPayload([
            'image' => UploadedFile::fake()->image('carro.jpg', 1200, 750),
        ]))->assertRedirect('/painel/produtos')->assertSessionHas('success');

        $product = Product::where('slug', 'carro-do-painel')->firstOrFail();
        $this->assertSame(123456, $product->price_cents);
        $this->assertSame(['Benefício A', 'Benefício B'], $product->benefits);
        $this->assertStringStartsWith('storage/products/', $product->image);
        Storage::disk('public')->assertExists(substr($product->image, 8));

        $this->get('/produtos/carro-do-painel')->assertOk()->assertSee('R$ 1.234,56')->assertSee($product->image, false);
        $this->assertDatabaseHas('audit_logs', ['event' => 'product.created', 'subject_id' => $product->id]);
    }

    public function test_alterar_preco_gera_log_com_valor_antigo_e_novo(): void
    {
        $product = Product::where('slug', 'vortex-gt-r')->first();

        $this->put("/painel/produtos/{$product->id}", $this->productPayload([
            'category_id' => $product->category_id, 'name' => $product->name, 'slug' => $product->slug, 'price' => '99,90',
        ]))->assertRedirect('/painel/produtos');

        $log = AuditLog::where('event', 'product.price_changed')->latest('id')->first();
        $this->assertSame(['de' => 'R$ 89,90', 'para' => 'R$ 99,90'], $log->properties);
        $this->assertDatabaseHas('audit_logs', ['event' => 'product.updated', 'subject_id' => $product->id]);
    }

    public function test_salvar_sem_alteracoes_nao_gera_log_de_edicao(): void
    {
        $p = Product::where('slug', 'vortex-gt-r')->first();

        $this->put("/painel/produtos/{$p->id}", [
            'category_id' => $p->category_id, 'name' => $p->name, 'slug' => $p->slug, 'summary' => $p->summary,
            'description' => $p->description, 'price' => '89,90', 'badge' => $p->badge,
            'benefits' => implode("\n", $p->benefits), 'details' => collect($p->details)->map(fn ($v, $k) => "$k: $v")->implode("\n"),
            'is_active' => '1', 'is_featured' => '1', 'sort_order' => $p->sort_order,
        ])->assertRedirect();

        $this->assertDatabaseMissing('audit_logs', ['event' => 'product.updated']);
        $this->assertDatabaseMissing('audit_logs', ['event' => 'product.price_changed']);
    }

    public function test_trocar_e_remover_imagem_apaga_o_arquivo_antigo(): void
    {
        $this->post('/painel/produtos', $this->productPayload(['image' => UploadedFile::fake()->image('a.jpg', 800, 500)]));
        $product = Product::where('slug', 'carro-do-painel')->first();
        $old = substr($product->image, 8);

        $this->put("/painel/produtos/{$product->id}", $this->productPayload(['slug' => 'carro-do-painel', 'image' => UploadedFile::fake()->image('b.png', 800, 500)]));
        Storage::disk('public')->assertMissing($old);
        $new = substr($product->fresh()->image, 8);
        Storage::disk('public')->assertExists($new);

        $this->put("/painel/produtos/{$product->id}", $this->productPayload(['slug' => 'carro-do-painel', 'remove_image' => '1']));
        $this->assertNull($product->fresh()->image);
        Storage::disk('public')->assertMissing($new);
    }

    public function test_exclui_produto(): void
    {
        $product = Product::where('slug', 'raptor-street')->first();

        $this->delete("/painel/produtos/{$product->id}")->assertRedirect('/painel/produtos');

        $this->assertModelMissing($product);
        $this->get('/produtos/raptor-street')->assertNotFound();
        $this->assertDatabaseHas('audit_logs', ['event' => 'product.deleted']);
    }

    public function test_validacao_mostra_erros_em_portugues(): void
    {
        $this->from('/painel/produtos/create')->post('/painel/produtos', ['price' => 'abc'])
            ->assertRedirect('/painel/produtos/create')
            ->assertSessionHasErrors(['name' => 'O campo nome é obrigatório.', 'price_cents']);
    }

    // ------------------------------------------------------------- Categorias

    public function test_nao_exclui_categoria_com_produtos(): void
    {
        $category = Category::where('slug', 'helicopteros')->first();

        $this->delete("/painel/categorias/{$category->id}")->assertSessionHas('error');
        $this->assertModelExists($category);
    }

    public function test_exclui_categoria_vazia(): void
    {
        $category = Category::create(['slug' => 'vazia', 'name' => 'Vazia', 'icon' => 'package']);

        $this->delete("/painel/categorias/{$category->id}")->assertSessionHas('success');
        $this->assertModelMissing($category);
    }

    // ------------------------------------------------------------- Planos

    public function test_apenas_um_plano_recomendado(): void
    {
        $diamante = VipPlan::where('slug', 'diamante')->first();

        $this->put("/painel/planos/{$diamante->id}", [
            'name' => $diamante->name, 'slug' => 'diamante', 'tier' => 'diamond', 'icon' => 'gem', 'price' => '69,90',
            'duration_days' => 30, 'benefits' => implode("\n", $diamante->benefits), 'is_recommended' => '1', 'is_active' => '1',
        ])->assertRedirect('/painel/planos');

        $this->assertSame(['diamante'], VipPlan::where('is_recommended', true)->pluck('slug')->all());
        $this->get('/vip')->assertSee('plan--diamond plan--featured', false);
    }

    public function test_renomear_identificador_do_plano_preserva_comparativo(): void
    {
        $ouro = VipPlan::where('slug', 'ouro')->first();

        $this->put("/painel/planos/{$ouro->id}", [
            'name' => 'VIP Ouro', 'slug' => 'ouro-plus', 'tier' => 'gold', 'icon' => 'crown', 'price' => '39,90',
            'duration_days' => 30, 'benefits' => 'A', 'is_recommended' => '1', 'is_active' => '1',
        ]);

        $row = VipComparisonRow::where('label', 'Prioridade na fila')->first();
        $this->assertSame('Nível 2', $row->values['ouro-plus']);
        $this->assertArrayNotHasKey('ouro', $row->values);
    }

    public function test_cria_e_exclui_plano(): void
    {
        $this->post('/painel/planos', [
            'name' => 'VIP Bronze', 'tier' => 'silver', 'icon' => 'medal', 'price' => '9,90', 'duration_days' => 15,
            'benefits' => "A\nB", 'is_active' => '1',
        ])->assertRedirect('/painel/planos');

        $plan = VipPlan::where('slug', 'vip-bronze')->firstOrFail();
        $this->get('/vip')->assertSee('VIP Bronze')->assertSee('/ 15 dias');

        $this->delete("/painel/planos/{$plan->id}")->assertRedirect();
        $this->assertModelMissing($plan);
    }

    // ------------------------------------------------------------- Banners

    public function test_banner_novo_vai_ao_ar_e_exclusao_volta_ao_padrao(): void
    {
        $this->post('/painel/banners', [
            'title' => 'Bem-vindo a Detroit. A cidade é sua.', 'image' => UploadedFile::fake()->image('b.jpg', 2560, 1280), 'is_active' => '1', 'sort_order' => '0',
        ])->assertRedirect('/painel/banners');

        $banner = Banner::latest('id')->first();
        $this->get('/')->assertSee('Bem-vindo a Detroit.')->assertSee($banner->image, false);

        Banner::query()->where('id', '!=', $banner->id)->delete();
        $this->delete("/painel/banners/{$banner->id}")->assertRedirect();
        Storage::disk('public')->assertMissing(substr($banner->image, 8));
        $this->get('/')->assertSee('O sol se põe.');
    }

    // ------------------------------------------------------------- Configurações

    public function test_configuracoes_atualizam_a_loja_e_gera_log(): void
    {
        $this->put('/painel/configuracoes', [
            'name' => 'TROPICAL ROLEPLAY', 'short_description' => 'Nova descrição', 'discord_url' => 'https://discord.gg/novo',
            'contact_email' => 'contato@tropical.com', 'vip_quarterly_discount' => '15',
            'logo' => UploadedFile::fake()->image('logo.png', 600, 300),
        ])->assertRedirect('/painel/configuracoes');

        $this->get('/')->assertSee('https://discord.gg/novo', false)->assertSee('contato@tropical.com')->assertSee('storage/brand/', false);
        $this->get('/vip')->assertSee('-15%');

        $log = AuditLog::where('event', 'settings.updated')->first();
        $this->assertEqualsCanonicalizing(['short_description', 'discord_url', 'contact_email', 'vip_quarterly_discount', 'logo'], $log->properties['campos']);
        $this->assertSame('15', Setting::find('vip_quarterly_discount')->value);
    }
}
