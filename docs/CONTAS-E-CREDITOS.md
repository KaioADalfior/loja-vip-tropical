# Contas, créditos e recargas — TROPICAL ROLEPLAY Loja VIP

Os jogadores **entram com o Discord**, **carregam créditos** (Pix ou cartão, pela InfinitePay) e usam o saldo
para comprar. Todo produto é pago com créditos: o pedido já nasce **Pago** e a equipe é avisada no Discord.

## Fluxo do jogador

1. **Entrar com Discord** (botão no topo ou ao finalizar a compra). A loja não pede nem guarda senha.
2. **Carregar créditos** (`/creditos`): pacotes prontos ou valor livre. O bônus da faixa aparece na hora.
3. **Pagar** na página da InfinitePay (Pix ou cartão em até 12x). Os créditos caem quando o pagamento é
   conferido na API da InfinitePay.
4. **Comprar** (`/finalizar`): o valor sai do saldo na hora. Sem saldo suficiente, a loja mostra quanto falta
   e leva para a recarga (o carrinho fica guardado).
5. **Minha conta** (`/minha-conta`): saldo, extrato, pedidos, recargas e dados para as compras.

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

## Regras de recarga (Painel → Créditos e bônus)

- **Pacotes:** até 6 botões prontos (padrão: R$ 10, 25, 50 e 100).
- **Valor mínimo e máximo** por recarga (padrão: R$ 5,00 a R$ 500,00; o mínimo da InfinitePay é R$ 1,00).
- **Bônus por faixa:** ex.: a partir de R$ 50,00, +10%. Vale a maior faixa alcançada. Sem faixas, sem bônus.
  O bônus fica gravado na recarga no momento em que ela é criada.
- Uma recarga não paga em `INFINITEPAY_EXPIRATION_HOURS` (padrão 24 h) é cancelada automaticamente.

## Cupons de desconto (Painel → Cupons)

Somente o Dono cadastra. O jogador digita o código na **finalização do pedido** (campo "Cupom de desconto")
e vê o subtotal, o desconto e o novo total antes de pagar. Vale um cupom por pedido, só nas compras com
créditos (não nas recargas).

| Campo | Para que serve |
|---|---|
| **Código** | O que o jogador digita (ex.: `TROPICAL10`). Maiúsculas e minúsculas são iguais |
| **Desconto (%)** | De 1% a 100%. O desconto é arredondado para baixo, em centavos. 100% deixa o pedido de graça |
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
| **Jogadores** | Lista, busca, saldo, extrato, pedidos e recargas de cada jogador |
| **Jogadores → Ajustar saldo** | Somente Dono. Adicionar ou remover créditos com motivo (eventos, correções). Fica no extrato e em Logs |
| **Jogadores → Bloquear** | Somente Dono. O jogador não entra nem compra; o saldo fica guardado |
| **Recargas** | Todas as recargas, valor recebido, situação e o botão **Conferir na InfinitePay** quando o aviso chegou mas a API não respondeu |
| **Pedidos → Estornar em créditos** | Somente Dono. Devolve o valor de um pedido pago ao saldo do jogador (ex.: item não pôde ser entregue) |
| **Cupons** | Somente Dono. Cadastro, situação (ativo, agendado, expirado, esgotado), usos e últimos pedidos de cada cupom |
| **Créditos e bônus** | Somente Dono. Pacotes, mínimo, máximo e faixas de bônus |
| **Webhooks → Recarga de créditos** | Aviso no Discord a cada recarga confirmada |

O painel **não** credita recargas manualmente: créditos de recarga só entram depois da confirmação na API
da InfinitePay. Para dar créditos (evento, cortesia), use **Ajustar saldo**, que fica registrado.

## Segurança

- **Login:** OAuth2 com `state` de uso único (proteção contra login forjado); sessão renovada ao entrar;
  o Client Secret fica só no servidor; voltar após o login só para páginas desta loja.
- **Saldo:** muda somente pela carteira (`App\Services\Wallet\Wallet`), que trava a linha do jogador, grava o
  lançamento e atualiza o saldo na mesma transação. Duas compras ao mesmo tempo não gastam o mesmo crédito,
  o saldo nunca fica negativo e o extrato não pode ser editado nem apagado (correções viram novo lançamento).
- **Compra:** preços sempre do banco; pedido, débito e "Pago" acontecem juntos ou nada acontece.
- **Recarga:** crédito uma única vez por recarga (mesmo com avisos repetidos); valor pago menor que o da
  recarga não credita e fica nos Logs.
- **Cartão:** a InfinitePay não permite desligar o cartão. Um cartão clonado pode recarregar, gastar e depois
  ter o pagamento devolvido pelo banco ao dono do cartão. Os itens são entregues pela equipe: em caso de
  dúvida, confira a recarga (forma de pagamento em **Recargas**) antes de liberar, e bloqueie o jogador se preciso.
- **Dados pessoais:** CPF, e-mail e WhatsApp da conta e dos pedidos ficam criptografados com a `APP_KEY`.

## Comandos

```bash
php artisan pedidos:conferir-pagamentos   # confere recargas avisadas e cancela as vencidas (agendado a cada 5 min)
```
