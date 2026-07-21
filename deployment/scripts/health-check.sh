#!/usr/bin/env bash
set -Eeuo pipefail
APP_DIR="${APP_DIR:-/var/www/html/issabel-server-api}"
BASE_URL="${BASE_URL:-https://server.automationsbd.com:2025/issabel-server-api}"
[[ "$(readlink -f "$APP_DIR")" == "/var/www/html/issabel-server-api" ]] || { echo "Unexpected APP_DIR" >&2; exit 1; }
cd "$APP_DIR"
/usr/bin/php artisan app:health
curl --fail --silent --show-error --max-time 10 "$BASE_URL/health"
printf '\n'
ffmpeg -version 2>/dev/null | head -n 1 || true
sox --version 2>/dev/null || true
