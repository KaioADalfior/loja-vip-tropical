# Entrega automática no servidor FiveM

Quando um pedido é pago com Tropical Points, cada produto que tem **código de entrega** vira uma
entrega. O servidor do jogo (recurso `tropical_lojavip`) busca as entregas na loja a cada 30 segundos,
entrega no passaporte do jogador e devolve o resultado. A loja nunca acessa o servidor: é o servidor
que pergunta à loja.

## 1. Ligar

No `.env` do site:

```env
FIVEM_DELIVERY_TOKEN=um-token-de-64-caracteres     # php -r "echo bin2hex(random_bytes(32));"
FIVEM_ALLOWED_IPS=203.0.113.10                     # IP público do servidor do jogo (opcional, recomendado)
```

Depois: `php artisan migrate` e `php artisan config:cache`.

No `server.cfg` do jogo (use `set`, nunca `setr`/`sets`):

```cfg
set lojavip_url "https://SEU-SITE/api/fivem"
set lojavip_token "o mesmo FIVEM_DELIVERY_TOKEN"
```

Token vazio (ou com menos de 32 caracteres) = API desligada (HTTP 503).

## 2. Código de entrega do produto

Painel → Produtos → editar → **Entrega no servidor**. Vazio = entrega manual pela equipe.

| Código | Entrega |
|---|---|
| `veiculo:adder` | Veículo na garagem (recusado se o jogador já tiver) |
| `vip:Ouro:30` | Grupo por 30 dias, somando ao prazo atual (só grupos liberados em `config.lua → GruposVip`) |
| `diamantes:500` | Diamantes na conta |
| `dinheiro:100000` | Dinheiro no banco do personagem |
| `item:dollar:5000` | Item no inventário (espera o jogador estar na cidade e com espaço na mochila) |

Várias entregas no mesmo produto: separe com `;` (ex.: `vip:Ouro:30;diamantes:500`).
A quantidade comprada multiplica tudo (2× `vip:Ouro:30` = 60 dias). Veículo não pode ter quantidade maior que 1.

Se o carrinho tiver produto com código de entrega, o **passaporte** (só números) passa a ser obrigatório
na finalização. O servidor confere se o passaporte pertence à mesma conta do Discord que comprou
(`ConferirDiscord` no `config.lua`).

## 3. Situações

| Situação | O que acontece |
|---|---|
| Pago | Entrega "Aguardando entrega"; o jogador vê "A caminho" na página do pedido |
| Servidor pegou | "Entregando no servidor" (o estorno não cancela mais) |
| Entregue | "Entregue no servidor", com data |
| Jogador offline com item / mochila cheia | Continua aguardando e tenta de novo sozinho |
| Erro definitivo (passaporte errado, Discord diferente, já tem o veículo...) | "Problema na entrega" com o motivo. Corrija e use **Entregar de novo**, ou estorne |
| Estorno em TPP | Entregas que ainda não aconteceram são canceladas. Se algo já foi entregue, o painel avisa para retirar manualmente |

No painel, **Entregar de novo** e **Cancelar entrega** só aparecem para o Dono e para quem tem a permissão
**Entregas na cidade** (aba Equipe). Quem tem só "Pedidos" acompanha a entrega, mas não mexe.

O servidor guarda cada entrega feita (KVP do recurso): se a loja cair no meio, ele só confirma de novo,
nunca entrega em dobro.

## 4. API (somente o servidor do jogo)

Cabeçalho `Authorization: Bearer <FIVEM_DELIVERY_TOKEN>`. Limite: 120 requisições/minuto por IP.

| Método | Rota | Resposta |
|---|---|---|
| GET | `/api/fivem/entregas?limite=25` | `{ data: [ { id, pedido, passaporte, discord, produto, codigo, quantidade, acoes, status, tentativas } ] }` |
| POST | `/api/fivem/entregas/{id}/iniciar` | 200 `{ ok: true }` ou 409 se outra cidade já pegou / foi cancelada |
| POST | `/api/fivem/entregas/{id}/resultado` | corpo `{ status: delivered \| retry \| failed, mensagem? }` |

Uma entrega "entregando" sem resposta por `FIVEM_PROCESSING_TIMEOUT` minutos (padrão 5) volta a ser oferecida.
Nenhum dado pessoal (CPF, e-mail, telefone) sai nesta API.
