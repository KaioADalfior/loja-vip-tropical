<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Todos os testes começam com o banco migrado e com o conteúdo demonstrativo. */
    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        // Nenhum teste fala com a internet de verdade (Discord, Mercado Pago): tudo é simulado.
        Http::preventStrayRequests();
    }
}
