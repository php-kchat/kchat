#!/bin/sh
set -eu

cd /var/www/html

if [ ! -f .env ]; then
    cp .env.example .env
fi

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

mkdir -p /run/mysqld
chown mysql:mysql /run/mysqld /var/lib/mysql

if [ ! -f /var/lib/mysql/.kchat-initialized ]; then
    if [ ! -d /var/lib/mysql/mysql ]; then
        mysqld --initialize-insecure --user=mysql --datadir=/var/lib/mysql
    fi

    mysqld --user=mysql \
        --datadir=/var/lib/mysql \
        --socket=/run/mysqld/mysqld.sock \
        --pid-file=/run/mysqld/mysqld.pid \
        --skip-networking &
    mysql_pid=$!

    ready=0
    attempt=0
    while [ "$attempt" -lt 60 ]; do
        if mysqladmin --protocol=socket --socket=/run/mysqld/mysqld.sock --user=root ping --silent >/dev/null 2>&1; then
            ready=1
            break
        fi
        if ! kill -0 "$mysql_pid" 2>/dev/null; then
            wait "$mysql_pid"
            echo "MySQL exited before becoming ready." >&2
            exit 1
        fi
        attempt=$((attempt + 1))
        sleep 1
    done
    if [ "$ready" -ne 1 ]; then
        echo "MySQL did not become ready in time." >&2
        kill "$mysql_pid" 2>/dev/null || true
        wait "$mysql_pid" || true
        exit 1
    fi

    php /usr/local/bin/kchat-init-database.php
    MYSQL_PWD="${MYSQL_ROOT_PASSWORD:-kchat-local-root-password}" \
        mysqladmin --protocol=socket --socket=/run/mysqld/mysqld.sock --user=root shutdown
    wait "$mysql_pid"

    touch /var/lib/mysql/.kchat-initialized
    chown mysql:mysql /var/lib/mysql/.kchat-initialized
fi

if ! grep -Eq '^APP_KEY=base64:.+' .env; then
    php artisan key:generate --force --no-interaction
fi

exec /usr/bin/supervisord -n -c /etc/supervisor/conf.d/supervisord.conf
