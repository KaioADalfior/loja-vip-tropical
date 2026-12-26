# Loja VIP TROPICAL ROLEPLAY: imagem de produção (Easypanel ou qualquer servidor com Docker).
# Um único container com Nginx + PHP-FPM + agendador de tarefas (supervisord).
#
# Dados que precisam sobreviver aos deploys (banco SQLite, imagens enviadas no painel, logs)
# ficam em /var/www/html/storage: monte um VOLUME nesse caminho. Veja docs/HOSPEDAGEM.md.

ARG PHP_VERSION=8.4
ARG NODE_VERSION=22

# ---------------------------------------------------------------------------
# 1) CSS e JavaScript da loja e do painel (Vite + Tailwind)
# ---------------------------------------------------------------------------
FROM node:${NODE_VERSION}-slim AS assets
WORKDIR /app

COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund

# Só o que o Vite/Tailwind leem (o Tailwind procura classes nas views e componentes).
COPY vite.config.js ./
COPY resources ./resources
COPY app/View ./app/View
COPY app/Livewire ./app/Livewire
RUN npm run build

# ---------------------------------------------------------------------------
# 2) Dependências PHP de produção (sem pacotes de desenvolvimento/testes)
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist \
        --no-scripts --no-autoloader --ignore-platform-reqs

# ---------------------------------------------------------------------------
# 3) Imagem final
# ---------------------------------------------------------------------------
FROM php:${PHP_VERSION}-fpm-alpine AS app

# Padrões seguros de produção. As variáveis do Easypanel substituem estes valores.
# VIEW_COMPILED_PATH: as telas compiladas ficam DENTRO de cada container, e não no volume.
# No volume, durante um deploy, o container antigo podia regravar a versão antiga de uma tela
# (ex.: a finalização sem o campo de cupom) e o novo continuava usando essa cópia velha.
ENV TZ=America/Sao_Paulo \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stack \
    LOG_STACK=daily,stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/var/www/html/storage/database/database.sqlite \
    DB_JOURNAL_MODE=wal \
    DB_SYNCHRONOUS=normal \
    DB_TRANSACTION_MODE=IMMEDIATE \
    VIEW_COMPILED_PATH=/var/www/html/bootstrap/cache/views \
    SESSION_SECURE_COOKIE=true \
    TRUSTED_PROXIES=* \
    DISCORD_QUEUE=false

# Nginx, supervisord, su-exec (roda comandos como www-data) e OPcache. As demais extensões
# que o Laravel usa (pdo_sqlite, mbstring, openssl...) já vêm na imagem oficial do PHP.
# hadolint ignore=DL3018,SC2086
RUN apk add --no-cache nginx supervisor su-exec tzdata \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" opcache \
    && apk del .build-deps \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && rm -rf /tmp/* /var/cache/apk/*

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-tropical.ini"
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-tropical.conf
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
COPY docker/artisan.sh /usr/local/bin/artisan
RUN chmod 755 /usr/local/bin/entrypoint /usr/local/bin/artisan \
    && mkdir -p /tmp/nginx

WORKDIR /var/www/html

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build

# Autoload otimizado, conferência das extensões PHP, pastas e link público das imagens enviadas.
RUN mkdir -p storage/app/public storage/app/private storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs storage/database \
        bootstrap/cache \
    && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --optimize --no-interaction \
    && COMPOSER_ALLOW_SUPERUSER=1 composer check-platform-reqs --no-dev \
    && rm /usr/bin/composer \
    && ln -sfn ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

ENTRYPOINT ["entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
