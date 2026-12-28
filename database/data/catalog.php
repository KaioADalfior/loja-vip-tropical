<?php

/*
|--------------------------------------------------------------------------
| Catálogo DEMONSTRATIVO — TROPICAL ROLEPLAY
|--------------------------------------------------------------------------
|
| Todos os produtos, nomes e preços abaixo são EXEMPLOS para a versão
| demonstrativa da loja. Não representam itens reais à venda.
| Serão substituídos pelo cadastro no Painel Administrativo (Etapa 7)
| e usados como seed do banco de dados (Etapa 6).
|
| - Preços em centavos de Tropical Points (1 TPP = 100), sempre em pontos inteiros (múltiplos de 100).
|   'compare_price_cents' (opcional) é o preço "De" riscado.
| - Nomes de veículos e locais são fictícios (sem marcas reais ou da Rockstar).
| - Não incluir venda de moeda do jogo (regra 3.1(3) da Cfx.re).
| - Subcategorias: informe 'parent' => slug da categoria principal (um nível).
|   Ex.: Carros → Carros Importados. Categorias principais vêm antes das subcategorias.
|
*/

return [

    'categories' => [
        [
            'slug' => 'vips-e-passes',
            'name' => 'VIPs e Passes',
            'description' => 'Status, prioridade e vantagens exclusivas na cidade.',
            'icon' => 'crown',
        ],
        [
            'slug' => 'carros',
            'name' => 'Carros',
            'description' => 'Esportivos, blindados, importados e nacionais para todas as ruas da cidade.',
            'icon' => 'car',
        ],
        [
            'slug' => 'carros-vip',
            'parent' => 'carros',
            'name' => 'Carros VIP',
            'description' => 'Esportivos e superesportivos para dominar as avenidas.',
            'icon' => 'car-front',
        ],
        [
            'slug' => 'carros-blindados',
            'parent' => 'carros',
            'name' => 'Carros Blindados',
            'description' => 'Proteção reforçada para quem não pode parar.',
            'icon' => 'shield',
        ],
        [
            'slug' => 'carros-importados',
            'parent' => 'carros',
            'name' => 'Carros Importados',
            'description' => 'Modelos estrangeiros de alto desempenho e luxo.',
            'icon' => 'car-front',
        ],
        [
            'slug' => 'carros-brasileiros',
            'parent' => 'carros',
            'name' => 'Carros Brasileiros',
            'description' => 'Clássicos e modernos com o jeito brasileiro de dirigir.',
            'icon' => 'car',
        ],
        [
            'slug' => 'helicopteros',
            'name' => 'Helicópteros',
            'description' => 'Atravesse a Tropical por cima do trânsito.',
            'icon' => 'helicopter',
        ],
        [
            'slug' => 'mansoes-e-propriedades',
            'name' => 'Mansões e Propriedades',
            'description' => 'Casas, coberturas e mansões para chamar de sua.',
            'icon' => 'house',
        ],
        [
            'slug' => 'personalizacao',
            'name' => 'Personalização',
            'description' => 'Roupas, acessórios e estilo para o seu personagem.',
            'icon' => 'palette',
        ],
        [
            'slug' => 'pacotes-de-beneficios',
            'name' => 'Pacotes de Benefícios',
            'description' => 'Combinações de vantagens para acelerar sua história.',
            'icon' => 'gift',
        ],
        [
            'slug' => 'pacotes-especiais',
            'name' => 'Pacotes Especiais',
            'description' => 'Edições limitadas e combos temáticos.',
            'icon' => 'package',
        ],
    ],

    'products' => [
        [
            'slug' => 'vortex-gt-r',
            'name' => 'Vortex GT-R',
            'category' => 'carros-vip',
            'summary' => 'Superesportivo de motor central, feito para as noites da Tropical.',
            'description' => 'O Vortex GT-R combina aceleração brutal com acabamento de luxo. Ideal para quem quer chegar primeiro e ser lembrado. Acompanha placa personalizada e vaga na garagem VIP.',
            'price_cents' => 9000,
            'badge' => 'Mais procurado',
            'featured' => true,
            'benefits' => [
                'Veículo exclusivo na garagem pessoal',
                'Placa personalizada',
                'Pintura e rodas à sua escolha',
                'Seguro contra perda total',
            ],
            'details' => [
                'Tipo' => 'Superesportivo',
                'Lugares' => '2',
                'Garagem' => 'Pessoal',
            ],
        ],
        [
            'slug' => 'sentinel-blindado',
            'name' => 'Sentinel Blindado',
            'category' => 'carros-blindados',
            'summary' => 'SUV executivo com blindagem reforçada e vidros resistentes.',
            'description' => 'Para quem vive perigosamente, o Sentinel Blindado oferece proteção reforçada sem abrir mão do conforto. Espaço para toda a equipe e presença imponente nas ruas.',
            'price_cents' => 13000,
            'badge' => 'Novo',
            'featured' => true,
            'benefits' => [
                'Blindagem reforçada',
                'Vidros resistentes',
                'Capacidade para 4 ocupantes',
                'Vaga na garagem pessoal',
            ],
            'details' => [
                'Tipo' => 'SUV blindado',
                'Lugares' => '4',
                'Garagem' => 'Pessoal',
            ],
        ],
        [
            'slug' => 'falcon-executivo',
            'name' => 'Falcon Executivo',
            'category' => 'helicopteros',
            'summary' => 'Helicóptero executivo para deslocamentos rápidos e discretos.',
            'description' => 'O Falcon Executivo leva você do centro às colinas em minutos. Cabine silenciosa, acabamento premium e acesso ao heliponto privativo.',
            'price_cents' => 20000,
            'compare_price_cents' => 25000,
            'badge' => 'Exclusivo',
            'featured' => true,
            'benefits' => [
                'Acesso ao heliponto privativo',
                'Cabine para 4 passageiros',
                'Pintura personalizada',
            ],
            'details' => [
                'Tipo' => 'Helicóptero',
                'Lugares' => '4',
                'Hangar' => 'Heliponto privativo',
            ],
        ],
        [
            'slug' => 'mansao-grosse-pointe',
            'name' => 'Mansão Vista Mar',
            'category' => 'mansoes-e-propriedades',
            'summary' => 'Mansão à beira-mar, com garagem para 6 veículos.',
            'description' => 'Ampla, reservada e com vista para o mar. A Mansão Vista Mar é o endereço de quem já conquistou a cidade. Inclui garagem para seis veículos e baú de armazenamento ampliado.',
            'price_cents' => 25000,
            'compare_price_cents' => 30000,
            'badge' => 'Destaque',
            'featured' => true,
            'benefits' => [
                'Garagem para 6 veículos',
                'Armazenamento ampliado',
                'Acesso por convite para visitantes',
                'Decoração personalizável',
            ],
            'details' => [
                'Tipo' => 'Mansão',
                'Garagem' => '6 vagas',
                'Região' => 'Orla Oeste',
            ],
        ],
        [
            'slug' => 'kit-streetwear-motor-city',
            'name' => 'Kit Streetwear Tropical',
            'category' => 'personalizacao',
            'summary' => 'Conjunto de roupas e acessórios com o clima da Tropical.',
            'description' => 'Peças exclusivas inspiradas na cultura de praia e de rua da Tropical: camisas, bonés, tênis e acessórios para deixar seu personagem com estilo próprio.',
            'price_cents' => 3000,
            'benefits' => [
                '6 peças de roupa exclusivas',
                'Acessórios temáticos',
                'Disponível no guarda-roupa pessoal',
            ],
            'details' => [
                'Tipo' => 'Vestuário',
                'Peças' => '6',
            ],
        ],
        [
            'slug' => 'pacote-recomeco',
            'name' => 'Pacote Recomeço',
            'category' => 'pacotes-de-beneficios',
            'summary' => 'Um empurrão para começar sua história com o pé direito.',
            'description' => 'Pensado para novos moradores: inclui um veículo de entrada, kit de roupas e vaga extra na garagem para você começar a sua história na Tropical.',
            'price_cents' => 4000,
            'benefits' => [
                'Veículo de entrada',
                'Kit de roupas inicial',
                'Vaga extra na garagem',
            ],
            'details' => [
                'Tipo' => 'Pacote',
                'Itens' => '3',
            ],
        ],

        // ---------------- VIPs e Passes ----------------
        [
            'slug' => 'passe-cidadao-premium',
            'name' => 'Passe Cidadão Premium',
            'category' => 'vips-e-passes',
            'summary' => 'Trinta dias de vantagens de qualidade de vida na cidade.',
            'description' => 'O Passe Cidadão Premium reúne pequenas vantagens que fazem diferença no dia a dia: mais espaço na garagem, tag exclusiva no Discord e acesso a personalizações reservadas durante 30 dias.',
            'price_cents' => 2500,
            'badge' => 'Popular',
            'benefits' => [
                'Duração de 30 dias',
                'Garagem com 2 vagas extras',
                'Tag Premium no Discord',
                'Personalizações reservadas',
            ],
            'details' => [
                'Tipo' => 'Passe',
                'Duração' => '30 dias',
                'Renovação' => 'Manual',
            ],
        ],
        [
            'slug' => 'passe-prioridade-de-fila',
            'name' => 'Passe Prioridade de Fila',
            'category' => 'vips-e-passes',
            'summary' => 'Entre na cidade mais rápido nos horários de pico.',
            'description' => 'Com o Passe Prioridade de Fila você ganha posição preferencial na fila de entrada do servidor durante 30 dias, ideal para quem joga nos horários mais disputados.',
            'price_cents' => 1500,
            'benefits' => [
                'Duração de 30 dias',
                'Prioridade na fila de entrada',
                'Cargo exclusivo no Discord',
            ],
            'details' => [
                'Tipo' => 'Passe',
                'Duração' => '30 dias',
            ],
        ],

        // ---------------- Carros VIP ----------------
        [
            'slug' => 'phantom-s-coupe',
            'name' => 'Phantom S Coupé',
            'category' => 'carros-vip',
            'summary' => 'Cupê de luxo com interior artesanal e motor V12.',
            'description' => 'Elegância sem esforço. O Phantom S Coupé é o carro de quem chega aos eventos mais exclusivos da Tropical sem precisar dizer uma palavra.',
            'price_cents' => 7500,
            'compare_price_cents' => 9000,
            'benefits' => [
                'Veículo exclusivo na garagem pessoal',
                'Interior personalizável',
                'Placa personalizada',
            ],
            'details' => [
                'Tipo' => 'Cupê de luxo',
                'Lugares' => '4',
                'Garagem' => 'Pessoal',
            ],
        ],
        [
            'slug' => 'raptor-street',
            'name' => 'Raptor Street',
            'category' => 'carros-vip',
            'summary' => 'Muscle car clássico com alma das ruas da Tropical.',
            'description' => 'Ronco grave, tração traseira e estilo de outra época. O Raptor Street é uma homenagem aos muscle cars clássicos, pronto para as ruas e para os encontros de carros.',
            'price_cents' => 6000,
            'badge' => 'Clássico',
            'benefits' => [
                'Veículo exclusivo na garagem pessoal',
                'Kit de rodas clássicas',
                'Pintura personalizada',
            ],
            'details' => [
                'Tipo' => 'Muscle car',
                'Lugares' => '2',
                'Garagem' => 'Pessoal',
            ],
        ],

        // ---------------- Carros Importados ----------------
        [
            'slug' => 'kaiser-gt-coupe',
            'name' => 'Kaiser GT Coupé',
            'category' => 'carros-importados',
            'summary' => 'Cupê europeu de motor dianteiro, equilíbrio entre luxo e esportividade.',
            'description' => 'Projetado para longas viagens em alta velocidade, o Kaiser GT Coupé traz acabamento refinado, câmbio de dupla embreagem e presença discreta para quem prefere sofisticação a exagero.',
            'price_cents' => 7000,
            'compare_price_cents' => 8000,
            'benefits' => [
                'Veículo exclusivo na garagem pessoal',
                'Interior em couro personalizável',
                'Placa personalizada',
            ],
            'details' => [
                'Tipo' => 'Cupê esportivo',
                'Origem' => 'Importado',
                'Lugares' => '4',
            ],
        ],
        [
            'slug' => 'ronin-r34-street',
            'name' => 'Ronin R34 Street',
            'category' => 'carros-importados',
            'summary' => 'Esportivo oriental preparado para encontros e pistas de arrancada.',
            'description' => 'Leve, ágil e com motor turbo, o Ronin R34 Street é o queridinho dos encontros noturnos. Ideal para quem gosta de personalização e de deixar todo mundo para trás no sinal.',
            'price_cents' => 5500,
            'badge' => 'Tuning',
            'benefits' => [
                'Veículo exclusivo na garagem pessoal',
                'Kit aerodinâmico',
                'Turbo preparado',
            ],
            'details' => [
                'Tipo' => 'Esportivo compacto',
                'Origem' => 'Importado',
                'Lugares' => '4',
            ],
        ],

        // ---------------- Carros Brasileiros ----------------
        [
            'slug' => 'cometa-16-classico',
            'name' => 'Cometa 1.6 Clássico',
            'category' => 'carros-brasileiros',
            'summary' => 'O clássico nacional que marcou gerações, restaurado com carinho.',
            'description' => 'Simples, confiável e cheio de personalidade. O Cometa 1.6 Clássico é perfeito para quem quer um carro com história, rodas de época e aquele ronco inconfundível.',
            'price_cents' => 3000,
            'badge' => 'Clássico',
            'benefits' => [
                'Veículo exclusivo na garagem pessoal',
                'Rodas de época',
                'Pintura em cores clássicas',
            ],
            'details' => [
                'Tipo' => 'Clássico',
                'Origem' => 'Nacional',
                'Lugares' => '4',
            ],
        ],
        [
            'slug' => 'tupa-picape-4x4',
            'name' => 'Tupã Picape 4x4',
            'category' => 'carros-brasileiros',
            'summary' => 'Picape nacional robusta para trabalho pesado e trilhas.',
            'description' => 'Tração 4x4, caçamba ampla e suspensão reforçada. A Tupã Picape encara estradas de terra, carrega o que for preciso e ainda faz bonito na cidade.',
            'price_cents' => 4500,
            'benefits' => [
                'Veículo exclusivo na garagem pessoal',
                'Tração 4x4',
                'Caçamba com capacidade ampliada',
            ],
            'details' => [
                'Tipo' => 'Picape',
                'Origem' => 'Nacional',
                'Lugares' => '5',
            ],
        ],

        // ---------------- Carros Blindados ----------------
        [
            'slug' => 'bastion-executivo',
            'name' => 'Bastion Executivo',
            'category' => 'carros-blindados',
            'summary' => 'Sedã executivo blindado com aparência discreta.',
            'description' => 'Por fora, um sedã executivo comum. Por dentro, blindagem reforçada e vidros resistentes. O Bastion é a escolha de quem prefere não chamar atenção.',
            'price_cents' => 10000,
            'benefits' => [
                'Blindagem reforçada',
                'Visual discreto',
                'Capacidade para 4 ocupantes',
            ],
            'details' => [
                'Tipo' => 'Sedã blindado',
                'Lugares' => '4',
                'Garagem' => 'Pessoal',
            ],
        ],

        // ---------------- Helicópteros ----------------
        [
            'slug' => 'kestrel-turismo',
            'name' => 'Kestrel Turismo',
            'category' => 'helicopteros',
            'summary' => 'Helicóptero leve para passeios panorâmicos pela cidade.',
            'description' => 'Ágil e econômico, o Kestrel Turismo é perfeito para conhecer a Tropical de cima, organizar passeios pela costa ou chegar rápido a qualquer ponto do mapa.',
            'price_cents' => 15000,
            'benefits' => [
                'Acesso ao heliponto público',
                'Cabine para 2 passageiros',
                'Pintura personalizada',
            ],
            'details' => [
                'Tipo' => 'Helicóptero leve',
                'Lugares' => '2',
                'Hangar' => 'Heliponto público',
            ],
        ],

        // ---------------- Mansões e Propriedades ----------------
        [
            'slug' => 'cobertura-midtown',
            'name' => 'Cobertura Beira-Mar',
            'category' => 'mansoes-e-propriedades',
            'summary' => 'Cobertura com vista panorâmica para o mar e a cidade.',
            'description' => 'No alto de um dos edifícios mais cobiçados da orla, esta cobertura oferece vista para o pôr do sol da Tropical, acesso privativo e garagem no subsolo.',
            'price_cents' => 18000,
            'badge' => 'Vista panorâmica',
            'benefits' => [
                'Garagem para 3 veículos',
                'Acesso privativo por elevador',
                'Decoração personalizável',
            ],
            'details' => [
                'Tipo' => 'Cobertura',
                'Garagem' => '3 vagas',
                'Região' => 'Orla',
            ],
        ],
        [
            'slug' => 'casa-corktown',
            'name' => 'Casa Palmeiras',
            'category' => 'mansoes-e-propriedades',
            'summary' => 'Casa de tijolinhos em um dos bairros mais tradicionais.',
            'description' => 'Charmosa e bem localizada, a Casa Palmeiras é ideal para quem quer o primeiro endereço fixo na cidade, com garagem e armazenamento próprios.',
            'price_cents' => 9000,
            'compare_price_cents' => 10500,
            'benefits' => [
                'Garagem para 2 veículos',
                'Armazenamento pessoal',
                'Decoração personalizável',
            ],
            'details' => [
                'Tipo' => 'Casa',
                'Garagem' => '2 vagas',
                'Região' => 'Palmeiras',
            ],
        ],

        // ---------------- Personalização ----------------
        [
            'slug' => 'kit-tatuagens-eastside',
            'name' => 'Kit Tatuagens Eastside',
            'category' => 'personalizacao',
            'summary' => 'Coleção de tatuagens com estética tropical e urbana.',
            'description' => 'Mais de 20 desenhos exclusivos inspirados na arte de rua do Eastside, para contar a história do seu personagem na pele.',
            'price_cents' => 2000,
            'benefits' => [
                'Mais de 20 tatuagens exclusivas',
                'Aplicação no estúdio da cidade',
            ],
            'details' => [
                'Tipo' => 'Tatuagens',
                'Itens' => '20+',
            ],
        ],
        [
            'slug' => 'pacote-pinturas-neon',
            'name' => 'Pacote de Pinturas Neon',
            'category' => 'personalizacao',
            'summary' => 'Pinturas e luzes neon para destacar seu veículo à noite.',
            'description' => 'Cores metálicas, efeitos perolados e kits de luz neon para deixar qualquer veículo seu impossível de passar despercebido nas noites da Tropical.',
            'price_cents' => 2500,
            'badge' => 'Novo',
            'benefits' => [
                '12 pinturas exclusivas',
                'Kit de luzes neon',
                'Aplicável em todos os seus veículos',
            ],
            'details' => [
                'Tipo' => 'Customização veicular',
                'Itens' => '12 pinturas + neon',
            ],
        ],

        // ---------------- Pacotes de Benefícios ----------------
        [
            'slug' => 'pacote-empreendedor',
            'name' => 'Pacote Empreendedor',
            'category' => 'pacotes-de-beneficios',
            'summary' => 'Tudo para tirar o seu negócio do papel na cidade.',
            'description' => 'Para quem quer empreender no Roleplay: veículo utilitário, uniforme personalizado e vaga extra para o seu negócio crescer na Tropical.',
            'price_cents' => 7000,
            'benefits' => [
                'Veículo utilitário de carga',
                'Uniformes personalizados',
                'Vaga extra na garagem',
            ],
            'details' => [
                'Tipo' => 'Pacote',
                'Itens' => '3',
            ],
        ],

        // ---------------- Pacotes Especiais ----------------
        [
            'slug' => 'pacote-organizacao',
            'name' => 'Pacote Organização',
            'category' => 'pacotes-especiais',
            'summary' => 'Kit completo para fundar a sua organização na cidade.',
            'description' => 'Base personalizada, frota padronizada e uniformes exclusivos para a sua organização. Sujeito às regras do servidor e à aprovação da administração.',
            'price_cents' => 30000,
            'badge' => 'Edição limitada',
            'benefits' => [
                'Base personalizada',
                '3 veículos padronizados',
                'Uniformes com identidade própria',
                'Sujeito à aprovação da administração',
            ],
            'details' => [
                'Tipo' => 'Pacote especial',
                'Membros' => 'Até 10',
                'Aprovação' => 'Necessária',
            ],
        ],
        [
            'slug' => 'pacote-motor-city',
            'name' => 'Pacote Tropical Clássico',
            'category' => 'pacotes-especiais',
            'summary' => 'Combo temático com carro clássico, casa e visual completo.',
            'description' => 'O clima da Tropical em um único pacote: o muscle car Raptor Street, a Casa Palmeiras e o Kit Streetwear Tropical.',
            'price_cents' => 16000,
            'compare_price_cents' => 20000,
            'benefits' => [
                'Raptor Street',
                'Casa Palmeiras',
                'Kit Streetwear Tropical',
            ],
            'details' => [
                'Tipo' => 'Combo temático',
                'Itens' => '3',
            ],
        ],
    ],

];
