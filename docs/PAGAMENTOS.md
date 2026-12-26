# Pagamentos — InfinitePay (recargas de créditos)

Os produtos são pagos com **créditos** (veja `docs/CONTAS-E-CREDITOS.md`). O dinheiro entra pelas **recargas**,
pagas no **Checkout Integrado da InfinitePay**: **Pix** (sem taxa) ou **cartão de crédito em até 12x**, numa
página da própria InfinitePay. A loja nunca recebe dados de cartão.

> **Situação atual: desligado.** Com `INFINITEPAY_ENABLED=false`, não é possível recarregar, nada é cobrado e a
> loja mostra o aviso de versão demonstrativa. O Dono ainda pode dar créditos em **Painel → Jogadores → Ajustar saldo**.

## Como funciona

1. O jogador escolhe o valor em `/creditos` → a loja cria a **recarga** (código `REC-XXXXXX`) e um
   **link de pagamento** na InfinitePay (`POST /links`) com o valor, o código (`order_nsu`), o endereço de
   volta e o endereço de aviso.
2. Na página da recarga aparece o botão **Pagar agora**, que leva para a InfinitePay.
3. Depois de pagar, a confirmação chega por dois caminhos (o que vier primeiro):
   - o jogador **volta para a loja** (`/creditos/recarga/REC-XXXXXX/retorno/...`);
   - a InfinitePay envia o **aviso de pagamento** (`/api/webhooks/infinitepay/REC-XXXXXX/...`).
4. Nos dois casos a loja **confere na API** (`POST /payment_check`) se a transação pagou aquela recarga e só
   então credita o saldo (valor + bônus), uma única vez, e avisa **Recarga de créditos** no Discord.
5. Recarga sem pagamento depois do prazo (`INFINITEPAY_EXPIRATION_HOURS`, padrão 24 h) → **cancelada**.

## Segurança

- A InfinitePay **não assina** os avisos. Por isso:
  - o aviso nunca vale como prova: todo pagamento é conferido em `/payment_check` com a InfiniteTag da loja;
  - cada recarga recebe endereços de volta e de aviso com uma **assinatura própria** (HMAC com a `APP_KEY`).
    Endereços inventados são recusados sem nem consultar a InfinitePay.
- O valor cobrado precisa ser **igual ou maior** que o da recarga. Se for menor, nada é creditado e fica
  registrado em **Painel → Logs** (`topup.payment_mismatch`). Juros do cartão pagos pelo comprador não viram crédito.
- O botão **Pagar agora** só aceita links de domínios da InfinitePay.
- A chave de API (opcional) fica só no `.env` do servidor e nunca vai para o navegador nem para os logs.
- O painel **não** credita recargas manualmente.

## Limitações da InfinitePay (importante)

- **Não dá para cancelar um link pela API.** Se o jogador pagar uma recarga já cancelada, a loja confere
  o pagamento e registra em **Painel → Logs** (`topup.paid_after_cancel`): a equipe credita (Ajustar saldo) ou estorna.
- **Não dá para desligar o cartão** (só o Pix pode ser desligado na InfinitePay).
- **Não existe ambiente de testes (sandbox).** Todo link criado é real. Faça o primeiro teste com um
  produto de valor baixo (o mínimo da InfinitePay é R$ 1,00).
- Estornos são feitos só no app ou na conta web da InfinitePay.
- O QR Code do Pix aparece na página da InfinitePay, não dentro da loja.

## Como ligar (quando quiser começar a cobrar)

1. No app da InfinitePay, abra **Checkout** e ative **Habilitar checkout integrado**.
   Sem isso a InfinitePay responde `external_checkout_not_enabled`.
2. No `.env` do servidor:

   ```dotenv
   INFINITEPAY_ENABLED=true
   INFINITEPAY_HANDLE=suainfinitetag     # sem o "$"
   INFINITEPAY_API_KEY=                  # opcional (começa com inchk_)
   INFINITEPAY_EXPIRATION_HOURS=24
   APP_URL=https://seu-dominio.com.br    # https obrigatório: a InfinitePay usa este endereço
   ```

3. Rode `php artisan config:clear` (ou `php artisan config:cache` em produção).
4. O agendador precisa estar ativo (cron com `php artisan schedule:run` a cada minuto): ele roda
   `pedidos:conferir-pagamentos` a cada 5 minutos.
5. Faça uma compra de teste de valor baixo e confira:
   - a página da recarga mostra **Créditos na conta!** e o saldo aparece no topo;
   - o aviso **Recarga de créditos** chega no Discord;
   - em **Painel → Recargas** aparecem a forma de pagamento, o NSU e o comprovante.

### Testar de verdade no computador (antes da VPS)

O aviso automático da InfinitePay só chega em endereço **HTTPS público**. No computador:

1. Sem túnel: funciona quando o jogador **volta para a loja** depois de pagar (a loja confere na API e credita).
   O painel mostra um aviso lembrando que os avisos automáticos não chegam.
2. Com túnel (recomendado para testar tudo): em outro PowerShell, rode
   `cloudflared tunnel --url http://127.0.0.1:8000`, copie o endereço `https://….trycloudflare.com` e coloque em
   `INFINITEPAY_PUBLIC_URL`. Continue abrindo a loja por `http://127.0.0.1:8000` (o login do Discord está
   cadastrado nesse endereço). O endereço do túnel muda a cada vez que ele é aberto.

Na VPS, com `APP_URL=https://seu-dominio.com.br`, deixe `INFINITEPAY_PUBLIC_URL` vazio.

## Se algo der errado

| Situação | O que fazer |
|---|---|
| "Pagamento indisponível no momento (checkout integrado desativado…)" | Ative o checkout integrado no app e confira a InfiniteTag |
| "A chave de API não pertence a esta conta" | A `INFINITEPAY_API_KEY` é de outra conta: corrija ou deixe vazia |
| Jogador pagou e os créditos não entraram | **Painel → Recargas → (recarga)**: se aparecer **Conferir na InfinitePay**, clique. Se não aparecer, a InfinitePay ainda não avisou: confira o pagamento no app; se confirmado, use **Jogadores → Ajustar saldo** com o código da recarga no motivo |
| Pagamento de recarga cancelada | Veja **Painel → Logs** (`topup.paid_after_cancel`) e credite com **Ajustar saldo** ou estorne no app |

## Comandos

```bash
php artisan pedidos:conferir-pagamentos          # confere recargas avisadas e cancela as vencidas
php artisan pedidos:simular-pagamento DTR-XXXXXX # só fora de produção: marca um pedido pendente como pago (teste do Discord)
```
