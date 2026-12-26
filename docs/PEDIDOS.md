# Carrinho e pedidos — TROPICAL ROLEPLAY Loja VIP

## Fluxo do jogador

1. **Produto → "Comprar agora"** (vai direto para a finalização) ou **"Adicionar ao carrinho"**.
2. **Carrinho** (`/carrinho`): alterar quantidade (1 a 10 por produto) ou remover.
3. **Finalizar pedido** (`/finalizar`): o jogador informa os dados abaixo e aceita a política de privacidade.
4. **Pedido registrado** (`/pedido/DTR-XXXXXX`): status **"Aguardando pagamento"**. Nenhum valor é cobrado.
5. **Pagamento via Pix** (Mercado Pago) → confirmado pelo webhook → status **"Pago"**.
   Pix vencido sem pagamento → pedido **cancelado** automaticamente. Veja `docs/PAGAMENTOS.md`.

Cada etapa avisa o Discord no webhook correspondente: **Pedido realizado** (passo 4), **Pedido pago** (passo 5)
e **Pedido cancelado** (quando o painel cancela). Veja `docs/DISCORD.md`.

| Campo | Obrigatório | Validação |
|---|---|---|
| Nome completo | Sim | Nome e sobrenome, só letras |
| CPF | Sim | Dígitos verificadores conferidos |
| ID do Discord | Sim | 17 a 20 números (a página explica como encontrar) |
| ID do personagem | Não | Letras, números, `-` e `_` |
| WhatsApp | Não | DDD + número |
| E-mail | Sim | Formato de e-mail (exigido pelo Mercado Pago para gerar o Pix) |

## Proteções

- Preços e produtos são sempre lidos do banco: o navegador não consegue alterar valores.
- O pedido guarda uma **cópia** de nome, categoria e preço: editar ou excluir o produto depois não muda o pedido.
- **CPF, e-mail e WhatsApp ficam criptografados** no banco (com a `APP_KEY` — não a perca nem a troque
  depois de ter pedidos, ou esses dados não poderão mais ser lidos).
- A página do pedido só abre para quem o fez (mesma sessão do navegador), mesmo que alguém saiba o código.
- Limite de envios na finalização: 10 a cada 10 minutos e 20 por dia, por IP.
- Consentimento (LGPD) registrado com data e hora em cada pedido. Política em **Informações → Privacidade**.

## Painel → Pedidos

- Lista com filtro por situação e busca por código, nome ou ID do Discord.
- Detalhe do pedido com itens, dados do jogador e status da log no Discord.
- **CPF mascarado**; o **Dono** pode clicar em "Mostrar" para ver o CPF completo uma vez (fica registrado nos Logs).
- **Cancelar** pedidos aguardando pagamento.
- **Avisos no Discord:** situação de cada aviso (realizado, cancelado, pago) e botão **Reenviar**.
- O painel **não** marca pedidos como pagos: isso é papel exclusivo do Mercado Pago. O botão **Conferir no Mercado Pago** só consulta a situação real.

## Pagamento

Toda confirmação passa por **um único ponto**, chamado depois de conferir a assinatura do webhook e
consultar a API do Mercado Pago:

```php
app(\App\Services\Orders\OrderPayments::class)->markPaid($order, 'mercadopago', $idNoMercadoPago);
```

Ele muda o pedido para "Pago" (uma única vez, mesmo com notificações repetidas) e envia o aviso
**Pedido pago** ao Discord. Detalhes: `docs/PAGAMENTOS.md`.

Para testar sem Mercado Pago (bloqueado em produção):

```bash
php artisan pedidos:simular-pagamento DTR-XXXXXX
```
