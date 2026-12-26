<?php

namespace Tests\Feature;

use App\Support\ViteHotFile;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

/** public/hot esquecido pelo "composer dev" não pode deixar a loja sem estilo. */
class ViteHotFileTest extends TestCase
{
    private string $hot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hot = storage_path('framework/testing-hot');
        @unlink(storage_path('framework/cache/vite-hot-parado'));
    }

    protected function tearDown(): void
    {
        @unlink($this->hot);
        @unlink(storage_path('framework/cache/vite-hot-parado'));
        parent::tearDown();
    }

    private function freePort(): int
    {
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($server, false), ':'), 1);
        fclose($server);

        return $port;
    }

    public function test_servidor_do_vite_parado_usa_o_build(): void
    {
        file_put_contents($this->hot, 'http://127.0.0.1:'.$this->freePort());
        Vite::useHotFile($this->hot);
        $this->assertTrue(Vite::isRunningHot());

        $this->assertTrue(ViteHotFile::ignoreIfServerIsDown());
        $this->assertFalse(Vite::isRunningHot());

        // Na próxima página não testa de novo: já sabe que este arquivo está parado.
        Vite::useHotFile($this->hot);
        $this->assertTrue(ViteHotFile::ignoreIfServerIsDown());
    }

    public function test_servidor_do_vite_rodando_continua_valendo(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0');
        file_put_contents($this->hot, 'http://'.stream_socket_get_name($server, false));
        Vite::useHotFile($this->hot);

        $this->assertFalse(ViteHotFile::ignoreIfServerIsDown());
        $this->assertTrue(Vite::isRunningHot());
        fclose($server);
    }

    public function test_sem_arquivo_hot_nada_muda(): void
    {
        Vite::useHotFile($this->hot);

        $this->assertFalse(ViteHotFile::ignoreIfServerIsDown());
    }

    public function test_pagina_abre_com_o_css_do_build_mesmo_com_hot_esquecido(): void
    {
        file_put_contents($this->hot, 'http://127.0.0.1:'.$this->freePort());
        Vite::useHotFile($this->hot);
        ViteHotFile::ignoreIfServerIsDown();

        $this->get('/')->assertOk()
            ->assertSee('/build/assets/app-', false)
            ->assertDontSee('5173', false);
    }
}
