<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\WalletTransaction;
use App\Services\Wallet\CreditSettings;
use Illuminate\Support\Facades\Http;

/** Painel: jogadores, ajuste de saldo (TPP), bloqueio e regras de doação. */
class CustomersAdminTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
    }

    public function test_lista_busca_e_detalhe_do_jogador(): void
    {
        $a = $this->makeCustomer(['name' => 'Gustavo Dias Vieira', 'cpf' => '52998224725', 'email' => 'gustavo@exemplo.com'], 2500);
        $b = $this->makeCustomer(['discord_id' => '876543210987654321', 'discord_username' => 'christopher', 'discord_name' => 'Chris']);

        $this->actingAs($this->admin(), 'admin');
        $this->get('/painel/jogadores')->assertOk()->assertSee('Gustavo')->assertSee('Chris')->assertSee('25 TPP');
        $this->get('/painel/jogadores?busca=christ')->assertSee('Chris')->assertDontSee('gustavo.dias');
        $this->get('/painel/jogadores?busca=8765432')->assertSee('Chris')->assertDontSee('gustavo.dias');
        $this->get('/painel/jogadores?busca=%25')->assertOk()->assertDontSee('gustavo.dias');

        $this->get("/painel/jogadores/{$a->id}")->assertOk()
            ->assertSee('Extrato de Tropical Points')->assertSee('Saldo inicial de teste')
            ->assertSee('***.982.247-**')->assertDontSee('529.982.247-25')->assertDontSee('gustavo@exemplo.com')
            ->assertDontSee('Ajustar saldo'); // administrador comum não ajusta
    }

    public function test_dono_ajusta_saldo_com_motivo_e_fica_no_extrato_e_nos_logs(): void
    {
        $customer = $this->makeCustomer(balance: 1000);
        $this->asOwner();

        $this->post("/painel/jogadores/{$customer->id}/ajustar-saldo", ['direction' => 'credit', 'amount' => '15,50', 'reason' => 'Fração de ponto'])
            ->assertSessionHasErrors(['amount' => 'Informe um valor inteiro entre 1 e 5.000 TPP.']); // TPP inteiros
        $this->post("/painel/jogadores/{$customer->id}/ajustar-saldo", ['direction' => 'credit', 'amount' => '15', 'reason' => 'Prêmio do evento de sábado'])
            ->assertSessionHas('success');
        $this->assertSame(2500, $customer->fresh()->balance_cents); // 10 + 15 TPP

        $entry = WalletTransaction::latest('id')->firstOrFail();
        $this->assertSame(WalletTransaction::ADJUSTMENT, $entry->type);
        $this->assertSame('Ajuste: Prêmio do evento de sábado', $entry->description);
        $this->assertSame($this->owner()->id, $entry->admin_id);
        $this->assertSame(1, AuditLog::where('event', 'customer.balance_adjusted')->count());

        $this->post("/painel/jogadores/{$customer->id}/ajustar-saldo", ['direction' => 'debit', 'amount' => '50,00', 'reason' => 'Correção de teste'])
            ->assertSessionHasErrors('amount');
        $this->post("/painel/jogadores/{$customer->id}/ajustar-saldo", ['direction' => 'credit', 'amount' => '10', 'reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->post("/painel/jogadores/{$customer->id}/ajustar-saldo", ['direction' => 'credit', 'amount' => '-5', 'reason' => 'Valor negativo'])
            ->assertSessionHasErrors('amount');
        $this->assertSame(2500, $customer->fresh()->balance_cents);
    }

    public function test_administrador_comum_nao_ajusta_saldo_nem_bloqueia(): void
    {
        $customer = $this->makeCustomer(balance: 1000);
        $this->actingAs($this->admin(), 'admin');

        $this->post("/painel/jogadores/{$customer->id}/ajustar-saldo", ['direction' => 'credit', 'amount' => '999', 'reason' => 'Tentativa indevida'])->assertForbidden();
        $this->post("/painel/jogadores/{$customer->id}/bloquear", ['block_reason' => 'Tentativa indevida'])->assertForbidden();
        $this->get('/painel/creditos')->assertForbidden();
        $this->assertSame(1000, $customer->fresh()->balance_cents);
        $this->assertFalse($customer->fresh()->is_blocked);
    }

    public function test_bloquear_e_desbloquear_jogador(): void
    {
        $customer = $this->makeCustomer();
        $this->asOwner();

        $this->post("/painel/jogadores/{$customer->id}/bloquear", ['block_reason' => ''])->assertSessionHasErrors('block_reason');
        $this->post("/painel/jogadores/{$customer->id}/bloquear", ['block_reason' => 'Chargeback no cartão'])->assertSessionHas('success');
        $this->assertTrue($customer->fresh()->is_blocked);
        $this->assertSame(1, AuditLog::where('event', 'customer.blocked')->count());

        // Jogador logado perde o acesso na próxima página.
        $this->actingAs($customer->fresh(), 'customer')->get('/minha-conta')->assertRedirect('/');
        $this->assertGuest('customer');

        $this->post("/painel/jogadores/{$customer->id}/desbloquear")->assertSessionHas('success');
        $this->assertFalse($customer->fresh()->is_blocked);
    }

    public function test_regras_de_doacao_e_bonus(): void
    {
        $this->asOwner();
        $this->get('/painel/creditos')->assertOk()->assertSee('Valores de doação')->assertSee('Bônus por faixa')->assertSee('Doações e bônus');

        $this->put('/painel/creditos', [
            'min' => '5,00', 'max' => '300,00',
            'packages' => ['20,00', '10', '', '50,00'],
            'bonus' => [['min' => '50,00', 'percent' => 10], ['min' => '', 'percent' => '']],
        ])->assertRedirect('/painel/creditos')->assertSessionHas('success');

        $credits = app(CreditSettings::class);
        $this->assertSame([1000, 2000, 5000], $credits->packages());
        $this->assertSame(500, $credits->min());
        $this->assertSame(30000, $credits->max());
        $this->assertSame([['min' => 5000, 'percent' => 10]], $credits->bonusTiers());
        $this->assertSame(1, AuditLog::where('event', 'credits.settings_changed')->count());

        // Validação: mínimo da InfinitePay, máximo coerente e pacotes dentro dos limites.
        $this->put('/painel/creditos', ['min' => '0,50', 'max' => '300,00'])->assertSessionHasErrors('min');
        $this->put('/painel/creditos', ['min' => '10,00', 'max' => '5,00'])->assertSessionHasErrors('max');
        $this->put('/painel/creditos', ['min' => '10,00', 'max' => '100,00', 'packages' => ['500,00']])->assertSessionHasErrors('packages.0');
        $this->put('/painel/creditos', ['min' => '10,00', 'max' => '100,00', 'bonus' => [['min' => '50,00', 'percent' => 0]]])->assertSessionHasErrors('bonus.0.percent');
        $this->put('/painel/creditos', ['min' => '10,00', 'max' => '100,00', 'bonus' => [['min' => '50,00', 'percent' => CreditSettings::BONUS_MAX_PERCENT + 1]]])->assertSessionHasErrors('bonus.0.percent');
        // Doações só em reais inteiros.
        $this->put('/painel/creditos', ['min' => '5,50', 'max' => '100'])->assertSessionHasErrors('min');
        $this->put('/painel/creditos', ['min' => '5', 'max' => '100', 'packages' => ['25,50']])->assertSessionHasErrors('packages.0');
        $this->assertSame(500, app(CreditSettings::class)->min());
    }

    public function test_bonus_pode_passar_de_100_por_cento(): void
    {
        $this->asOwner();

        // As faixas do print: 10 → 100%, 50 → 190%, 100 → 250%, 500 → 370%, 1000 → 500%.
        $this->put('/painel/creditos', [
            'min' => '10', 'max' => '5000',
            'bonus' => [
                ['min' => '10', 'percent' => 100], ['min' => '50', 'percent' => 190], ['min' => '100', 'percent' => 250],
                ['min' => '500', 'percent' => 370], ['min' => '1000', 'percent' => 500],
            ],
        ])->assertRedirect('/painel/creditos')->assertSessionHasNoErrors();

        $credits = app(CreditSettings::class);
        $this->assertCount(5, $credits->bonusTiers());
        $this->assertSame(1000, $credits->bonusFor(1000));       // doou R$ 10  → +10 TPP (100%)
        $this->assertSame(9500, $credits->bonusFor(5000));       // doou R$ 50  → +95 TPP (190%)
        $this->assertSame(18800, $credits->bonusFor(9900));      // doou R$ 99  → +188 TPP (190%, arredondado para baixo)
        $this->assertSame(500000, $credits->bonusFor(100000));   // doou R$ 1.000 → +5.000 TPP (500%)

        // O formulário mostra o valor salvo e não limita mais a 100.
        $this->get('/painel/creditos')->assertOk()
            ->assertSee('value="370"', false)
            ->assertSee('max="'.CreditSettings::BONUS_MAX_PERCENT.'"', false)
            ->assertDontSee('max="100"', false);

        // A página de doação mostra a faixa acima de 100%.
        $this->actingAs($this->makeCustomer(), 'customer')->get('/doar')->assertOk()->assertSee('+190%')->assertSee('+500%');
    }

    public function test_menu_do_painel_tem_jogadores_e_doacoes(): void
    {
        $this->asOwner()->get('/painel')->assertSee('Jogadores')->assertSee('Doações')->assertSee('Doações e bônus');
        $this->actingAs($this->admin(), 'admin')->get('/painel')->assertSee('Jogadores')->assertDontSee('Doações e bônus');
    }
}
