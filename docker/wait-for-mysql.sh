#!/bin/sh
set -eu

attempt=0
while [ "$attempt" -lt 60 ]; do
    if MYSQL_PWD="${MYSQL_ROOT_PASSWORD:-kchat-local-root-password}" \
        mysqladmin --protocol=socket \
            --socket=/run/mysqld/mysqld.sock \
            --user=root \
            --connect-timeout=1 \
            ping --silent >/dev/null 2>&1; then
        exec "$@"
    fi

    attempt=$((attempt + 1))
    sleep 1
done

echo "MySQL did not become ready before starting: $*" >&2
exit 1
