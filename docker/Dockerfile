FROM php:8.2.37-apache

ARG NOMEN_VERSION=1.20.2
ARG NOMEN_URL=https://dl.caellab.com/file/nomen/nomen-${NOMEN_VERSION}.zip
ARG NOMEN_SHA256=

ENV NOMEN_DATA=/var/lib/nomen

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        ca-certificates curl unzip libzip-dev \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev libonig-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp; \
    docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring gd zip; \
    a2enmod rewrite; \
    rm -rf /var/lib/apt/lists/* /var/www/html/*

RUN set -eux; \
    curl -fsSL -o /tmp/nomen.zip "$NOMEN_URL"; \
    if [ -n "$NOMEN_SHA256" ]; then echo "${NOMEN_SHA256}  /tmp/nomen.zip" | sha256sum -c -; fi; \
    unzip -q /tmp/nomen.zip -d /var/www/html; \
    rm /tmp/nomen.zip; \
    mkdir -p /var/lib/nomen/uploads/logos; \
    chown -R www-data:www-data /var/www/html /var/lib/nomen

COPY 000-default.conf /etc/apache2/sites-available/000-default.conf
COPY nomen.ini /usr/local/etc/php/conf.d/nomen.ini
COPY entrypoint.sh /usr/local/bin/nomen-entrypoint
COPY auto-install.php /usr/local/bin/nomen-auto-install.php

RUN chmod +x /usr/local/bin/nomen-entrypoint

WORKDIR /var/www/html
VOLUME ["/var/lib/nomen"]
EXPOSE 80
ENTRYPOINT ["nomen-entrypoint"]
CMD ["apache2-foreground"]

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1/__rewrite_probe') === 'ok' ? 0 : 1);"
