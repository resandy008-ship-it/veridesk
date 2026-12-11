# One container for the whole demo: the web app, the agent worker and the demo registrar.
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build

FROM php:8.3-cli-bookworm
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip ca-certificates && rm -rf /var/lib/apt/lists/* \
 && install-php-extensions intl zip bcmath gd \
 && printf "upload_max_filesize=10M\npost_max_size=12M\nmemory_limit=256M\n" > /usr/local/etc/php/conf.d/veridesk.ini

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress
COPY . .
COPY --from=assets /app/public/build public/build
RUN composer dump-autoload --optimize --no-dev \
 && php artisan filament:assets \
 && mkdir -p registrar-api/storage storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
 && chmod +x docker/start.sh

ENV PORT=10000
EXPOSE 10000
CMD ["sh", "docker/start.sh"]
