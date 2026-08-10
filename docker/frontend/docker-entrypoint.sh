#!/usr/bin/env sh
set -eu

mkdir -p /app/node_modules
chown -R node:node /app/node_modules

if [ ! -x /app/node_modules/.bin/vite ]; then
  echo "Installing frontend dependencies..."
  runuser -u node -- npm install
fi

exec runuser -u node -- "$@"
