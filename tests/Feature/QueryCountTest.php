<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Garante que as páginas não fazem consultas repetidas por item (problema N+1). */
class QueryCountTest extends TestCase
{
    public static function pages(): array
    {
        return [['/'], ['/produtos'], ['/produtos/vortex-gt-r'], ['/vip'], ['/api/v1/products']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('pages')]
    public function test_numero_de_consultas_e_baixo(string $uri): void
    {
        $this->get($uri); // aquece o cache de configurações

        $count = 0;
        DB::listen(function () use (&$count) {
            $count++;
        });

        $this->get($uri)->assertOk();

        // A página de produto faz +2 consultas de estatística DEPOIS de enviar a resposta.
        $limit = str_starts_with($uri, '/produtos/') ? 12 : 10;

        $this->assertLessThanOrEqual($limit, $count, "{$uri} executou {$count} consultas");
    }
}
