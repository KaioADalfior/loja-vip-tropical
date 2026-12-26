<?php

namespace App\Http\Requests\Store;

/** Finalização da compra com créditos: dados do jogador + consentimento (o Discord vem do login). */
class CheckoutRequest extends ProfileRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'consent' => ['accepted'],
            // Campo invisível para pessoas: robôs que preenchem tudo são barrados.
            'website' => ['prohibited'],
        ];
    }
}
