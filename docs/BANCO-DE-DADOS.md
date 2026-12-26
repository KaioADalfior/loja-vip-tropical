# Banco de dados — TROPICAL ROLEPLAY Loja VIP

- **Desenvolvimento:** SQLite (`database/database.sqlite`).
- **Hospedagem:** MySQL 5.7.8+ ou MariaDB 10.2.7+ (necessário suporte a colunas `JSON`).

As migrations são as mesmas para os dois bancos: nada é específico de SQLite.

## Comandos

| Comando | O que faz |
|---|---|
| `php artisan migrate` | Cria/atualiza as tabelas |
| `php artisan db:seed` | Insere configurações, banner e conteúdo **demonstrativo** que ainda não existe. Pode rodar várias vezes: não duplica e **não sobrescreve** o que foi editado no painel |
| `php artisan migrate:fresh --seed` | **Apaga tudo** e recria do zero (apenas em desenvolvimento) |

## Trocar SQLite por MySQL (phpMyAdmin)

1. No phpMyAdmin, crie um banco (ex.: `tropical_loja`) com collation `utf8mb4_unicode_ci` e um usuário com acesso a ele.
2. No `.env` do servidor:

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=tropical_loja
   DB_USERNAME=seu_usuario
   DB_PASSWORD=sua_senha
   ```

3. Rode `php artisan migrate --seed --force`.

## Tabelas

| Tabela | Conteúdo | Observações |
|---|---|---|
| `categories` | Categorias e subcategorias da loja | `parent_id` aponta para a categoria principal (um nível: Carros → Carros Importados) |
| `products` | Produtos | Preço em centavos (`price_cents`) e preço original opcional (`compare_price_cents`, exibido riscado com o selo de desconto). `search_index` é gerado automaticamente para a busca sem acentos. `external_ref` reservado para Tebex |
| `vip_plans` | Planos VIP (Prata, Ouro, Diamante) | `tier`: `silver`, `gold`, `diamond` |
| `vip_comparison_rows` | Linhas da tabela comparativa | `values` = `{"prata": true, "ouro": "Nível 2", ...}` |
| `vip_faqs` | Perguntas frequentes da página VIP | |
| `vip_highlights` | Vantagens exibidas na página inicial | |
| `banners` | Banner principal da home | O primeiro ativo (por `sort_order`) é exibido |
| `settings` | Configurações públicas (chave/valor) | Nome, logo, link do Discord, e-mail, frases, desconto trimestral. **Nunca guardar segredos aqui** |
| `admins` | Administradores do painel | Separada de `users` (reservada para jogadores no futuro). Senha com hash |
| `audit_logs` | Registro de ações administrativas | Exibido em Painel → Logs (não vai ao Discord) |
| `customers` | Jogadores (login com Discord) | `discord_id` (único), nome/avatar do Discord, `balance_cents` (saldo de créditos), `is_blocked`. **CPF, e-mail e telefone criptografados** |
| `wallet_transactions` | Extrato de créditos (nunca editado nem apagado) | `type` (`topup`, `bonus`, `purchase`, `refund`, `adjustment`), `amount_cents` (+/−), `balance_after_cents`, ligação com recarga, pedido ou administrador |
| `topups` | Recargas pela InfinitePay | `code` (REC-XXXXXX), `amount_cents`, `bonus_cents`, `status` (`pending`, `paid`, `canceled`), dados do pagamento e do aviso no Discord |
| `orders` | Pedidos dos jogadores | `code` (DTR-XXXXXX), `customer_id`, `status` (`pending_payment`, `paid`, `canceled`, `refunded`). **CPF, e-mail e telefone criptografados** com a `APP_KEY`. Pagamento: `payment_provider` (`creditos`), `payment_ref` (nº do lançamento no extrato), `paid_at`. Cupom: `subtotal_cents` (antes do desconto), `discount_cents`, `coupon_id` e cópias de `coupon_code` e `coupon_percent`; `total_cents` é o valor pago. As colunas `payment_url`, `payment_expires_at`, `payment_nsu`, `payment_method`, `payment_receipt_url` e `payment_error` ficaram de uma versão anterior e não são mais usadas nos pedidos |
| `coupons` | Cupons de desconto | `code` (único, maiúsculas), `percent` (1–100), `is_active`, `starts_at`/`expires_at`, `max_uses`, `max_uses_per_customer`, `min_order_cents`. Os usos são contados pelos pedidos pagos que usaram o cupom |
| `order_items` | Itens de cada pedido | Cópia de nome, categoria e preço no momento da compra |
| `order_notifications` | Avisos enviados ao Discord | Um por pedido e evento (`placed`, `canceled`, `paid`), com situação e motivo de falha |
| `discord_webhooks` | Os três webhooks | `event` + `url` **criptografada** com a `APP_KEY`; nunca sai na API/HTML |
| `users`, `sessions`, `cache`, `jobs` | Padrão do Laravel | `sessions` guarda as sessões do painel |

## Relacionamentos

```
categories 1 ──── N categories      (subcategorias; excluir principal com subcategorias é bloqueado)
categories 1 ──── N products        (excluir categoria com produtos é bloqueado)
admins     1 ──── N audit_logs      (excluir admin mantém os logs, com admin_id = null)
```

## ⚠️ Atenção com a APP_KEY

Os webhooks das categorias são criptografados com a `APP_KEY` do `.env`.
**Se a `APP_KEY` for trocada, os webhooks salvos não poderão mais ser lidos** e precisarão ser cadastrados novamente no painel.
Faça backup do `.env` junto com o banco.

## Regras de exibição na loja

- Produtos aparecem apenas se `products.is_active = true` **e** a categoria (e a categoria principal, se for subcategoria) estiver ativa.
- Filtrar por uma categoria principal inclui os produtos de todas as suas subcategorias.
- Webhook usado nos logs: o da própria categoria → o da categoria principal → o geral do `.env`.
- A contagem de itens por categoria considera somente produtos ativos.
- Planos VIP aparecem se `vip_plans.is_active = true`.
