#!/bin/sh
set -e

mkdir -p /var/www/html/logs /var/www/html/data /tmp/alumni_data
chmod -R 777 /var/www/html/logs /var/www/html/data /tmp/alumni_data || true

# Run automatic migrations & initial seeding (if DB is empty)
php /var/www/html/bootstrap.php || true

PORT="${PORT:-8000}"
echo "[Server] Starting Alumni System PHP server on 0.0.0.0:${PORT}..."
exec php -S "0.0.0.0:${PORT}" /var/www/html/index.php
