<?php

namespace Tests\Feature;

use App\Contracts\VipRepository;
use Tests\TestCase;

class VipPageTest extends TestCase
{
    public function test_exibe_os_tres_planos_com_precos_e_duracao(): void
    {
        $response = $this->get('/vip')->assertOk();

        foreach (['VIP Prata' => '20 TPP', 'VIP Ouro' => '40 TPP', 'VIP Diamante' => '70 TPP'] as $name => $price) {
            $response->assertSee($name)->assertSee($price);
        }

        $response->assertSee('/ 30 dias')->assertSee('Valor em Tropical Points');
    }

    public function test_plano_ouro_e_o_recomendado(): void
    {
        $recommended = array_values(array_filter(app(VipRepository::class)->plans(), fn ($p) => $p->recommended));

        $this->assertCount(1, $recommended);
        $this->assertSame('ouro', $recommended[0]->slug);
        $this->get('/vip')->assertSee('plan--featured', false)->assertSee('Recomendado');
    }

    public function test_beneficios_de_cada_plano_aparecem(): void
    {
        $response = $this->get('/vip');

        foreach (app(VipRepository::class)->plans() as $plan) {
            foreach ($plan->benefits as $benefit) {
                $response->assertSee($benefit);
            }
        }
    }

    public function test_tabela_comparativa_completa(): void
    {
        $response = $this->get('/vip')->assertSee('id="comparativo"', false);

        foreach (app(VipRepository::class)->comparison() as $row) {
            $response->assertSee($row['label']);
        }

        $response->assertSee('Incluso')->assertSee('Não incluso');
    }

    public function test_alternancia_trimestral_tem_precos_com_desconto(): void
    {
        $this->get('/vip')
            ->assertSee('data-quarterly="54 TPP"', false)
            ->assertSee('data-quarterly="108 TPP"', false)
            ->assertSee('data-quarterly="189 TPP"', false)
            ->assertSee('Equivale a 36 TPP por mês')
            ->assertSee('-10%');
    }

    public function test_perguntas_frequentes(): void
    {
        $response = $this->get('/vip');

        foreach (app(VipRepository::class)->faq() as $item) {
            $response->assertSee($item['q']);
        }
    }

    public function test_sem_botao_de_compra(): void
    {
        $this->get('/vip')
            ->assertDontSee('Assinar')
            ->assertDontSee('Comprar')
            ->assertSee('Fale com a equipe no Discord para ativar');
    }
}
