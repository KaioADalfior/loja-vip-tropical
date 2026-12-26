<?php

/*
| Proxies confiáveis (ex.: Cloudflare, balanceador da hospedagem).
|
| Só preencha se o site estiver ATRÁS de um proxy. Sem isso, todos os visitantes aparecem com o
| IP do proxy (e o limite de tentativas de login/pedidos passaria a valer para todos juntos).
| Preencher sem precisar é perigoso: qualquer visitante poderia falsificar o próprio IP.
|
| TRUSTED_PROXIES=*                     confia no proxy que chamou (hospedagens com proxy próprio)
| TRUSTED_PROXIES=173.245.48.0/20,...   lista de IPs/faixas (ex.: faixas oficiais da Cloudflare)
*/

$proxies = env('TRUSTED_PROXIES');

return [
    'proxies' => match (true) {
        ! filled($proxies) => null,
        $proxies === '*' => '*',
        default => array_values(array_filter(array_map('trim', explode(',', (string) $proxies)))),
    },
];
