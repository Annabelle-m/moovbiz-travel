# Production image, built and run by Vercel (see docs/DOCUMENTATION.md)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative --ignore-platform-reqs \
    && touch .env \
    && composer dump-env prod --empty

FROM dunglas/frankenphp:1-php8.4-bookworm
RUN docker-php-ext-install pdo_mysql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
WORKDIR /app
COPY --from=vendor /app ./
ENV APP_ENV=prod APP_DEBUG=0 PORT=80
# The real variables come from the host when the container runs; the cache only needs them to exist.
RUN export APP_SECRET=build DATABASE_URL='mysql://build@localhost/build?serverVersion=8.0' MAILER_DSN=null://null MESSENGER_TRANSPORT_DSN=doctrine://default \
    && php bin/console assets:install public \
    && php bin/console importmap:install \
    && php bin/console asset-map:compile \
    && php bin/console cache:warmup

CMD ["frankenphp", "run", "--config", "/app/Caddyfile"]
