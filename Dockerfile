FROM php:8.2-fpm-bookworm

ENV DEBIAN_FRONTEND=noninteractive
WORKDIR /var/www/html

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        gnupg \
        nginx \
        supervisor \
        unzip \
        libcurl4-openssl-dev \
        libonig-dev \
        libsqlite3-dev \
        libxml2-dev \
    && docker-php-ext-install -j"$(nproc)" curl mbstring pdo_mysql pdo_sqlite xml \
    && rm -rf /var/lib/apt/lists/*

RUN mkdir -p /etc/apt/keyrings \
    && curl -fsSL https://repo.mysql.com/RPM-GPG-KEY-mysql-2025 \
        | gpg --dearmor -o /etc/apt/keyrings/mysql.gpg \
    && echo "deb [signed-by=/etc/apt/keyrings/mysql.gpg] https://repo.mysql.com/apt/debian/ bookworm mysql-8.4-lts" \
        > /etc/apt/sources.list.d/mysql.list \
    && printf '#!/bin/sh\nexit 101\n' > /usr/sbin/policy-rc.d \
    && chmod +x /usr/sbin/policy-rc.d \
    && apt-get update \
    && apt-get install -y --no-install-recommends mysql-community-server mysql-community-client \
    && rm -rf /var/lib/apt/lists/* \
    && rm -f /usr/sbin/policy-rc.d

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/kchat-entrypoint
COPY docker/wait-for-mysql.sh /usr/local/bin/wait-for-mysql
COPY docker/init-database.php /usr/local/bin/kchat-init-database.php
RUN chmod +x /usr/local/bin/kchat-entrypoint /usr/local/bin/wait-for-mysql \
    && rm -f /etc/nginx/sites-enabled/default \
    && mkdir -p /run/mysqld /var/run/php \
    && chown -R mysql:mysql /run/mysqld /var/lib/mysql \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY . .
RUN cp -n .env.example .env \
    && composer install --no-interaction --prefer-dist \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80
VOLUME ["/var/lib/mysql"]

ENTRYPOINT ["/usr/local/bin/kchat-entrypoint"]
