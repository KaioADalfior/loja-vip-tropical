<?php

namespace Tests\Unit;

use App\Support\Cpf;
use App\Support\Mask;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CpfTest extends TestCase
{
    public static function validos(): array
    {
        return [['529.982.247-25'], ['52998224725'], ['111.444.777-35']];
    }

    public static function invalidos(): array
    {
        return [['529.982.247-24'], ['111.111.111-11'], ['123'], [''], ['abc.def.ghi-jk'], ['5299822472500']];
    }

    #[DataProvider('validos')]
    public function test_cpf_valido(string $cpf): void
    {
        $this->assertTrue(Cpf::isValid($cpf));
    }

    #[DataProvider('invalidos')]
    public function test_cpf_invalido(string $cpf): void
    {
        $this->assertFalse(Cpf::isValid($cpf));
    }

    public function test_formata_e_mascara(): void
    {
        $this->assertSame('529.982.247-25', Cpf::format('52998224725'));
        $this->assertSame('***.982.247-**', Cpf::mask('52998224725'));
        $this->assertSame('***', Cpf::mask('123'));
    }

    public function test_mascaras_de_contato(): void
    {
        $this->assertSame('jo***@gmail.com', Mask::email('jogador@gmail.com'));
        $this->assertSame('(11) *****-4321', Mask::phone('11987654321'));
        $this->assertSame('(11) 98765-4321', Mask::formatPhone('11987654321'));
        $this->assertNull(Mask::email(null));
    }
}
