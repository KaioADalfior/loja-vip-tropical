# TROPICAL ROLEPLAY — Loja VIP

Loja VIP do servidor TROPICAL ROLEPLAY (GTA V Roleplay · FiveM), com carrinho, pedidos e pagamento
pagamento pela **InfinitePay** (Pix ou cartão em até 12x). A entrega automática no servidor FiveM ainda não
está integrada. Com a InfinitePay desligada (padrão), a loja funciona em modo demonstrativo.

- **Framework:** Laravel 13 (PHP 8.3+)
- **Banco:** SQLite (desenvolvimento) → MySQL na hospedagem
- **Loja:** Blade + **Livewire 4** (carrinho, catálogo e status do pagamento sem recarregar) + **Tailwind CSS 4**
- **Painel:** Blade + CSS próprio com a mesma paleta (tema claro)
- **Build:** Vite · **Fonte:** Plus Jakarta Sans, auto-hospedada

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

Os demais usuários são criados pelo próprio painel, na aba **Equipe** (só o Dono vê):

- **Dono:** acesso total, inclusive a **Equipe** (criar usuários, trocar senhas, desativar e escolher o que cada um vê).
- **Administrador:** acessa só as áreas que o Dono marcar, uma a uma: Pedidos (com Estornar, Entregas na cidade e Ver CPF à parte),
  Jogadores (com Ajustar saldo e Bloquear à parte), Doações, Produtos, Categorias, Planos VIP, Banners, Cupons,
  Doações e bônus, Webhooks, Configurações e Logs. O menu e o início do painel mostram só o que foi liberado.
- Administradores criados antes da Equipe (pelo terminal) ficam com o acesso de antes: pedidos (com entregas), jogadores, doações,
  produtos, categorias, planos, banners e logs. O Dono pode mudar isso editando o usuário.
- Cada usuário troca a própria senha no ícone de chave, no topo do painel (**Minha senha**).
- Não há exclusão: **desativar** tira o acesso na hora e mantém o histórico nos Logs. Trocar a senha de alguém
  encerra as sessões abertas dele.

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

Tema claro com a paleta da logo: areia, azul-oceano, azul-petróleo e verde-palmeira, na loja e no painel.
Cores, componentes e onde trocar logo e banner: [`docs/IDENTIDADE-VISUAL.md`](docs/IDENTIDADE-VISUAL.md).

## Contas, doações e Tropical Points

- **Login com Discord:** crie um aplicativo no Discord e preencha `DISCORD_CLIENT_ID` e `DISCORD_CLIENT_SECRET`.
  Guia: [`docs/CONTAS-E-CREDITOS.md`](docs/CONTAS-E-CREDITOS.md).
- **Tropical Points (TPP):** o jogador doa em reais inteiros e recebe TPP (R$ 1 = 1 TPP); todos os
  preços da loja são em TPP e podem ter centavos (ex.: 69,90 TPP).
- **Doações (InfinitePay):** desligadas por padrão (`INFINITEPAY_ENABLED=false`): nada é cobrado. Para ligar,
  ative o checkout integrado no app da InfinitePay e preencha `INFINITEPAY_HANDLE`.
  Guia: [`docs/PAGAMENTOS.md`](docs/PAGAMENTOS.md).
- **Cupons de desconto:** Painel → Cupons (somente Dono). O jogador aplica na finalização do pedido.
  Regras em [`docs/CONTAS-E-CREDITOS.md`](docs/CONTAS-E-CREDITOS.md#cupons-de-desconto-painel--cupons).

## Discord

Quatro webhooks, cadastrados em **Painel → Webhooks** (somente o Dono): **Pedido realizado**,
**Pedido cancelado**, **Pedido pago** e **Doações**. CPF e contatos vão mascarados.
As ações do painel ficam apenas em **Painel → Logs**.

Guia completo: [`docs/DISCORD.md`](docs/DISCORD.md).

## Banco de dados

- Primeira vez ou após atualizar o projeto: `php artisan migrate --seed`
- Recriar tudo do zero (apaga os dados): `php artisan migrate:fresh --seed`

Detalhes das tabelas e de como migrar para MySQL: [`docs/BANCO-DE-DADOS.md`](docs/BANCO-DE-DADOS.md).
API pública (somente leitura): [`docs/API.md`](docs/API.md).

## Hospedagem (VPS com Easypanel)

A loja vai para produção como um container Docker (`Dockerfile` + pasta `docker/`): Nginx,
PHP-FPM e o agendador de tarefas juntos, banco SQLite e imagens num volume, HTTPS pelo Easypanel.
A cada deploy o banco é copiado e atualizado sozinho.

Passo a passo: [`docs/HOSPEDAGEM.md`](docs/HOSPEDAGEM.md).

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
