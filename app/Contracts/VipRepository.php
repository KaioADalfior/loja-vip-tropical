<?php

namespace App\Contracts;

use App\Data\VipPlanData;

/**
 * Fonte de dados dos planos VIP.
 * Etapa 5: ArrayVipRepository. Etapa 6: implementação com banco de dados.
 */
interface VipRepository
{
    /** @return list<VipPlanData> */
    public function plans(): array;

    /** @return list<array{label: string, values: list<bool|string>}> */
    public function comparison(): array;

    /** @return list<array{q: string, a: string}> */
    public function faq(): array;

    /** @return list<array{icon: string, title: string, text: string}> */
    public function highlights(): array;

    public function quarterlyDiscount(): int;
}
