#!/usr/bin/env bash
set -Eeuo pipefail
APP_DIR="${APP_DIR:-/var/www/html/issabel-server-api}"
DRY_RUN="${DRY_RUN:-0}"
[[ "$(readlink -f "$APP_DIR")" == "/var/www/html/issabel-server-api" ]] || { echo "Unexpected APP_DIR" >&2; exit 1; }
cd "$APP_DIR"
[[ -f .env ]] || { echo ".env is missing" >&2; exit 1; }
if [[ "$DRY_RUN" == "1" ]]; then git status --short; git fetch --dry-run origin; exit 0; fi
deployment/scripts/backup.sh
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
/usr/bin/php artisan migrate --force
/usr/bin/php artisan config:cache
/usr/bin/php artisan route:cache
/usr/bin/php artisan view:cache
/usr/bin/php artisan queue:restart
echo "Update complete. Apache and Asterisk were not restarted."
