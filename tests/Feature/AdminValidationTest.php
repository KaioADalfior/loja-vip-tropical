<?php

namespace Tests\Feature;

use App\Http\Requests\Admin\BannerRequest;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Requests\Admin\StoreSettingsRequest;
use App\Http\Requests\Admin\VipPlanRequest;
use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Valida as regras que o Painel Administrativo (Etapa 7) vai usar,
 * através de rotas temporárias registradas só para o teste.
 */
class AdminValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'category' => CategoryRequest::class,
            'product' => ProductRequest::class,
            'plan' => VipPlanRequest::class,
            'banner' => BannerRequest::class,
            'settings' => StoreSettingsRequest::class,
        ] as $name => $class) {
            Route::post("/_test/{$name}", fn () => response()->json(
                array_map(fn ($v) => is_object($v) ? '[arquivo]' : $v, app($class)->validated())
            ));
        }
    }


    public function test_categoria_slug_unico(): void
    {
        $this->postJson('/_test/category', ['name' => 'Nova', 'icon' => 'car'])->assertOk()->assertJsonMissingPath('discord_webhook_url');

        $existing = Category::first();
        $this->postJson('/_test/category', ['name' => 'Outra', 'slug' => $existing->slug, 'icon' => 'car'])
            ->assertStatus(422)->assertJsonValidationErrors('slug');
    }

    public function test_categoria_rejeita_icone_inexistente(): void
    {
        $this->postJson('/_test/category', ['name' => 'X', 'icon' => '../../.env'])->assertStatus(422)->assertJsonValidationErrors('icon');
    }

    public function test_produto_converte_preco_beneficios_e_detalhes(): void
    {
        $this->postJson('/_test/product', [
            'category_id' => Category::first()->id,
            'name' => 'Carro Teste',
            'summary' => 'Resumo',
            'description' => 'Descrição completa',
            'price' => 'R$ 1.249,90',
            'benefits' => "Benefício 1\n\n  Benefício   2  \n",
            'details' => "Tipo: Sedã\nLugares: 4\nlinha inválida",
            'is_featured' => 'on',
        ])->assertOk()
            ->assertJsonPath('price_cents', 124990)
            ->assertJsonPath('benefits', ['Benefício 1', 'Benefício 2'])
            ->assertJsonPath('details', ['Tipo' => 'Sedã', 'Lugares' => '4'])
            ->assertJsonPath('is_featured', true)
            ->assertJsonPath('slug', 'carro-teste');
    }

    public function test_produto_rejeita_preco_invalido_e_categoria_inexistente(): void
    {
        $this->postJson('/_test/product', [
            'category_id' => 9999, 'name' => 'X', 'summary' => 'x', 'description' => 'x', 'price' => 'abc',
        ])->assertStatus(422)->assertJsonValidationErrors(['price_cents', 'category_id']);

        $this->postJson('/_test/product', [
            'category_id' => Category::first()->id, 'name' => 'X', 'summary' => 'x', 'description' => 'x', 'price' => '999999,00',
        ])->assertStatus(422)->assertJsonValidationErrors('price_cents');
    }

    public function test_produto_rejeita_arquivo_que_nao_e_imagem(): void
    {
        $this->post('/_test/product', [
            'category_id' => Category::first()->id, 'name' => 'X', 'summary' => 'x', 'description' => 'x', 'price' => '10',
            'image' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('image');
    }

    public function test_mensagens_de_validacao_em_portugues(): void
    {
        $this->postJson('/_test/product', [])
            ->assertStatus(422)
            ->assertJsonPath('errors.name.0', 'O campo nome é obrigatório.');
    }

    public function test_plano_vip_valida_nivel_e_duracao(): void
    {
        $this->postJson('/_test/plan', [
            'name' => 'VIP Platina', 'tier' => 'platinum', 'icon' => 'gem', 'price' => '99,90', 'duration_days' => 0, 'benefits' => '',
        ])->assertStatus(422)->assertJsonValidationErrors(['tier', 'duration_days', 'benefits']);

        $this->postJson('/_test/plan', [
            'name' => 'VIP Bronze', 'tier' => 'silver', 'icon' => 'medal', 'price' => '9,90', 'duration_days' => 30, 'benefits' => "A\nB",
        ])->assertOk()->assertJsonPath('price_cents', 990)->assertJsonPath('slug', 'vip-bronze');
    }

    public function test_banner_exige_imagem_larga_ao_criar(): void
    {
        $this->post('/_test/banner', ['title' => 'Frase'], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('image');

        $this->post('/_test/banner', ['title' => 'Frase', 'image' => UploadedFile::fake()->image('pequena.jpg', 800, 400)], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('image');

        $this->post('/_test/banner', ['title' => 'Frase', 'image' => UploadedFile::fake()->image('banner.jpg', 2560, 1280)], ['Accept' => 'application/json'])
            ->assertOk();
    }

    public function test_configuracoes_exigem_discord_https_e_email_valido(): void
    {
        // Somente o Dono pode enviar o formulário de configurações (antes mesmo da validação).
        $this->postJson('/_test/settings', ['name' => 'Loja'])->assertForbidden();

        $owner = \App\Models\Admin::create(['name' => 'Dono', 'email' => 'dono@teste.com', 'password' => 'SenhaForte123', 'role' => 'owner', 'is_active' => true]);
        $this->actingAs($owner, 'admin');

        $this->postJson('/_test/settings', [
            'name' => 'Loja', 'discord_url' => 'http://discord.gg/abc', 'contact_email' => 'nao-e-email',
        ])->assertStatus(422)->assertJsonValidationErrors(['discord_url', 'contact_email']);

        $this->postJson('/_test/settings', [
            'name' => 'Loja', 'discord_url' => 'https://discord.gg/abc', 'contact_email' => 'contato@detroit.com',
        ])->assertOk();
    }
}
