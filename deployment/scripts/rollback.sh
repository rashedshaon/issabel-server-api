#!/usr/bin/env bash
set -Eeuo pipefail
APP_DIR="${APP_DIR:-/var/www/html/issabel-server-api}"
TARGET_COMMIT="${1:-}"
[[ "$(readlink -f "$APP_DIR")" == "/var/www/html/issabel-server-api" ]] || { echo "Unexpected APP_DIR" >&2; exit 1; }
[[ "$TARGET_COMMIT" =~ ^[0-9a-fA-F]{7,40}$ ]] || { echo "Usage: rollback.sh COMMIT_HASH" >&2; exit 1; }
cd "$APP_DIR"
git cat-file -e "$TARGET_COMMIT^{commit}"
echo "This creates a new revert commit; it does not reset or delete uncommitted work."
git revert --no-edit "$TARGET_COMMIT"
composer install --no-dev --optimize-autoloader --no-interaction
/usr/bin/php artisan config:cache
/usr/bin/php artisan route:cache
/usr/bin/php artisan view:cache
/usr/bin/php artisan queue:restart
echo "Code reverted. Database migrations are not automatically reversed."
