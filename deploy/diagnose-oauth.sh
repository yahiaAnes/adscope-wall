#!/usr/bin/env bash
# Diagnose why Google OAuth still returns 500 on the VPS.
# The error page hides the cause on purpose (so users never see internals);
# this script reads the real cause from the log and checks the install.
set -uo pipefail

APP_DIR=/var/www/adscope/backend
cd "$APP_DIR" || exit 1

echo "==================== 1. Is the new code deployed? ===================="
echo "GoogleController lines: $(wc -l < app/Http/Controllers/Api/GoogleController.php)  (80 = OLD, 110 = NEW)"
echo -n "line 25 is: "; sed -n '25p' app/Http/Controllers/Api/GoogleController.php
echo -n "bootstrap/app.php excludes oauth from JSON: "
grep -q "api/auth/google" bootstrap/app.php && echo "YES" || echo "NO (old file)"

echo
echo "==================== 2. Is Socialite actually installed? ===================="
if [ -d vendor/laravel/socialite ]; then
    COUNT=$(ls -A vendor/laravel/socialite/src 2>/dev/null | wc -l)
    echo "vendor/laravel/socialite/src entries: $COUNT"
    [ "$COUNT" -eq 0 ] && echo "  >> EMPTY: this is the bug. Run: composer install --no-dev"
else
    echo "vendor/laravel/socialite: MISSING"
fi
echo -n "composer.lock says version: "
grep -A1 '"name": "laravel/socialite"' composer.lock | grep version | head -1

echo
echo "==================== 3. Can PHP autoload the class? ===================="
php -r '
require "vendor/autoload.php";
echo class_exists("Laravel\\Socialite\\Facades\\Socialite")
    ? "Socialite class: FOUND\n"
    : "Socialite class: NOT FOUND  <<< this is why you get 500\n";
' 2>&1 | tail -2

echo
echo "==================== 4. What does the log actually say? ===================="
if [ -f storage/logs/laravel.log ]; then
    grep -a "Google OAuth failed" storage/logs/laravel.log | tail -3
    echo "--- last error line ---"
    grep -aE "ERROR|Error:" storage/logs/laravel.log | tail -3 | cut -c1-200
else
    echo "no log at storage/logs/laravel.log"
fi
echo -n "log writable by www-data: "
sudo -u www-data test -w storage/logs && echo YES || echo "NO (permissions problem)"

echo
echo "==================== 5. Google credentials present? ===================="
for K in GOOGLE_CLIENT_ID GOOGLE_CLIENT_SECRET GOOGLE_REDIRECT_URI FRONTEND_URL APP_DEBUG; do
    V=$(grep -E "^${K}=" .env 2>/dev/null | cut -d= -f2-)
    if [ -z "$V" ]; then echo "  $K = (EMPTY/MISSING)"
    elif [ "$K" = "GOOGLE_CLIENT_SECRET" ]; then echo "  $K = set (${#V} chars)"
    else echo "  $K = $V"; fi
done
echo -n "cached config has google client_id: "
php artisan tinker --execute='echo config("services.google.client_id") ? "yes" : "NO <<< run: php artisan config:cache";' 2>/dev/null | tail -1

echo
echo "==================== 6. Live request ===================="
curl -s -o /dev/null -w "  redirect: HTTP %{http_code} type=%{content_type}\n" \
    -H 'Accept: text/html' http://127.0.0.1:8000/api/auth/google/redirect
echo "  (302 = fixed | 500 = still failing, read section 3 and 4)"
