<?php

namespace App\Contracts;

use App\Data\BannerData;

interface BannerRepository
{
    /** Banner principal ativo da página inicial (ou o padrão da configuração). */
    public function hero(): BannerData;
}
