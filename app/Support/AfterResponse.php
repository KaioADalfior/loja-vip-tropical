<?php

namespace App\Support;

/**
 * Executa uma tarefa depois que a resposta foi enviada ao navegador, UMA única vez.
 *
 * Os callbacks de "terminate" do Laravel não são limpos entre requisições em processos
 * que atendem várias requisições (testes, Octane). A trava evita execuções repetidas.
 */
final class AfterResponse
{
    public static function run(callable $task): void
    {
        $done = false;

        app()->terminating(function () use (&$done, $task) {
            if ($done) {
                return;
            }
            $done = true;
            $task();
        });
    }
}
