#!/usr/bin/env bash
set -euo pipefail

# If vendor dir is missing or composer.lock changed, run composer install
if [ ! -d "/var/www/html/vendor" ] || [ ! -f "/var/www/html/vendor/autoload.php" ]; then
  echo "Installing composer dependencies into mounted project..."
  cd /var/www/html
  # prefer using composer binary from image
  composer install --no-interaction --prefer-dist --optimize-autoloader || true
fi

# Ensure var directories exist and are writable
mkdir -p /var/www/html/var/cache /var/www/html/var/log
chown -R www-data:www-data /var/www/html/var || true

# Execute the CMD
exec "$@"
