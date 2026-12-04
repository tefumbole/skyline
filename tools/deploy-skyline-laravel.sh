#!/usr/bin/env bash
# Deploy Skyline Hotel Laravel (skylinehotel.org) on the VPS.
#
# Prevents admin 500s from root-owned cache under storage/framework after
# `php artisan` is run as root.
#
# Usage (on VPS):
#   bash tools/deploy-skyline-laravel.sh
#   bash tools/deploy-skyline-laravel.sh --migrate-all
#
# From your laptop (after asking for a production deploy):
#   ssh myvps 'cd /var/www/skyline && git pull && bash tools/deploy-skyline-laravel.sh'
set -euo pipefail

ROOT="${ROOT:-/var/www/skyline}"
APP="$ROOT/laravel-app"
WEB_USER="${WEB_USER:-www-data}"
WEB_GROUP="${WEB_GROUP:-www-data}"
MIGRATE_PATH=""
MIGRATE_ALL=0

for arg in "$@"; do
  case "$arg" in
    --migrate-all) MIGRATE_ALL=1 ;;
    --migrate-path=*) MIGRATE_PATH="${arg#--migrate-path=}" ;;
    --help|-h)
      sed -n '2,14p' "$0"
      exit 0
      ;;
  esac
done

if [[ ! -d "$APP" ]]; then
  # Hostinger-style single-folder layout
  if [[ -f "$ROOT/artisan" ]]; then
    APP="$ROOT"
  else
    echo "Laravel app not found at $APP (or $ROOT/artisan)"
    exit 1
  fi
fi

cd "$ROOT"

echo "==> 1. Pull latest code"
git pull || { echo "git pull failed — fix conflicts first"; exit 1; }

cd "$APP"

run_artisan() {
  if id -u "$WEB_USER" >/dev/null 2>&1; then
    if [[ "$(id -u)" -eq 0 ]]; then
      sudo -u "$WEB_USER" -H php artisan "$@"
    else
      php artisan "$@"
    fi
  else
    php artisan "$@"
  fi
}

fix_writable_dirs() {
  mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
  if id -u "$WEB_USER" >/dev/null 2>&1 && [[ "$(id -u)" -eq 0 ]]; then
    chown -R "$WEB_USER:$WEB_GROUP" storage bootstrap/cache
    find storage bootstrap/cache -type d -exec chmod 775 {} \;
    find storage bootstrap/cache -type f -exec chmod 664 {} \; 2>/dev/null || true
  fi
}

echo "==> 2. Fix writable dirs (before Artisan)"
fix_writable_dirs

if [[ -f composer.json ]] && command -v composer >/dev/null 2>&1; then
  echo "==> 3. Composer install"
  composer install --no-dev --optimize-autoloader --no-interaction
fi

echo "==> 4. Clear caches"
run_artisan config:clear || true
run_artisan cache:clear || true
run_artisan view:clear || true
run_artisan route:clear || true

if [[ -n "$MIGRATE_PATH" ]]; then
  echo "==> 5. Migrate path $MIGRATE_PATH"
  run_artisan migrate --force --path="$MIGRATE_PATH"
elif [[ "$MIGRATE_ALL" -eq 1 ]]; then
  echo "==> 5. Migrate all"
  run_artisan migrate --force
else
  echo "==> 5. Skip migrate (pass --migrate-all or --migrate-path=…)"
fi

echo "==> 6. Rebuild config/view cache"
run_artisan config:cache || true
run_artisan view:cache || true

echo "==> 7. Sync VERSION into settings"
run_artisan tinker --execute="echo \\App\\Support\\AppVersion::syncToSettings();" 2>/dev/null \
  || php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Support\AppVersion::syncToSettings(),"\n";' \
  || true

echo "==> 8. Fix writable dirs (after Artisan)"
fix_writable_dirs

if command -v systemctl >/dev/null 2>&1; then
  echo "==> 9. Reload php-fpm (best effort)"
  systemctl reload php8.1-fpm 2>/dev/null \
    || systemctl reload php8.0-fpm 2>/dev/null \
    || systemctl reload php7.4-fpm 2>/dev/null \
    || systemctl reload php-fpm 2>/dev/null \
    || true
fi

echo "Done. Skyline Laravel deploy finished."
echo "Version: $(tr -d '[:space:]' < VERSION 2>/dev/null || echo unknown)"
