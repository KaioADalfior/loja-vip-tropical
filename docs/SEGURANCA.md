# Segurança — TROPICAL ROLEPLAY Loja VIP

Resultado da auditoria da **Etapa 9** e do que precisa ser mantido em produção.
Os itens marcados com 🔧 foram corrigidos nesta etapa.

## 1. Autenticação do painel

| Item | Situação |
|---|---|
| Senhas com hash bcrypt (12 rodadas) e política mínima (10 caracteres, maiúscula, minúscula e número) | OK |
| Mensagem de erro genérica e tempo de resposta igual para e-mail existente ou não | OK |
| Bloqueio de 5 minutos após 5 erros no mesmo e-mail + IP | OK |
| 🔧 Bloqueio de 5 minutos após **20 erros do mesmo IP**, somando todos os e-mails (evita testar uma senha em muitas contas) | Corrigido |
| Sessão renovada a cada login; logout invalida a sessão e o token | OK |
| Administrador desativado perde o acesso na próxima página | OK |
| Senha trocada (na Equipe, em Minha senha ou pelo terminal) encerra as outras sessões daquele usuário | OK |
| `admin:password` encerra todas as sessões abertas | OK |
| Painel sem cache, fora do Google (`noindex`) e sem poder ser embutido em outro site | OK |
| Cadastro de usuários pela web só na aba **Equipe**, só para o Dono (não pode ser delegada) | OK |
| O Dono não consegue se rebaixar nem se desativar, e a loja sempre fica com pelo menos um Dono ativo | OK |

## 2. Permissões

O Dono acessa tudo. Cada Administrador acessa só as áreas marcadas na aba **Equipe**; cada rota do painel
exige a permissão da sua área (gate `area.<chave>`), não basta esconder o menu.

| Área (chave) | Dono | Administrador |
|---|---|---|
| Pedidos (`orders`), Jogadores (`customers`), Doações (`topups`) | ✔ | se marcado |
| Estornar (`orders.refund`), Entregas na cidade (`orders.deliveries`), Ver CPF (`orders.cpf`), Ajustar saldo (`customers.balance`), Bloquear (`customers.block`) | ✔ | se marcado **e** com a área principal |
| Produtos, Categorias, Planos VIP, Banners, Logs | ✔ | se marcado |
| Cupons, Doações e bônus, Webhooks, Configurações | ✔ | se marcado |
| Equipe (usuários e permissões) | ✔ | ✘ nunca |
| Marcar pedido como pago | ✘ (apenas a integração de pagamento) | ✘ |

Administradores antigos (sem áreas salvas) mantêm o acesso de antes: pedidos (com entregas), jogadores, doações, produtos,
categorias, planos, banners e logs.

🔧 Os formulários protegidos recusam quem não tem a área **antes** de validar os campos.
Um teste automático percorre **todas** as rotas do painel e confirma que nenhuma abre sem login.

## 3. API pública (`/api/v1`)

- Somente leitura e limitada a 60 requisições por minuto por IP.
- Não expõe IDs internos, datas, índices de busca, webhooks, administradores, pedidos ou produtos inativos.

## 4. Exposição de dados

| Item | Situação |
|---|---|
| CPF, e-mail e WhatsApp criptografados no banco; mascarados no Discord e na página do pedido | OK |
| Página do pedido só abre na sessão de quem fez o pedido | OK |
| 🔧 **Sessão sempre criptografada.** Quando o formulário volta com erro, os dados digitados (inclusive o CPF) ficam temporariamente na sessão. Antes iam em texto puro para a tabela `sessions` | Corrigido |
| 🔧 Páginas de erro próprias (403, 404, 419, 429, 500, 503) em português, sem detalhes internos | Corrigido |
| `.env`, `vendor`, `composer.json` e demais arquivos fora de `public/` não são acessíveis | OK |
| 🔧 Aviso no Dashboard (para o Dono) se a produção estiver com `APP_DEBUG=true`, sem HTTPS ou com cookie de sessão sem `secure` | Corrigido |

## 5. Ataques comuns

| Ataque | Proteção |
|---|---|
| XSS (código em nomes, descrições, formulários) | Tudo é escapado pelo Blade. A descrição em Markdown remove HTML, links `javascript:`/`data:` e 🔧 imagens externas (que poderiam rastrear visitantes) |
| 🔧 XSS / injeção de scripts de terceiros | **Content-Security-Policy**: só scripts do próprio site, scripts inline apenas com *nonce* que muda a cada página |
| 🔧 Clickjacking, "sniffing" de tipo, vazamento de URL | `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy` em todas as páginas; `Strict-Transport-Security` em HTTPS |
| CSRF (formulário falso em outro site) | Token em todos os formulários (resposta 419 sem token) |
| SQL injection | Consultas parametrizadas (Eloquent); busca com `%`/`_` não lista tudo |
| Preço adulterado no navegador | Carrinho guarda só o produto e a quantidade; preço vem sempre do banco |
| 🔧 Robôs enviando pedidos | Limite por IP (10 a cada 10 min, 20 por dia) + campo invisível que só robôs preenchem |
| 🔧 Cabeçalho `Host` falso (links envenenados) | Fora do ambiente local, só o domínio do `APP_URL` é aceito (resposta 400) |
| Upload malicioso | Só JPG/PNG/WEBP verificados pelo conteúdo, tamanho e dimensões limitados, nome aleatório, SVG recusado. 🔧 A pasta de uploads bloqueia a execução de PHP (`storage/app/public/.htaccess`) |

## 6. Contas e créditos

- Login somente com o Discord (OAuth2 com `state` de uso único; sessão renovada ao entrar; Client Secret só no `.env`).
- Saldo muda só pela carteira: linha do jogador travada, lançamento no extrato e saldo na mesma transação;
  saldo nunca negativo; extrato não pode ser editado nem apagado. Ajustes manuais: só o Dono, com motivo e log.
- Jogador bloqueado perde o acesso na hora. Detalhes em `docs/CONTAS-E-CREDITOS.md`.

## 6.1 Pagamento das recargas (InfinitePay)

- A loja não recebe dados de cartão: o jogador paga na página da InfinitePay.
- A InfinitePay não assina os avisos: cada recarga tem endereços de volta e de aviso assinados (HMAC com a
  `APP_KEY`) e todo pagamento é **conferido na API** (`/payment_check`) antes de virar crédito.
- Valor menor que o total não confirma; o botão de pagar só aceita links da InfinitePay.
- Chave de API (opcional) só no `.env`. Detalhes em `docs/PAGAMENTOS.md`.

## 7. Webhooks do Discord

- Cadastrados só pelo Dono, criptografados no banco, exibidos mascarados, nunca enviados ao navegador, à API,
  aos logs ou à fila.
- Só URLs oficiais `https://discord.com/api/webhooks/...`, conferidas no cadastro e no envio.
- Menções (`@everyone`, cargos) bloqueadas; nomes de produtos não criam links nem quebram a formatação.
- Falha do Discord nunca impede pedidos; o botão de teste é limitado a 5 por minuto.

## 8. Dependências

- `npm audit`: nenhuma vulnerabilidade conhecida.
- PHP: rode `composer audit` no seu computador (o registro de pacotes PHP não é acessível do ambiente de
  desenvolvimento usado nesta etapa).

## 9. Checklist de produção (passo a passo da VPS em docs/HOSPEDAGEM.md)

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://seu-dominio.com.br
SESSION_SECURE_COOKIE=true
INFINITEPAY_ENABLED=false     # true somente quando for começar a cobrar
INFINITEPAY_HANDLE=...        # InfiniteTag, sem o "$"
DISCORD_CLIENT_ID=...         # login dos jogadores
DISCORD_CLIENT_SECRET=...
# TRUSTED_PROXIES=*        # atrás de proxy (já vem na imagem Docker do Easypanel)
```

- Apontar o domínio para a pasta **`public/`** (nunca para a raiz do projeto). Na imagem Docker isso já está feito, e só o `index.php` é executado.
- HTTPS obrigatório.
- **Guardar a `APP_KEY` em local seguro:** sem ela, CPFs, contatos e webhooks não podem mais ser lidos.
- Não deixar o arquivo `public/hot` no servidor (só existe durante `npm run dev`).
- Rodar `composer audit` e `npm audit` a cada atualização.

## 10. Recomendações para o futuro

- **Retenção de dados (LGPD):** definir por quanto tempo guardar pedidos cancelados ou não pagos e anonimizar
  CPF/contatos depois desse prazo.
- **Autenticação em duas etapas** para o Dono quando o pagamento estiver ativo.
