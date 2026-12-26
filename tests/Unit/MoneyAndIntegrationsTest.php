<?php

namespace Tests\Unit;

use App\Services\Integrations\DisabledPaymentGateway;
use App\Services\Integrations\DisabledProductDelivery;
use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyAndIntegrationsTest extends TestCase
{
    public static function prices(): array
    {
        return [
            ['89,90', 8990], ['1.249,90', 124990], ['1249.90', 124990], ['R$ 89', 8900],
            ['89', 8900], ['0,5', 50], ['abc', null], ['-5', null], ['12,345', null], ['', null], [null, null],
        ];
    }

    #[DataProvider('prices')]
    public function test_converte_preco_digitado(mixed $input, ?int $expected): void
    {
        $this->assertSame($expected, Money::parseBrl($input));
    }

    public function test_preco_para_campo_de_formulario(): void
    {
        $this->assertSame('89,90', Money::toInput(8990));
        $this->assertSame('1249,00', Money::toInput(124900));
    }

    public function test_integracoes_futuras_estao_desativadas(): void
    {
        $this->assertFalse((new DisabledPaymentGateway)->isEnabled());
        $this->assertFalse((new DisabledPaymentGateway)->cancel('qualquer'));
        $this->assertFalse((new DisabledProductDelivery)->isEnabled());

        $this->expectException(\App\Services\Payments\PaymentException::class);
        (new DisabledPaymentGateway)->createPix(new \App\Models\Order);
    }
}
