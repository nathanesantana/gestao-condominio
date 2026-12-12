#!/bin/sh
set -eu

DB_DRIVER="${DB_DRIVER:-sqlite}"

if [ "$DB_DRIVER" = "sqlite" ]; then
    DB_PATH="${DB_PATH:-/var/lib/gestao-condominio/condominio.sqlite}"
    DB_DIR="$(dirname "$DB_PATH")"

    mkdir -p "$DB_DIR"
    touch "$DB_PATH"
    chown -R www-data:www-data "$DB_DIR"
fi

# Cria as tabelas caso ainda não existam (idempotente).
php /var/www/html/bin/init-db.php

if [ "$DB_DRIVER" = "sqlite" ]; then
    # O Apache roda como www-data, então garante escrita no arquivo do SQLite.
    chown -R www-data:www-data "$DB_DIR"
fi

exec docker-php-entrypoint apache2-foreground
