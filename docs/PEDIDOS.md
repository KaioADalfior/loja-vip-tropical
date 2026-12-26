# Carrinho e pedidos — TROPICAL ROLEPLAY Loja VIP

## Fluxo do jogador

1. **Produto → "Comprar agora"** (vai direto para a finalização) ou **"Adicionar ao carrinho"**.
2. **Carrinho** (`/carrinho`): alterar quantidade (1 a 10 por produto) ou remover. Não precisa de login.
3. **Finalizar** (`/finalizar`): exige **login com Discord**. O jogador confere os dados abaixo (ficam salvos na
   conta) e aceita a política de privacidade.
4. **Pago com créditos**: o total sai do saldo na hora e o pedido (`/pedido/DTR-XXXXXX`) já fica **"Pago"**.
   Sem saldo suficiente, nada é gravado e a loja leva para a recarga. Veja `docs/CONTAS-E-CREDITOS.md`.

O Discord recebe **Pedido realizado** e **Pedido pago** a cada compra, e **Pedido cancelado** quando o painel
cancela ou estorna. Veja `docs/DISCORD.md`.

| Campo | Obrigatório | Validação |
|---|---|---|
| Nome completo | Sim | Nome e sobrenome, só letras |
| CPF | Sim | Dígitos verificadores conferidos |
| ID do Discord | — | Vem do login com Discord (não é digitado) |
| ID do personagem | Não | Letras, números, `-` e `_` |
| WhatsApp | Não | DDD + número |
| E-mail | Sim | Formato de e-mail (contato e pagamento na InfinitePay) |

## Proteções

- Preços e produtos são sempre lidos do banco: o navegador não consegue alterar valores.
- O pedido guarda uma **cópia** de nome, categoria e preço: editar ou excluir o produto depois não muda o pedido.
- **CPF, e-mail e WhatsApp ficam criptografados** no banco (com a `APP_KEY` — não a perca nem a troque
  depois de ter pedidos, ou esses dados não poderão mais ser lidos).
- A página do pedido só abre para o dono (conta do Discord que comprou), mesmo que alguém saiba o código.
- Limite de envios na finalização: 10 a cada 10 minutos e 20 por dia, por IP.
- Consentimento (LGPD) registrado com data e hora em cada pedido. Política em **Informações → Privacidade**.

## Painel → Pedidos

- Lista com filtro por situação e busca por código, nome ou ID do Discord.
- Detalhe do pedido com itens, dados do jogador e status da log no Discord.
- **CPF mascarado**; o **Dono** pode clicar em "Mostrar" para ver o CPF completo uma vez (fica registrado nos Logs).
- **Cancelar** pedidos aguardando pagamento (pedidos antigos, de antes dos créditos).
- **Estornar em créditos** (somente Dono): devolve o valor de um pedido pago ao saldo do jogador.
- **Avisos no Discord:** situação de cada aviso (realizado, cancelado, pago) e botão **Reenviar**.
- O painel **não** marca pedidos como pagos: só a compra com créditos faz isso.

## Pagamento

A compra é feita por `App\Services\Wallet\CreditCheckout`: trava o jogador, confere o saldo, cria o pedido,
debita o valor e marca como pago, tudo na mesma transação do banco. Depois envia **Pedido realizado** e
**Pedido pago** ao Discord e dispara o evento `OrderPaid` (ponto de extensão para a entrega automática).

Para testar o aviso **Pedido pago** com um pedido pendente antigo (bloqueado em produção):

```bash
php artisan pedidos:simular-pagamento DTR-XXXXXX
```
