#!/bin/sh
# Atalho para o console do Easypanel: "artisan admin:create --owner".
# Roda o comando como www-data (o mesmo usuário da loja) para o banco e os arquivos
# criados continuarem graváveis pela loja.
cd /var/www/html
if [ "$(id -u)" = "0" ]; then
    exec su-exec www-data php artisan "$@"
fi
exec php artisan "$@"
