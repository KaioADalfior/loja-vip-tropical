<?php

namespace App\Contracts\Integrations;

/**
 * Contrato para a futura entrega automática de itens no servidor FiveM.
 * NÃO IMPLEMENTADO nesta versão (loja demonstrativa).
 */
interface ProductDelivery
{
    public function isEnabled(): bool;

    /**
     * Entrega um item a um jogador.
     *
     * @param  string  $playerIdentifier  identificador do jogador no FiveM (ex.: license:...)
     * @param  string  $externalRef  referência do produto/plano
     */
    public function deliver(string $playerIdentifier, string $externalRef): void;
}
