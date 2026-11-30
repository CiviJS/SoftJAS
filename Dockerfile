FROM php:8.3-fpm-alpine AS builder

# 1. Agregamos nodejs y npm a las dependencias de compilación
RUN apk add --no-cache \
    libpng-dev \
    libxml2-dev \
    zip \
    libzip-dev \
    unzip \
    git \
    bash \
    postgresql-dev \
    libjpeg-turbo-dev \
    libwebp-dev \
    nodejs \
    npm

# GD con JPEG y WebP: optimización de fotos de maquinaria (MachineImageService)
# exif: corrige la orientación de fotos de celular. opcache: el .ini de abajo lo configura.
RUN docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install zip pdo pdo_pgsql gd exif opcache

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www


COPY composer.json composer.lock package.json package-lock.json* ./


RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist && npm install


COPY . .


RUN npm run build && composer dump-autoload --optimize --no-dev --classmap-authoritative







FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    nginx \
    supervisor \
    bash \
    libzip \
    libpq \
    libpng \
    libjpeg-turbo \
    libwebp

COPY --from=builder /usr/local/lib/php/extensions /usr/local/lib/php/extensions
COPY --from=builder /usr/local/etc/php/conf.d /usr/local/etc/php/conf.d

WORKDIR /var/www


COPY --from=builder /var/www /var/www

RUN { \
    echo 'opcache.enable=1'; \
    echo 'opcache.memory_consumption=128'; \
    echo 'opcache.interned_strings_buffer=8'; \
    echo 'opcache.max_accelerated_files=4000'; \
    echo 'opcache.revalidate_freq=0'; \
    echo 'opcache.fast_shutdown=1'; \
    echo 'opcache.enable_cli=1'; \
} > /usr/local/etc/php/conf.d/opcache-recommended.ini

# Subida de fotos: el navegador ya las comprime, 8 MB cubre el caso sin compresión
RUN { \
    echo 'upload_max_filesize=8M'; \
    echo 'post_max_size=10M'; \
    echo 'memory_limit=256M'; \
    echo 'expose_php=Off'; \
} > /usr/local/etc/php/conf.d/softjas.ini

RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]