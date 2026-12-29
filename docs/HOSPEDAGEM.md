# Hospedagem na VPS (Easypanel)

A loja roda num único container Docker com Nginx, PHP-FPM e o agendador de tarefas. O Easypanel
cuida do domínio e do certificado HTTPS (Let's Encrypt) sozinho.

Endereço: **https://tropicalrp.daksolucoes.com.br**

## O que fica onde

| Item | Onde |
|---|---|
| Código, CSS/JS, dependências | Dentro da imagem (refeita a cada deploy) |
| Banco SQLite, imagens enviadas no painel, logs, cópias do banco | Volume em `/var/www/html/storage` (sobrevive aos deploys) |
| Segredos (APP_KEY, Discord, InfinitePay) | Variáveis de ambiente do Easypanel (nunca no GitHub) |

Arquivos do deploy: `Dockerfile`, `.dockerignore` e a pasta `docker/` (nginx, php, supervisord e
o script de inicialização).

## 1. DNS do subdomínio

No painel da hospedagem onde fica o DNS de `daksolucoes.com.br`, crie um registro:

| Tipo | Nome | Valor |
|---|---|---|
| A | `tropicalrp` | IP da VPS (o mesmo usado pelos outros sites do Easypanel) |

Pode levar de alguns minutos a algumas horas para propagar.

## 2. Gerar a APP_KEY (no seu computador)

```
php artisan key:generate --show
```

Copie o valor (`base64:...`). Ele é a chave que criptografa CPF, e-mail e webhooks no banco:
**guarde em local seguro e nunca troque** depois que a loja estiver no ar.

## 3. Criar o serviço no Easypanel

1. Abra o projeto (ou **Create Project**, ex.: `tropical`) → **+ Service** → **App**. Nome: `loja`.
2. **Source**:
   - Repositório privado: **GitHub** (configure o token em Settings → GitHub), escolha
     `KaioADalfior/loja-vip-tropical`, branch `main`, path `/`.
   - Repositório público: **Git**, URL `https://github.com/KaioADalfior/loja-vip-tropical.git`, branch `main`.
3. **Build**: **Dockerfile** (arquivo `Dockerfile`).
4. **Environment**: cole as variáveis abaixo, com os seus valores.
5. **Mounts** → **Add Volume Mount**: nome `storage`, mount path `/var/www/html/storage`.
6. **Domains** → **Add Domain**: host `tropicalrp.daksolucoes.com.br`, HTTPS ligado, path `/`, porta `80`.
7. **Deploy**. O primeiro build leva alguns minutos. Acompanhe em **Logs**.

### Variáveis de ambiente

```
APP_KEY=base64:COLE_A_CHAVE_GERADA
APP_URL=https://tropicalrp.daksolucoes.com.br

ADMIN_PATH=painel

DISCORD_CLIENT_ID=
DISCORD_CLIENT_SECRET=

INFINITEPAY_ENABLED=true
INFINITEPAY_HANDLE=kaio-andriao
```

Já vêm prontos na imagem (só mude se souber o porquê): `APP_ENV=production`, `APP_DEBUG=false`,
banco SQLite no volume (modo WAL), `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES=*` (o Traefik do
Easypanel), logs em arquivo diário e no painel de logs do Easypanel.

`ADMIN_PATH` é o endereço do painel (`/painel`). Trocar por algo menos óbvio (ex.: `gestao-tropical`)
dificulta varreduras automáticas.

Depois de mudar qualquer variável, clique em **Deploy** de novo para aplicar.

## 4. Criar o administrador

No serviço `loja` → **Console** (shell `sh`):

```
artisan admin:create --owner
```

Use o comando `artisan` (sem `php` na frente): ele roda como o usuário da loja e evita arquivos do
banco com dono errado.

Só o primeiro (Dono) precisa do console. Os outros usuários são criados no próprio painel, na aba
**Equipe**, onde o Dono escolhe as áreas que cada um acessa.

Outros comandos úteis no console:

```
artisan admin:password email@exemplo.com     # redefinir senha
artisan pedidos:conferir-pagamentos           # conferir recargas pendentes agora
artisan about                                 # resumo da configuração
```

## 5. Discord e InfinitePay

- **Discord Developer Portal** → seu aplicativo → **OAuth2** → **Redirects**: adicione
  `https://tropicalrp.daksolucoes.com.br/entrar/discord/retorno` (pode manter o endereço local).
- **Painel → Webhooks**: cadastre de novo os webhooks do Discord (o banco da VPS começa vazio).
- **Painel → Créditos e bônus**: confira pacotes, mínimo e bônus.
- **InfinitePay**: com `APP_URL` em https, os avisos automáticos de pagamento já funcionam.
  Deixe `INFINITEPAY_PUBLIC_URL` vazio. No app, "Habilitar Checkout Integrado" ligado e nada
  cadastrado na aba Webhooks.

## 6. Conferir

1. Abra a loja e o painel pelo domínio (cadeado de HTTPS no navegador).
2. Painel → início: não deve aparecer aviso de configuração.
3. Entre com o Discord na loja.
4. Faça uma recarga de R$ 1,00 (baixe o mínimo em Créditos e bônus) e confira o saldo, Painel →
   Recargas e a mensagem no Discord. Depois volte o mínimo.

## Atualizar a loja

1. No computador: `git add -A`, `git commit -m "..."`, `git push`.
2. No Easypanel: **Deploy** (ou ligue o **Auto Deploy** do GitHub para publicar a cada push).

A cada deploy/reinício o container, antes de abrir para os jogadores:

1. cria uma cópia do banco em `storage/database/backups/` (guarda as 10 últimas);
2. atualiza o banco (`migrate --force`);
3. gera os caches do Laravel (configuração, rotas, views).

## Cópias de segurança

As cópias automáticas ficam no próprio volume. Para ter uma cópia fora da VPS, baixe de vez em
quando a pasta do volume (`/etc/easypanel/projects/<projeto>/loja/volumes/storage/` no servidor),
que contém o banco (`database/`) e as imagens enviadas (`app/public/`).

Para voltar uma cópia: pare o serviço, substitua `database/database.sqlite` pelo arquivo da pasta
`backups/` (apague também `database.sqlite-wal` e `database.sqlite-shm`) e faça **Deploy**.

## Problemas comuns

| Sintoma | Causa provável |
|---|---|
| Log: `ERRO: a variável APP_KEY está vazia` | Falta `APP_KEY` nas variáveis |
| Página "400 Bad Request" | Acessou por um endereço diferente do `APP_URL` (ex.: o domínio `*.easypanel.host`) |
| Login do painel volta para a tela de login | Acesso sem HTTPS (cookie seguro) ou `APP_URL` errado |
| "Endereço de redirecionamento inválido" no Discord | Falta cadastrar o endereço do passo 5 no Discord |
| 502 / serviço reiniciando | Veja **Logs**: erro de migração ou de variável |
| Imagens enviadas sumiram após o deploy | Volume não montado em `/var/www/html/storage` |
| Depois do deploy, uma tela continua na versão antiga | Corrigido: as telas compiladas agora ficam dentro de cada container (`VIEW_COMPILED_PATH`). Se acontecer, clique em **Restart** no serviço |

## Testar a imagem no computador (opcional, precisa de Docker)

```
docker build -t loja-tropical .
docker run --rm -p 8080:80 -e APP_KEY=base64:... -e APP_URL=http://localhost:8080 \
  -e SESSION_SECURE_COOKIE=false -v loja-storage:/var/www/html/storage loja-tropical
```
