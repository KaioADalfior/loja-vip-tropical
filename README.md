# TROPICAL ROLEPLAY — Loja VIP

Loja VIP do servidor TROPICAL ROLEPLAY (GTA V Roleplay · FiveM), com carrinho, pedidos e pagamento
**Pix pelo Mercado Pago**. A entrega automática no servidor FiveM ainda não está integrada.
Sem as credenciais do Mercado Pago, a loja funciona em modo demonstrativo.

- **Framework:** Laravel 13 (PHP 8.3+)
- **Banco:** SQLite (desenvolvimento) → MySQL na hospedagem
- **Frontend:** Blade + CSS próprio (design tokens) + JavaScript puro, compilados pelo Vite
- **Fontes:** Poppins e Anton, auto-hospedadas

## Requisitos

| Ferramenta | Versão | Observação |
|---|---|---|
| PHP | 8.3 ou superior | No Windows, o jeito mais fácil é o [Laravel Herd](https://herd.laravel.com/windows) |
| Composer | 2.x | Já vem com o Herd |
| Node.js | 20 LTS ou superior | [nodejs.org](https://nodejs.org) |

Confira no terminal:

```bash
php -v
composer -V
node -v
```

## Instalação (primeira vez)

Abra o terminal **dentro da pasta do projeto** e rode:

```bash
composer setup
```

Esse comando instala as dependências PHP, cria o `.env` a partir do `.env.example`,
gera a chave da aplicação, cria o banco SQLite, instala as dependências do Node e
compila os arquivos visuais.

## Rodando em desenvolvimento

```bash
composer dev
```

Acesse **http://localhost:8000**.

Alternativa em dois terminais:

```bash
php artisan serve      # terminal 1
npm run dev            # terminal 2 (recarrega CSS/JS automaticamente)
```

## Painel administrativo

Endereço: **http://localhost:8000/painel** (configurável em `ADMIN_PATH` no `.env`).

Crie o primeiro administrador pelo terminal (ele será o **Dono**):

```bash
php artisan admin:create
```

| Comando | O que faz |
|---|---|
| `php artisan admin:create` | Cria um administrador (o primeiro vira Dono). Use `--owner` para criar outro Dono |
| `php artisan admin:password email@exemplo.com` | Redefine a senha e encerra as sessões abertas |

Papéis:

- **Dono:** acesso total, inclusive **Webhooks** e **Configurações** (nome, logo, Discord, e-mail, desconto VIP).
- **Administrador:** pedidos, produtos, categorias, planos, banners e logs.

Segurança do login: senha com hash bcrypt, bloqueio por 5 minutos após 5 tentativas incorretas,
mensagem genérica de erro, sessão renovada a cada login e páginas do painel sem cache e fora do Google.

Auditoria de segurança completa e checklist de produção: [`docs/SEGURANCA.md`](docs/SEGURANCA.md).

Imagens enviadas pelo painel ficam em `storage/app/public` e são servidas por `/storage`
(criado com `php artisan storage:link`, já incluso no `composer setup`).

## Pedidos

O jogador adiciona produtos ao carrinho e finaliza informando nome completo, CPF e ID do Discord
(ID do personagem, e-mail e WhatsApp são opcionais). O pedido fica **"Aguardando pagamento"** e aparece em
**Painel → Pedidos**. Guia completo: [`docs/PEDIDOS.md`](docs/PEDIDOS.md).

## Identidade visual

Tema tropical inspirado no GTA V, só na loja pública (o painel mantém o visual original).
Detalhes, paleta e onde trocar logo e banner: [`docs/IDENTIDADE-VISUAL.md`](docs/IDENTIDADE-VISUAL.md).

## Pagamento Pix

Configure `MP_ACCESS_TOKEN` e `MP_WEBHOOK_SECRET` no `.env` e o webhook no painel do Mercado Pago.
Guia completo: [`docs/PAGAMENTOS.md`](docs/PAGAMENTOS.md).

## Discord

Três webhooks, cadastrados em **Painel → Webhooks** (somente o Dono): **Pedido realizado**,
**Pedido cancelado** e **Pedido pago**. CPF e contatos vão mascarados.
As ações do painel ficam apenas em **Painel → Logs**.

Guia completo: [`docs/DISCORD.md`](docs/DISCORD.md).

## Banco de dados

- Primeira vez ou após atualizar o projeto: `php artisan migrate --seed`
- Recriar tudo do zero (apaga os dados): `php artisan migrate:fresh --seed`

Detalhes das tabelas e de como migrar para MySQL: [`docs/BANCO-DE-DADOS.md`](docs/BANCO-DE-DADOS.md).
API pública (somente leitura): [`docs/API.md`](docs/API.md).

## Testes

```bash
php artisan test
```

## Estrutura principal

```
app/
  Http/Controllers/Store/     Páginas da loja pública
  Services/Settings/          Configurações públicas da loja (StoreSettings)
  View/Components/Icon.php    Componente de ícones SVG <x-icon>
config/store.php              Nome, logo, Discord, frase do banner, e-mail
resources/
  css/base/                   Fontes, tokens, reset, utilitários
  css/components/             Botões, títulos de seção, placeholders
  css/store/                  Header, menu mobile, hero, seções, footer
  js/store.js                 Header, menu mobile, animações de revelação
  icons/                      Ícones (Lucide — ISC; Discord e Pix — Simple Icons, CC0)
  views/components/           Layout, header, footer e componentes de UI
  views/store/                Páginas: início, produtos, VIP, informações
routes/web.php                Rotas da loja pública
public/images/brand/          Logo e ícones do site
```

## Variáveis de ambiente da loja

| Variável | Descrição |
|---|---|
| `STORE_NAME` | Nome exibido na loja |
| `STORE_DISCORD_URL` | Link de convite do Discord |
| `STORE_CONTACT_EMAIL` | E-mail de contato exibido no rodapé (exigido pelas regras da Cfx.re) |
| `DISCORD_LOGS_ENABLED` | Liga/desliga os avisos de pedido no Discord |

Os três webhooks são cadastrados no Painel Administrativo e armazenados criptografados no banco de dados.

## Aviso legal

TROPICAL ROLEPLAY é um servidor independente e não é afiliado, aprovado, patrocinado ou
endossado pela Rockstar Games ou pela Take-Two Interactive.
