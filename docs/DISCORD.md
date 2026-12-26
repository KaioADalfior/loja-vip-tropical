# Discord — TROPICAL ROLEPLAY Loja VIP

A loja usa **três webhooks**, todos sobre pedidos dos jogadores:

| Webhook | Quando chega mensagem | Cor |
|---|---|---|
| **Pedido realizado** | O jogador finalizou o pedido (ainda aguardando pagamento) | Azul |
| **Pedido cancelado** | O pedido foi cancelado no painel | Vermelho |
| **Pedido pago** | O pagamento foi confirmado — hora de liberar os itens | Verde |

Pode usar um canal diferente para cada um ou o mesmo canal para os três.

As ações do painel (login, produto editado, configurações…) **não** vão para o Discord: ficam registradas em
**Painel → Logs**.

## 1. Criar os webhooks no Discord

No canal desejado: **Editar canal → Integrações → Webhooks → Novo webhook → Copiar URL do webhook**.

## 2. Cadastrar na loja

**Painel → Webhooks** (somente o Dono):

1. Cole a URL no campo do evento e clique em **Salvar webhooks**.
2. Clique em **Enviar mensagem de teste** para conferir o canal.
3. Para trocar, cole a nova URL. Deixe em branco para manter a atual. Marque **Remover** para apagar.

## 3. O que aparece em cada mensagem

Código do pedido, nome completo, Discord (perfil clicável + ID), **CPF mascarado** (`***.456.789-**`),
ID do personagem, e-mail e WhatsApp **mascarados**, itens (quantidade, valor e categoria) e total.
No cancelamento aparece quem cancelou; no pagamento, a forma de pagamento.
Os dados completos ficam apenas no painel, criptografados.

## 4. Acompanhar os envios

- **Painel → Pedidos:** coluna **Discord** com a situação de cada aviso (Enviado, Falhou, Não enviado).
- **Detalhe do pedido → Avisos no Discord:** motivo da falha e botão **Reenviar**.
- **Dashboard:** alerta quando falta configurar algum webhook ou quando algum aviso falhou.

Para testar o aviso **Pedido pago** sem pagamento real (bloqueado em produção):

```bash
php artisan pedidos:simular-pagamento DTR-XXXXXX
```

## 5. Variáveis do `.env`

| Variável | Padrão | Descrição |
|---|---|---|
| `DISCORD_LOGS_ENABLED` | `true` | Liga/desliga todo o envio |
| `DISCORD_QUEUE` | `false` | `false`: envia logo após responder a página. `true`: usa a fila — exige `php artisan queue:work` ativo |
| `DISCORD_TIMEOUT` | `5` | Tempo máximo de espera pelo Discord (segundos) |
| `DISCORD_BOT_NAME` | `TROPICAL ROLEPLAY · Pedidos` | Nome exibido nas mensagens |

As URLs **não** ficam no `.env`: são cadastradas no painel e guardadas criptografadas no banco.

## 6. Segurança

- As URLs **nunca** aparecem no navegador (o painel mostra só uma versão mascarada), na API, nos logs do
  painel, nos logs do servidor nem na fila de tarefas (a tarefa recebe só um número).
- Ficam **criptografadas** no banco com a `APP_KEY`. Somente o Dono pode ver, trocar, remover ou testar.
- Só são aceitas URLs oficiais `https://discord.com/api/webhooks/...` — no cadastro **e** na hora do envio.
- Menções (`@everyone`, `@here`, cargos e usuários) são **bloqueadas**: o Discord do jogador aparece clicável,
  mas ninguém é notificado. Nomes de produtos não conseguem criar links nem quebrar a formatação.
- Uma confirmação de pagamento repetida **não gera aviso duplicado**.
- Se o Discord falhar, demorar ou estiver fora do ar, o pedido **é registrado, cancelado ou pago normalmente**;
  o aviso fica como "Falhou", com o motivo, e pode ser reenviado.
