#!/bin/sh
# Prepara a loja a cada deploy/reinício e depois inicia o supervisord (Nginx + PHP-FPM + agendador).
#   1. confere as variáveis obrigatórias
#   2. cria as pastas do volume (no primeiro deploy ele chega vazio)
#   3. faz uma cópia do banco antes de atualizar a estrutura (guarda as 10 últimas)
#   4. atualiza o banco (migrations) e gera os caches do Laravel
set -eu
cd /var/www/html

as_app() { su-exec www-data "$@"; }

if [ -z "${APP_KEY:-}" ]; then
    echo "ERRO: a variável APP_KEY está vazia. Gere uma com 'php artisan key:generate --show' no seu computador e coloque nas variáveis do Easypanel." >&2
    exit 1
fi
case "${APP_URL:-}" in
    https://*) ;;
    *) echo "AVISO: APP_URL deveria ser o endereço com https (ex.: https://tropicalrp.daksolucoes.com.br)." >&2 ;;
esac

mkdir -p /tmp/nginx bootstrap/cache/views
mkdir -p storage/app/public storage/app/private storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs storage/database
chown -R www-data:www-data storage bootstrap/cache

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/html/storage/database/database.sqlite}"
    DB_DIR="$(dirname "$DB_FILE")"
    BACKUP_DIR="$DB_DIR/backups"
    mkdir -p "$BACKUP_DIR"
    chown www-data:www-data "$DB_DIR" "$BACKUP_DIR"

    if [ -s "$DB_FILE" ]; then
        BACKUP="$BACKUP_DIR/database-$(date +%Y%m%d-%H%M%S).sqlite"
        # VACUUM INTO gera uma cópia consistente mesmo com a loja antiga ainda rodando.
        if as_app php -r '$db = new PDO("sqlite:" . $argv[1]); $db->exec("VACUUM INTO " . $db->quote($argv[2]));' "$DB_FILE" "$BACKUP"; then
            echo "Cópia do banco criada: $BACKUP"
            ls -1t "$BACKUP_DIR"/database-*.sqlite 2>/dev/null | tail -n +11 | xargs -r rm -f
        else
            echo "AVISO: não foi possível copiar o banco antes de atualizar." >&2
        fi
    else
        as_app touch "$DB_FILE"
    fi
fi

as_app php artisan migrate --force --no-interaction
as_app php artisan optimize --no-interaction

exec "$@"
