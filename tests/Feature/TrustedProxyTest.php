<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Atrás do proxy do Easypanel (Traefik), a loja só sabe que o acesso é HTTPS e qual é o IP real
 * do jogador se TRUSTED_PROXIES estiver definido. Sem ele, os cabeçalhos X-Forwarded-* são ignorados.
 */
class TrustedProxyTest extends TestCase
{
    private const PROXY_HEADERS = [
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'tropicalrp.daksolucoes.com.br',
        'X-Forwarded-Port' => '443',
        'X-Forwarded-For' => '203.0.113.9',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // Outros testes ligam a regra de domínio (TrustHosts), que fica guardada entre requisições.
        Request::setTrustedHosts([]);
    }

    public function test_sem_proxy_confiavel_os_cabecalhos_sao_ignorados(): void
    {
        config(['trustedproxy.proxies' => null]);

        $this->get('/', self::PROXY_HEADERS)
            ->assertOk()
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_com_proxy_confiavel_a_loja_entende_https_e_o_ip_real(): void
    {
        config(['trustedproxy.proxies' => '*']);

        $response = $this->get('/', self::PROXY_HEADERS)->assertOk();

        $response->assertHeader('Strict-Transport-Security'); // só é enviado em HTTPS
        $this->assertSame('203.0.113.9', request()->ip());
        $this->assertTrue(request()->isSecure());
        $this->assertStringStartsWith('https://tropicalrp.daksolucoes.com.br', url('/'));
    }
}
