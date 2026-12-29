<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Etapa 9 — testes de ataque e de exposição de dados. */
class SecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        RateLimiter::clear('admin-login-ip:127.0.0.1');
    }

    private function owner(): Admin
    {
        return Admin::firstOrCreate(['email' => 'dono@teste.com'], ['name' => 'Dono', 'password' => 'SenhaForte123', 'role' => 'owner', 'is_active' => true]);
    }

    private function admin(): Admin
    {
        return Admin::firstOrCreate(['email' => 'admin@teste.com'], ['name' => 'Admin', 'password' => 'SenhaForte123', 'role' => 'admin', 'is_active' => true]);
    }

    // ------------------------------------------------------------- Cabeçalhos

    public function test_cabecalhos_de_seguranca_na_loja_painel_e_api(): void
    {
        foreach (['/', '/produtos/vortex-gt-r', '/carrinho', '/painel/login', '/api/v1/products'] as $uri) {
            $response = $this->get($uri);
            $csp = (string) $response->headers->get('Content-Security-Policy');

            $this->assertStringContainsString("default-src 'self'", $csp, $uri);
            $this->assertStringContainsString("frame-ancestors 'self'", $csp, $uri);
            $this->assertStringContainsString("object-src 'none'", $csp, $uri);
            $this->assertStringNotContainsString("'unsafe-eval'", $csp, $uri);
            $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9]+'/", $csp, $uri);
            $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'), $uri);
            $this->assertNotNull($response->headers->get('X-Frame-Options'), $uri);
            $this->assertNotNull($response->headers->get('Referrer-Policy'), $uri);
        }

        $this->assertSame('DENY', $this->get('/painel/login')->headers->get('X-Frame-Options'));
    }

    public function test_script_inline_usa_o_nonce_da_requisicao(): void
    {
        $a = $this->get('/');
        preg_match("/'nonce-([A-Za-z0-9]+)'/", $a->headers->get('Content-Security-Policy'), $m);

        $a->assertSee('<script nonce="'.$m[1].'">', false);
        $this->assertStringNotContainsString($m[1], $this->get('/')->getContent()); // muda a cada requisição

        // Nenhum outro <script> inline sem nonce.
        preg_match_all('/<script(?![^>]*\bsrc=)(?![^>]*\bnonce=)[^>]*>/', $a->getContent(), $inline);
        $this->assertSame([], $inline[0]);
    }

    public function test_csp_libera_o_servidor_do_vite_no_desenvolvimento(): void
    {
        $hot = public_path('hot');

        try {
            // IPv4: a política inclui o servidor do Vite para scripts, estilos, fontes, imagens e websocket.
            file_put_contents($hot, 'http://127.0.0.1:5173');
            $csp = (string) $this->get('/')->headers->get('Content-Security-Policy');
            foreach (['script-src', 'style-src', 'font-src', 'img-src'] as $directive) {
                $this->assertMatchesRegularExpression('#'.$directive.' [^;]*http://127\.0\.0\.1:5173#', $csp, $directive);
            }
            $this->assertStringContainsString('ws://127.0.0.1:5173', $csp);

            // IPv6 (padrão do Windows) não pode ir na CSP: sem política em vez de página sem estilo.
            file_put_contents($hot, 'http://[::1]:5173');
            $this->assertNull($this->get('/')->headers->get('Content-Security-Policy'));
        } finally {
            @unlink($hot);
        }

        $this->assertNotNull($this->get('/')->headers->get('Content-Security-Policy'));
    }

    public function test_hsts_somente_em_https(): void
    {
        $this->assertNull($this->get('/')->headers->get('Strict-Transport-Security'));
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    // ------------------------------------------------------------- Autenticação e permissões

    public function test_toda_rota_do_painel_exige_login(): void
    {
        $order = Order::create([
            'code' => 'DTR-TESTE1', 'status' => 'pending_payment', 'customer_name' => 'Fulano de Tal', 'customer_cpf' => '52998224725',
            'cpf_last_digits' => '25', 'discord_id' => '123456789012345678', 'total_cents' => 100, 'consented_at' => now(),
        ]);
        $customer = $this->makeCustomer(balance: 5000);
        $topup = \App\Models\Topup::create(['code' => 'REC-TESTE1', 'customer_id' => $customer->id, 'amount_cents' => 1000, 'status' => 'pending']);
        $coupon = \App\Models\Coupon::create(['code' => 'TESTE10', 'percent' => 10]);
        $params = ['product' => Product::first()->id, 'category' => 1, 'plan' => 1, 'banner' => 1, 'order' => $order->id, 'event' => 'paid',
<<<<<<< HEAD
            'customer' => $customer->id, 'topup' => $topup->id, 'coupon' => $coupon->id, 'member' => 1];
=======
            'customer' => $customer->id, 'topup' => $topup->id, 'coupon' => $coupon->id, 'delivery' => 1];
>>>>>>> 28f90b47d43baf4ec2eaed9d3e99c87abd3efa9c

        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'painel') || in_array($route->getName(), ['admin.login', 'admin.login.attempt'], true)) {
                continue;
            }

            $uri = preg_replace_callback('/\{(\w+)\}/', fn ($m) => $params[$m[1]], $route->uri());
            $method = collect($route->methods())->first(fn ($m) => $m !== 'HEAD');

            $this->call($method, '/'.$uri)->assertRedirect('/painel/login');
            $checked++;
        }

        $this->assertGreaterThanOrEqual(53, $checked); // todas as rotas do painel, exceto o login (inclui Equipe e Minha senha)
        $this->assertTrue($order->fresh()->isPending());
        $this->assertSame(5000, $customer->fresh()->balance_cents);
        $this->assertTrue($topup->fresh()->isPending());
        $this->assertNotNull($coupon->fresh());
    }

    public function test_administrador_comum_nao_acessa_areas_do_dono(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->get('/painel/configuracoes')->assertForbidden();
        $this->put('/painel/configuracoes', ['name' => 'Hack'])->assertForbidden();
        $this->get('/painel/webhooks')->assertForbidden();
        $this->put('/painel/webhooks', ['url_paid' => 'https://discord.com/api/webhooks/123456/abcdefghijklmnopqrstuvwxyz'])->assertForbidden();
        $this->post('/painel/webhooks/testar/paid')->assertForbidden();

        $this->get('/painel')->assertOk()->assertDontSee('/painel/webhooks')->assertDontSee('/painel/configuracoes');
        $this->assertSame('TROPICAL ROLEPLAY', app(\App\Services\Settings\StoreSettings::class)->name());
    }

    public function test_varios_emails_do_mesmo_ip_sao_bloqueados(): void
    {
        $this->owner();

        for ($i = 0; $i < 20; $i++) {
            $this->post('/painel/login', ['email' => "tentativa{$i}@teste.com", 'password' => 'errada']);
        }

        // Mesmo com a senha certa, o IP fica bloqueado por alguns minutos.
        $this->post('/painel/login', ['email' => 'dono@teste.com', 'password' => 'SenhaForte123'])
            ->assertSessionHasErrors(['email' => 'Muitas tentativas. Tente novamente em 5 minuto(s).']);
        $this->assertGuest('admin');
    }

    public function test_admin_desativado_perde_o_acesso_na_hora(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->get('/painel')->assertOk();

        $admin->update(['is_active' => false]);

        $this->get('/painel')->assertRedirect('/painel/login');
        $this->assertGuest('admin');
    }

    // ------------------------------------------------------------- Exposição de dados

    public function test_api_nao_expoe_dados_internos_nem_produtos_inativos(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['is_active' => false]);

        $body = $this->getJson('/api/v1/products?pagina=1')->assertOk()->getContent()
            .$this->getJson('/api/v1/categories')->getContent()
            .$this->getJson('/api/v1/vip/plans')->getContent();

        foreach (['vortex-gt-r', 'password', 'search_index', 'external_ref', '"id":', 'created_at', 'webhook', 'cpf'] as $secret) {
            $this->assertStringNotContainsString($secret, $body);
        }

        $this->getJson('/api/v1/products/vortex-gt-r')->assertNotFound();
    }

    public function test_api_tem_limite_de_requisicoes(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/categories');
        }

        $this->getJson('/api/v1/categories')->assertStatus(429);
    }

    public function test_sessao_criptografada_nao_guarda_cpf_em_texto(): void
    {
        config(['session.driver' => 'database']);

        $this->loginCustomer();
        $this->post('/carrinho', ['produto' => 'vortex-gt-r']);
        $this->withCookie(config('session.cookie'), DB::table('sessions')->value('id')); // mesmo visitante

        // CPF válido + nome inválido: o formulário volta com os dados digitados guardados na sessão.
        $this->from('/finalizar')->post('/finalizar', CartAndCheckoutTest::customer(['customer_name' => 'X']))
            ->assertSessionHasErrors('customer_name');

        $payloads = DB::table('sessions')->pluck('payload')->implode(' ');
        $this->assertNotEmpty($payloads);
        $decoded = mb_strtolower(base64_decode($payloads));
        foreach (['529.982.247-25', '52998224725', 'gustavo@exemplo.com', '98765-4321'] as $personal) {
            $this->assertStringNotContainsString($personal, $decoded);
        }
    }

    public function test_robo_que_preenche_campo_escondido_nao_cria_pedido(): void
    {
        $customer = $this->loginCustomer();
        $this->post('/carrinho', ['produto' => 'vortex-gt-r']);
        $this->post('/finalizar', CartAndCheckoutTest::customer(['website' => 'http://spam.example']))->assertSessionHasErrors('website');

        $this->assertSame(0, Order::count());
        $this->assertSame(100000, $customer->fresh()->balance_cents);
        Http::assertNothingSent();
    }

    // ------------------------------------------------------------- XSS e injeção

    public function test_textos_cadastrados_sao_escapados_em_todas_as_telas(): void
    {
        $xss = '<script>alert("x")</script><img src=x onerror=alert(1)>';
        Product::where('slug', 'vortex-gt-r')->update(['name' => 'Vortex '.$xss, 'summary' => $xss, 'badge' => 'Novo']);

        $this->loginCustomer();
        $this->post('/carrinho', ['produto' => 'vortex-gt-r']);
        $this->post('/finalizar', CartAndCheckoutTest::customer(['character_id' => 'A1']));
        $order = Order::firstOrFail();

        $pages = [
            $this->get('/produtos/vortex-gt-r'),
            $this->get('/produtos?busca=vortex'),
            $this->get("/pedido/{$order->code}"),
        ];
        $this->actingAs($this->owner(), 'admin');
        $pages[] = $this->get('/painel/produtos');
        $pages[] = $this->get("/painel/pedidos/{$order->id}");

        foreach ($pages as $page) {
            $page->assertOk();
            $this->assertStringNotContainsString('<script>alert("x")', $page->getContent());
            $this->assertStringNotContainsString('<img src=x onerror', $page->getContent());
        }
    }

    public function test_descricao_nao_aceita_html_links_perigosos_nem_imagens_externas(): void
    {
        Product::where('slug', 'vortex-gt-r')->update(['description' => "**Ok**\n\n<script>alert(1)</script>\n\n[clique](javascript:alert(1))\n\n![rastreio](https://tracker.example/p.gif)\n\n<iframe src=\"https://x\"></iframe>"]);

        $html = $this->get('/produtos/vortex-gt-r')->assertOk()->getContent();

        $this->assertStringContainsString('<strong>Ok</strong>', $html);
        foreach (['<script>alert(1)', 'javascript:', 'tracker.example', '<iframe'] as $bad) {
            $this->assertStringNotContainsString($bad, $html);
        }
    }

    public function test_busca_com_sql_e_curingas_nao_quebra(): void
    {
        foreach (["' OR 1=1 --", '%', '_', '"; DROP TABLE products; --', str_repeat('a', 5000)] as $term) {
            $this->get('/produtos?busca='.urlencode($term))->assertOk();
            $this->getJson('/api/v1/products?busca='.urlencode($term))->assertOk()->assertJsonPath('meta.total', 0);
        }

        $this->assertGreaterThan(0, Product::count());
    }

    // ------------------------------------------------------------- Uploads

    public function test_upload_recusa_php_disfarcado_svg_e_arquivo_gigante(): void
    {
        Storage::fake('public');
        $this->actingAs($this->owner(), 'admin');
        $product = Product::where('slug', 'vortex-gt-r')->first();
        $base = [
            'category_id' => $product->category_id, 'name' => $product->name, 'slug' => $product->slug,
            'summary' => 'Resumo', 'description' => 'Descrição', 'price' => '90', 'is_active' => '1',
        ];

        $attacks = [
            UploadedFile::fake()->createWithContent('foto.png', '<?php system($_GET["c"]); ?>'),
            UploadedFile::fake()->createWithContent('foto.php.png', '<?php echo 1; ?>'),
            UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'),
            UploadedFile::fake()->image('gigante.png', 100, 100)->size(9000),
        ];

        foreach ($attacks as $file) {
            $this->from("/painel/produtos/{$product->id}/edit")
                ->put("/painel/produtos/{$product->id}", $base + ['image' => $file])
                ->assertSessionHasErrors('image');
        }

        $this->assertSame([], Storage::disk('public')->allFiles());

        // Imagem verdadeira é aceita e recebe nome aleatório com a extensão do tipo real.
        $this->put("/painel/produtos/{$product->id}", $base + ['image' => UploadedFile::fake()->image('../../evil.png', 600, 800)])->assertSessionHasNoErrors();
        $saved = Storage::disk('public')->allFiles();
        $this->assertCount(1, $saved);
        $this->assertMatchesRegularExpression('#^products/[A-Za-z0-9]{40}\.png$#', $saved[0]);
    }

    public function test_pasta_de_uploads_bloqueia_execucao_de_php(): void
    {
        $htaccess = (string) file_get_contents(storage_path('app/public/.htaccess'));

        $this->assertStringContainsString('php_flag engine off', $htaccess);
        $this->assertStringContainsString('Require all denied', $htaccess);
    }

    // ------------------------------------------------------------- Páginas de erro

    public function test_paginas_de_erro_em_portugues_sem_detalhes_internos(): void
    {
        $this->get('/pagina-que-nao-existe')->assertNotFound()->assertSee('Página não encontrada')->assertDontSee('Symfony');

        config(['app.debug' => false]);
        Route::get('/_test/erro', fn () => throw new \RuntimeException('segredo interno: senha=123'));

        $this->get('/_test/erro')->assertStatus(500)->assertSee('Algo deu errado')->assertDontSee('segredo interno')->assertDontSee('RuntimeException');
    }

    public function test_dashboard_avisa_configuracao_perigosa_em_producao(): void
    {
        $this->actingAs($this->owner(), 'admin');
        $this->get('/painel')->assertSee('Defina DISCORD_CLIENT_ID e DISCORD_CLIENT_SECRET'); // sem login com Discord, ninguém compra

        config(['services.discord_oauth.client_id' => '111222333444555666', 'services.discord_oauth.client_secret' => 'segredo']);
        $this->get('/painel')->assertDontSee('Configuração do servidor a revisar');

        $this->app->detectEnvironment(fn () => 'production');
        config(['app.debug' => true]);

        $this->get('/painel')
            ->assertSee('Configuração do servidor a revisar')
            ->assertSee('APP_DEBUG está ligado')
            ->assertSee('não está em HTTPS');

        // Administrador comum não vê detalhes do servidor.
        $this->actingAs($this->admin(), 'admin')->get('/painel')->assertDontSee('Configuração do servidor a revisar');
    }
}
