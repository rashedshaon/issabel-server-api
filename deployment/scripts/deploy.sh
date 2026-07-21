#!/usr/bin/env bash
set -Eeuo pipefail
APP_DIR="${APP_DIR:-/var/www/html/issabel-server-api}"
DRY_RUN="${DRY_RUN:-0}"
[[ "$(readlink -f "$APP_DIR")" == "/var/www/html/issabel-server-api" ]] || { echo "Unexpected APP_DIR" >&2; exit 1; }
run(){ if [[ "$DRY_RUN" == "1" ]]; then printf '%q ' "$@"; printf '\n'; else "$@"; fi; }
cd "$APP_DIR"
run composer install --no-dev --optimize-autoloader --no-interaction
if [[ ! -f .env ]]; then
    run cp deployment/env/.env.production.example .env
    run /usr/bin/php artisan key:generate --force
elif grep -q '^APP_KEY=$' .env; then
    run /usr/bin/php artisan key:generate --force
else
    echo "Existing APP_KEY retained."
fi
run /usr/bin/php artisan migrate --force
run /usr/bin/php artisan config:cache
run /usr/bin/php artisan route:cache
run /usr/bin/php artisan view:cache
echo "Laravel deployment complete. Apache and Asterisk were not modified or restarted."
