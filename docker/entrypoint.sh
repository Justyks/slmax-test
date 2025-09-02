#!/bin/sh
set -e

if [ ! -f "vendor/autoload.php" ]; then
    composer install --no-dev --optimize-autoloader
fi

if [ ! -d "node_modules" ]; then
    npm install
fi

exec "$@"
