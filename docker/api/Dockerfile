# API Laravel sobre php-fpm. El código se copia en la imagen (no se monta): así no
# hay conflictos de permisos entre el usuario del equipo y el del contenedor.

FROM composer:2.8 AS dependencias
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
# Incluye las dependencias de desarrollo para poder correr las pruebas dentro del contenedor
RUN composer install --no-interaction --no-progress --no-scripts --prefer-dist --ignore-platform-reqs
COPY backend/ .
RUN composer dump-autoload --optimize --no-scripts

FROM php:8.4-fpm-alpine

RUN apk add --no-cache icu-libs libpq libzip \
    && apk add --no-cache --virtual .compilacion $PHPIZE_DEPS icu-dev libpq-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" intl pdo_pgsql zip opcache \
    && apk del .compilacion

COPY docker/api/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/api/www.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/api/iniciar.sh /usr/local/bin/iniciar

WORKDIR /var/www/html
COPY --from=dependencias --chown=www-data:www-data /app /var/www/html

# .env vacío: la configuración llega por variables de entorno del contenedor, que
# tienen prioridad; el archivo existe solo para las herramientas que lo leen.
RUN : > .env \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache \
    && chmod +x /usr/local/bin/iniciar

USER www-data
EXPOSE 9000
ENTRYPOINT ["iniciar"]
CMD ["php-fpm"]
