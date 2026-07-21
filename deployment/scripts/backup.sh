#!/usr/bin/env bash
set -Eeuo pipefail
APP_DIR="${APP_DIR:-/var/www/html/issabel-server-api}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/issabel-server-api}"
DRY_RUN="${DRY_RUN:-0}"
[[ "$(readlink -f "$APP_DIR")" == "/var/www/html/issabel-server-api" ]] || { echo "Unexpected APP_DIR" >&2; exit 1; }
stamp="$(date +%Y%m%d-%H%M%S)"
command=(tar --exclude=.git --exclude=vendor --exclude=storage/logs -czf "$BACKUP_DIR/application-$stamp.tar.gz" -C "$(dirname "$APP_DIR")" "$(basename "$APP_DIR")")
if [[ "$DRY_RUN" == "1" ]]; then printf '%q ' "${command[@]}"; printf '\n'; exit 0; fi
install -d -m 0750 "$BACKUP_DIR"
"${command[@]}"
echo "Backup created: $BACKUP_DIR/application-$stamp.tar.gz"
