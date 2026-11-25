#!/usr/bin/env bash
# Pull and activate the Google OAuth error-page fix on the VPS.
# The `composer install` is the part that actually fixes the
# "Class Socialite not found" error: vendor/laravel/socialite was empty.
set -euo pipefail

APP_DIR=/var/www/adscope/backend
cd "$APP_DIR"

echo "==> 1/5 Pulling latest code"
git -C /var/www/adscope pull --ff-only
echo "    GoogleController is now $(wc -l < app/Http/Controllers/Api/GoogleController.php) lines (was 80 before the fix)"

echo "==> 2/5 Installing PHP dependencies (Socialite is missing here)"
sudo -u www-data composer install --no-dev --optimize-autoloader --no-interaction

echo "==> 3/5 Verifying Socialite is actually on disk"
if [ -z "$(ls -A vendor/laravel/socialite/src 2>/dev/null)" ]; then
    echo "!! vendor/laravel/socialite is still empty — composer install did not restore it."
    echo "   Run: composer dump-autoload && composer install --no-dev"
    exit 1
fi
echo "    ok: $(ls vendor/laravel/socialite/src | wc -l) entries"

echo "==> 4/5 Clearing caches (route:cache/config:cache pin the old code)"
sudo -u www-data php artisan optimize:clear
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache

echo "==> 5/5 Restarting the API service"
sudo systemctl restart adscope-api

echo
echo "==> Checking the result"
curl -s -o /dev/null -w "  redirect route: HTTP %{http_code} -> %{redirect_url}\n" \
    -H 'Accept: text/html' http://127.0.0.1:8000/api/auth/google/redirect
echo "  (a 302 to accounts.google.com = fixed; 500 JSON = still broken)"
