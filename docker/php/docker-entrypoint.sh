#!/usr/bin/env sh
set -eu

# Allow php-fpm master to start as root and drop to the mapped app user.
if [ "$1" = "php-fpm" ]; then
  exec docker-php-entrypoint "$@"
fi

exec "$@"
