# Contas, doações e Tropical Points — TROPICAL ROLEPLAY Loja VIP

Os jogadores **entram com o Discord**, **fazem uma doação** (Pix ou cartão, pela InfinitePay) e recebem
**Tropical Points (TPP)**: **R$ 1 doado = 1 TPP**. Todo item da loja tem o preço em TPP: o pedido já nasce
**Pago** e a equipe é avisada no Discord.

## Tropical Points (TPP)

- **Preços com ou sem centavos.** Produtos e planos VIP podem custar 90 TPP ou 69,90 TPP. O saldo do jogador
  fica com centavos quando ele compra algo quebrado (ex.: 100 − 69,90 = 30,10 TPP).
- **Doações em reais inteiros** (ex.: R$ 25 → 25 TPP), e o bônus delas é em pontos inteiros (para baixo).
- **Cupons** descontam no centavo, para baixo (10% de 69,90 TPP = 6,99 TPP).
- **Por dentro, nada mudou:** os valores continuam guardados em centavos (1 TPP = 100), igual ao real. Saldos,
  extratos e pedidos antigos continuam certos. A migration `convert_to_tropical_points` arredondou o que tinha
  fração (preços para o ponto mais próximo; saldos com fração foram completados até o próximo ponto, com
  lançamento "Conversão para Tropical Points" no extrato).
- **Onde aparece R$:** só no valor doado (página Doar, pagamento na InfinitePay, Painel → Doações e o aviso de
  doação no Discord). Todo o resto (loja, carrinho, pedidos, saldo, cupons, preços no painel) é em TPP.
- **No painel**, os campos de preço, preço original, compra mínima de cupom e ajuste de saldo aceitam centavos,
  com vírgula ou ponto (69,90 ou 69.90). Só os campos de **Doações e bônus** pedem reais inteiros.

## Fluxo do jogador

1. **Entrar com Discord** (botão no topo ou ao finalizar a compra). A loja não pede nem guarda senha.
2. **Doar** (`/doar`, também no menu): valores prontos ou valor livre em reais inteiros. Os TPP e o bônus
   aparecem na hora. O endereço antigo `/creditos` leva para `/doar`.
3. **Pagar** na página da InfinitePay (Pix ou cartão em até 12x). Os TPP caem quando o pagamento é
   conferido na API da InfinitePay.
4. **Finalizar o pedido** (`/finalizar`): os TPP saem do saldo na hora. Sem saldo suficiente, a loja mostra quantos
   TPP faltam e leva para a página Doar (o carrinho fica guardado).
5. **Minha conta** (`/minha-conta`): Tropical Points, extrato, pedidos, doações e dados para as compras.

## Configurar o login com Discord

1. Acesse https://discord.com/developers/applications → **New Application** (ex.: "Loja TROPICAL").
2. Em **OAuth2**, copie o **Client ID** e gere o **Client Secret**.
3. Em **OAuth2 → Redirects**, adicione o endereço de retorno:
   - no seu computador: `http://127.0.0.1:8000/entrar/discord/retorno`
   - no site publicado: `https://seu-dominio.com.br/entrar/discord/retorno`
4. No `.env`:

   ```dotenv
   DISCORD_CLIENT_ID=123456789012345678
   DISCORD_CLIENT_SECRET=...        # nunca compartilhe
   ```

5. `php artisan config:clear`.

O endereço precisa ser **idêntico** ao `APP_URL` + `/entrar/discord/retorno`. Do Discord, a loja recebe apenas
ID, nome de usuário, nome de exibição, avatar e e-mail verificado (escopos `identify` e `email`).

## Regras de doação (Painel → Doações e bônus)

- **Valores prontos:** até 6 botões (padrão: R$ 10, 25, 50 e 100), sempre em reais inteiros.
- **Valor mínimo e máximo** por doação (padrão: R$ 5 a R$ 500; o mínimo da InfinitePay é R$ 1).
- **Bônus por faixa:** ex.: a partir de R$ 50, +10% → doou R$ 50, recebe 55 TPP. Vale a maior faixa alcançada
  (R$ 50 a R$ 99 usa a faixa de R$ 50; R$ 100 em diante, a de R$ 100…), sobre o valor inteiro da doação,
  arredondado para baixo em pontos inteiros. Pode passar de 100% (+100% dobra; teto de 10.000% só contra erro de digitação). Sem faixas, sem bônus. O bônus fica gravado na doação quando ela é criada.
- Uma doação não paga em `INFINITEPAY_EXPIRATION_HOURS` (padrão 24 h) é cancelada automaticamente.

## Cupons de desconto (Painel → Cupons)

Somente o Dono cadastra. O jogador digita o código na **finalização do pedido** (campo "Cupom de desconto")
e vê o subtotal, o desconto e o novo total antes de pagar. Vale um cupom por pedido, só nas compras com
Tropical Points (não nas doações).

| Campo | Para que serve |
|---|---|
| **Código** | O que o jogador digita (ex.: `TROPICAL10`). Maiúsculas e minúsculas são iguais |
| **Desconto (%)** | De 1% a 100%. O desconto é calculado no centavo, arredondado para baixo. 100% deixa o pedido de graça |
| **Limite de usos** | Total de pedidos que podem usar o cupom (vazio = sem limite) |
| **Usos por jogador** | Quantas vezes cada conta do Discord pode usar (padrão 1) |
| **Compra mínima** | Valor do carrinho, antes do desconto, para o cupom valer |
| **Começa / termina em** | Período de validade, no horário de Brasília (vazio = sem prazo) |
| **Ativo** | Desligado, ninguém usa (o jeito de "pausar" sem excluir) |

- O cupom é conferido de novo **no momento do pagamento**, com a vaga travada: se esgotou, expirou ou foi
  desativado enquanto o jogador estava na tela, nada é cobrado e ele vê o novo total.
- **Estorno** ou cancelamento de um pedido devolve o uso do cupom.
- O pedido guarda uma cópia do código e da porcentagem: editar o cupom depois não muda pedidos antigos.
- Cupom já usado não pode ser excluído (para manter o histórico): desative-o.
- Após 10 códigos inválidos em 10 minutos, o jogador espera alguns minutos para tentar de novo.

## Painel

| Tela | O que faz |
|---|---|
| **Jogadores** | Lista, busca, TPP, extrato, pedidos e doações de cada jogador |
| **Jogadores → Ajustar saldo** | Somente Dono. Adicionar ou remover TPP (aceita centavos) com motivo (eventos, correções). Fica no extrato e em Logs |
| **Jogadores → Bloquear** | Somente Dono. O jogador não entra nem compra; o saldo fica guardado |
| **Doações** | Todas as doações, valor recebido em R$, situação e o botão **Conferir na InfinitePay** quando o aviso chegou mas a API não respondeu |
| **Pedidos → Estornar em TPP** | Somente Dono. Devolve o valor de um pedido pago ao saldo do jogador (ex.: item não pôde ser entregue) |
| **Cupons** | Somente Dono. Cadastro, situação (ativo, agendado, expirado, esgotado), usos e últimos pedidos de cada cupom |
| **Doações e bônus** | Somente Dono. Valores prontos, mínimo, máximo e faixas de bônus |
| **Webhooks → Doações** | Aviso no Discord a cada doação confirmada (valor em R$ e TPP recebidos) |

O painel **não** credita doações manualmente: os TPP de uma doação só entram depois da confirmação na API
da InfinitePay. Para dar TPP (evento, cortesia), use **Ajustar saldo**, que fica registrado.

## Segurança

- **Login:** OAuth2 com `state` de uso único (proteção contra login forjado); sessão renovada ao entrar;
  o Client Secret fica só no servidor; voltar após o login só para páginas desta loja.
- **Saldo:** muda somente pela carteira (`App\Services\Wallet\Wallet`), que trava a linha do jogador, grava o
  lançamento e atualiza o saldo na mesma transação. Dois pedidos ao mesmo tempo não gastam os mesmos pontos,
  o saldo nunca fica negativo e o extrato não pode ser editado nem apagado (correções viram novo lançamento).
- **Compra:** preços sempre do banco; pedido, débito e "Pago" acontecem juntos ou nada acontece.
- **Doação:** os TPP entram uma única vez por doação (mesmo com avisos repetidos); valor pago menor que o da
  doação não credita e fica nos Logs.
- **Cartão:** a InfinitePay não permite desligar o cartão. Um cartão clonado pode doar, gastar os TPP e depois
  ter o pagamento devolvido pelo banco ao dono do cartão. Os itens são entregues pela equipe: em caso de
  dúvida, confira a doação (forma de pagamento em **Doações**) antes de liberar, e bloqueie o jogador se preciso.
- **Dados pessoais:** CPF, e-mail e WhatsApp da conta e dos pedidos ficam criptografados com a `APP_KEY`.

## Comandos

```bash
php artisan pedidos:conferir-pagamentos   # confere doações avisadas e cancela as vencidas (agendado a cada 5 min)
```
