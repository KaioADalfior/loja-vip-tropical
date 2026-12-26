# Pagamento Pix — Mercado Pago

A loja gera o Pix pela **API de Orders do Mercado Pago** e confirma o pagamento sozinha pelo webhook.

> **Atenção (regra da Cfx.re):** desde 12/01/2026 o contrato de licença da Cfx.re (PLA) indica a Tebex
> como provedor autorizado de monetização de servidores FiveM e proíbe outros provedores. Usar o
> Mercado Pago direto foi uma decisão do dono do servidor, ciente do risco (suspensão do servidor ou da
> conta e remoção da lista em destaque). A integração fica isolada em `app/Services/Payments` e pode ser
> trocada por outro provedor sem mexer no resto da loja.

## Como funciona

1. O jogador finaliza o pedido → a loja cria a cobrança Pix no Mercado Pago (`POST /v1/orders`).
2. A página do pedido mostra **QR Code**, **Pix Copia e Cola**, o valor e o prazo (30 min por padrão).
   Ela consulta a situação a cada poucos segundos e atualiza sozinha quando o pagamento cai.
3. O Mercado Pago chama o **webhook** da loja. A loja:
   - confere a **assinatura** (`x-signature`, HMAC-SHA256 com a chave secreta) — sem ela, responde 401;
   - **consulta o pedido na API** (`GET /v1/orders/{id}`), sem confiar no corpo da notificação;
   - só marca como **pago** se a situação for `processed/accredited`, a referência for do próprio pedido
     e o valor pago for igual ou maior que o total.
4. Pago → aviso **"Pedido pago"** no Discord. Pix vencido → pedido cancelado e aviso **"Pedido cancelado"**.

Redes de segurança, caso o webhook não chegue:
- a página do pedido confere no Mercado Pago no máximo a cada 10 segundos enquanto está aberta;
- o comando `pedidos:expirar-pix` (agendado a cada 5 minutos) confere os Pix vencidos;
- o botão **Conferir no Mercado Pago** no detalhe do pedido, no painel.

Se o Mercado Pago falhar ao gerar o Pix, o pedido **não se perde**: a página mostra o motivo e o botão
**Gerar Pix novamente**.

## Passo a passo de configuração

### 1. Conta e chave Pix
- Conta Mercado Pago (de preferência **conta de vendedor/empresa**).
- Cadastre uma **chave Pix** na conta (o Mercado Pago só gera Pix para contas com chave cadastrada).

### 2. Aplicação e credenciais
1. Acesse **mercadopago.com.br/developers → Suas integrações → Criar aplicação**
   (tipo: pagamentos online / Checkout Transparente).
2. Em **Credenciais**, copie o **Access Token**:
   - **de teste** para testar;
   - **de produção** para receber de verdade (exige ativar as credenciais de produção).

### 3. Webhook
1. Na aplicação: **Webhooks → Configurar notificações**.
2. URL: `https://SEU-DOMINIO/api/webhooks/mercadopago` (aba **Teste** e/ou **Produção**).
3. Evento: **Order (Mercado Pago)**.
4. Salve e copie a **assinatura secreta** gerada.

### 4. `.env` do servidor

```dotenv
MP_ACCESS_TOKEN=APP_USR-...         # Access Token (teste ou produção)
MP_WEBHOOK_SECRET=...               # assinatura secreta do webhook
MP_PIX_EXPIRATION=30                # validade do Pix em minutos (mínimo 30)
```

Depois: `php artisan config:clear`. O topo do painel passa a mostrar **"Pix ativo (Mercado Pago)"** e a
faixa "Versão demonstrativa" some da loja.

### 5. Agendador (expira Pix vencidos)
- Computador: `php artisan schedule:work`
- Hospedagem: cron a cada minuto: `* * * * * cd /caminho/do/projeto && php artisan schedule:run`

## Testar no seu computador

O Mercado Pago só consegue chamar endereços **públicos com HTTPS**. Em `localhost` o webhook não chega,
mas a página do pedido confirma sozinha consultando a API. Para testar o webhook de verdade, use um túnel:

```bash
cloudflared tunnel --url http://localhost:8000
# ou: ngrok http 8000
```

e cadastre `https://ENDERECO-DO-TUNEL/api/webhooks/mercadopago` na aba **Teste** do webhook.

Com o **Access Token de teste**, siga o guia oficial "Realizar uma compra teste com Pix" do Mercado Pago
(usuários de teste). Nenhum dinheiro real é movimentado.

Para simular só a confirmação (sem Mercado Pago, bloqueado em produção):
`php artisan pedidos:simular-pagamento DTR-XXXXXX`

## Segurança

- Access Token e chave secreta ficam **só no `.env`**; nunca vão para o navegador, a API ou os logs.
- Webhook sem assinatura válida → 401. Sem `MP_WEBHOOK_SECRET` configurado, **nenhum** webhook é aceito.
- Valor, referência e situação são sempre conferidos **na API** do Mercado Pago.
- Confirmação repetida não gera aviso duplicado (trava no banco).
- Cancelar um pedido no painel também cancela o Pix no Mercado Pago (não pode mais ser pago).
- Pagamento que chegar para um pedido já cancelado fica registrado em **Logs** ("Pix pago para o pedido
  cancelado") para a equipe liberar os itens ou estornar.
- Para gerar o Pix, nome, e-mail e CPF do jogador são enviados ao Mercado Pago (informado na política de
  privacidade). O e-mail passou a ser obrigatório no pedido.

## Antes de abrir as vendas

- Publicar os **termos de uso completos**, com a política de reembolso (consulte um profissional sobre
  as regras do Código de Defesa do Consumidor para produtos digitais).
- Trocar para as **credenciais de produção** e cadastrar o webhook na aba **Produção**.
