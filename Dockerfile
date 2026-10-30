# syntax=docker/dockerfile:1

# Imagem única do Holocron. O mesmo build atende o app web, o worker de fila
# e o Reverb; muda só o comando de cada serviço no EasyPanel.

# 1. Dependências PHP (sem pacotes de desenvolvimento)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
# Cache de pacotes gerado fora da imagem pode citar pacotes de desenvolvimento.
RUN rm -f bootstrap/cache/*.php \
    && composer dump-autoload --no-dev --optimize --no-scripts

# 2. Front-end (Vite + Tailwind). O CSS lê views de dentro do vendor.
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY --from=vendor /app /app
RUN npm run build

# 3. Imagem final: PHP 8.3 + Nginx, rodando como www-data na porta 8080
FROM serversideup/php:8.3-fpm-nginx AS app

USER root
RUN install-php-extensions intl bcmath
USER www-data

ENV PHP_OPCACHE_ENABLE=1

WORKDIR /var/www/html
COPY --chown=www-data:www-data --from=vendor /app /var/www/html
COPY --chown=www-data:www-data --from=assets /app/public/build /var/www/html/public/build

RUN php artisan package:discover --ansi
