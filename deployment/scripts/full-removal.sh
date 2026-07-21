#!/usr/bin/env bash
set -Eeuo pipefail
APP_DIR="${APP_DIR:-/var/www/html/issabel-server-api}"
[[ "$(readlink -f "$APP_DIR")" == "/var/www/html/issabel-server-api" ]] || { echo "Unexpected APP_DIR" >&2; exit 1; }
echo "This script never removes Issabel, Asterisk, PHP, MariaDB, or their databases."
echo "Stop/remove only the app's Supervisor and Apache snippets manually after backups."
echo "Application path: $APP_DIR"
read -r -p "Type REMOVE-ISSABEL-SERVER-API to move the application to a dated quarantine path: " answer
[[ "$answer" == "REMOVE-ISSABEL-SERVER-API" ]] || { echo "Cancelled"; exit 1; }
target="/var/www/html/issabel-server-api.removed.$(date +%Y%m%d-%H%M%S)"
mv -- "$APP_DIR" "$target"
echo "Moved to $target (recoverable). Database and Asterisk audio were retained."
