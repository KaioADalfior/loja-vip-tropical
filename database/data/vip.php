<?php

/*
|--------------------------------------------------------------------------
| Conteúdo VIP DEMONSTRATIVO — TROPICAL ROLEPLAY
|--------------------------------------------------------------------------
| Planos, preços e benefícios abaixo são EXEMPLOS para a versão
| demonstrativa. Serão gerenciados pelo Painel Administrativo (Etapa 7).
|
| - Preços em centavos (inteiros), por período de 30 dias.
| - "quarterly_discount": desconto (%) exibido no período trimestral.
| - Não incluir venda de moeda do jogo (regra 3.1(3) da Cfx.re).
*/

return [

    // Vantagens exibidas na página inicial
    'highlights' => [
        ['icon' => 'timer', 'title' => 'Fila prioritária', 'text' => 'Entre na cidade mais rápido nos horários de pico.'],
        ['icon' => 'warehouse', 'title' => 'Garagem ampliada', 'text' => 'Mais vagas para a sua coleção de veículos.'],
        ['icon' => 'spray-can', 'title' => 'Customização exclusiva', 'text' => 'Pinturas, placas e acessórios reservados para VIPs.'],
        ['icon' => 'headset', 'title' => 'Suporte prioritário', 'text' => 'Atendimento preferencial da equipe no Discord.'],
        ['icon' => 'tag', 'title' => 'Tag no Discord', 'text' => 'Cargo e cor exclusivos na comunidade.'],
        ['icon' => 'key-round', 'title' => 'Acesso antecipado', 'text' => 'Experimente novidades antes de todo mundo.'],
    ],

    'quarterly_discount' => 10,

    'plans' => [
        [
            'slug' => 'prata',
            'name' => 'VIP Prata',
            'tier' => 'silver',
            'icon' => 'medal',
            'tagline' => 'O primeiro passo para se destacar na cidade.',
            'price_cents' => 2000,
            'duration_days' => 30,
            'recommended' => false,
            'benefits' => [
                'Prioridade na fila — nível 1',
                '+2 vagas na garagem',
                'Tag Prata no Discord',
                'Pinturas exclusivas para veículos',
            ],
        ],
        [
            'slug' => 'ouro',
            'name' => 'VIP Ouro',
            'tier' => 'gold',
            'icon' => 'crown',
            'tagline' => 'O equilíbrio ideal entre status e vantagens.',
            'price_cents' => 4000,
            'duration_days' => 30,
            'recommended' => true,
            'benefits' => [
                'Prioridade na fila — nível 2',
                '+4 vagas na garagem',
                'Tag Ouro no Discord',
                'Placa personalizada',
                'Kit de roupas exclusivo',
                'Suporte prioritário',
            ],
        ],
        [
            'slug' => 'diamante',
            'name' => 'VIP Diamante',
            'tier' => 'diamond',
            'icon' => 'gem',
            'tagline' => 'O topo da cidade. Para quem não aceita menos.',
            'price_cents' => 7000,
            'duration_days' => 30,
            'recommended' => false,
            'benefits' => [
                'Prioridade máxima na fila',
                '+8 vagas na garagem',
                'Tag Diamante no Discord',
                'Veículo exclusivo do plano',
                'Acesso antecipado a novidades',
                'Todos os benefícios do Ouro',
            ],
        ],
    ],

    /*
    | Tabela comparativa: cada valor é true (incluso), false (não incluso)
    | ou um texto curto. A ordem dos valores segue a ordem dos planos.
    */
    'comparison' => [
        ['label' => 'Duração', 'values' => ['30 dias', '30 dias', '30 dias']],
        ['label' => 'Prioridade na fila', 'values' => ['Nível 1', 'Nível 2', 'Máxima']],
        ['label' => 'Vagas extras na garagem', 'values' => ['+2', '+4', '+8']],
        ['label' => 'Tag e cor no Discord', 'values' => ['Prata', 'Ouro', 'Diamante']],
        ['label' => 'Pinturas exclusivas', 'values' => [true, true, true]],
        ['label' => 'Placa personalizada', 'values' => [false, true, true]],
        ['label' => 'Kit de roupas exclusivo', 'values' => [false, true, true]],
        ['label' => 'Suporte prioritário', 'values' => [false, true, true]],
        ['label' => 'Veículo exclusivo do plano', 'values' => [false, false, true]],
        ['label' => 'Acesso antecipado a novidades', 'values' => [false, false, true]],
    ],

    'faq' => [
        [
            'q' => 'Posso adquirir um plano VIP agora?',
            'a' => 'Ainda não. Esta é uma versão demonstrativa da loja: nenhum pagamento é processado e nenhum benefício é entregue por esta página.',
        ],
        [
            'q' => 'O que acontece quando o período do plano termina?',
            'a' => 'Os benefícios ficam ativos durante todo o período contratado. Ao final, eles são desativados até uma nova ativação. Veículos e itens comprados separadamente continuam com você.',
        ],
        [
            'q' => 'Posso trocar de plano depois?',
            'a' => 'Sim. A ideia é que seja possível migrar para um plano superior a qualquer momento; as regras de troca serão publicadas junto com a abertura das vendas.',
        ],
        [
            'q' => 'Os benefícios VIP valem fora do servidor?',
            'a' => 'Não. Todos os benefícios são exclusivamente virtuais, válidos apenas dentro do servidor TROPICAL ROLEPLAY e sem valor monetário fora dele.',
        ],
        [
            'q' => 'Ter VIP me livra das regras do servidor?',
            'a' => 'Não. Planos VIP não concedem imunidade a punições. Todos os jogadores seguem as mesmas regras da cidade.',
        ],
    ],

];
