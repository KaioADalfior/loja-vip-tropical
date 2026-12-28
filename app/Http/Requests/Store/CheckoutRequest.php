<?php

namespace App\Http\Requests\Store;

/** Finalização da compra com créditos: dados do jogador + consentimento (o Discord vem do login). */
class CheckoutRequest extends ProfileRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        // Produto entregue na cidade: o passaporte é obrigatório e só tem números (vRP).
        if (app(\App\Services\Cart\Cart::class)->needsCharacter()) {
            $rules['character_id'] = ['required', 'string', 'max:10', 'regex:/^[1-9]\d{0,9}$/'];
        }

        return $rules + [
            'consent' => ['accepted'],
            // Campo invisível para pessoas: robôs que preenchem tudo são barrados.
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'character_id.required' => 'Informe o seu passaporte (ID do personagem): os itens deste pedido são entregues direto na cidade.',
            'character_id.regex' => 'O passaporte tem apenas números, como aparece na cidade.',
        ];
    }
}
