#!/usr/bin/env bash
# Align the production .env for the two-origin layout:
#   adscope.souqify.app       -> React SPA (its /api is proxied to Laravel)
#   adscope-panel.souqify.app -> Laravel backend (admin/Filament)
#
# The OAuth callback must return to the SPA origin, because that is where the
# session cookie lives. A callback on the panel host has no cookie -> 500.
set -euo pipefail

ENV_FILE=/var/www/adscope/backend/.env
SPA_ORIGIN=https://adscope.souqify.app

[ -f "$ENV_FILE" ] || { echo "missing $ENV_FILE"; exit 1; }
cp "$ENV_FILE" "$ENV_FILE.bak.$(date +%Y%m%d%H%M%S)"
echo "backup: $(ls -t "$ENV_FILE".bak.* | head -1)"

set_kv() {  # set_kv KEY VALUE  — replaces the line, or appends it
    local key=$1 val=$2
    if grep -qE "^${key}=" "$ENV_FILE"; then
        # shell-safe sed regardless of / . & in the value
        python3 - "$ENV_FILE" "$key" "$val" <<'PY'
import sys, re
path, key, val = sys.argv[1], sys.argv[2], sys.argv[3]
with open(path) as f:
    lines = f.read().split('\n')
out = [f'{key}={val}' if re.match(rf'^{re.escape(key)}=', l) else l for l in lines]
with open(path, 'w') as f:
    f.write('\n'.join(out))
PY
    else
        printf '\n%s=%s\n' "$key" "$val" >> "$ENV_FILE"
    fi
    echo "  $key=$val"
}

echo "== applying =="
set_kv APP_URL               "$SPA_ORIGIN"
set_kv FRONTEND_URL          "$SPA_ORIGIN"
set_kv GOOGLE_REDIRECT_URI   "$SPA_ORIGIN/api/auth/google/callback"
set_kv SESSION_DOMAIN        ""            # host-only cookie; NOT .souqify.app
set_kv SESSION_SECURE_COOKIE true
set_kv SESSION_SAME_SITE     lax           # required: Google returns via top-level redirect
set_kv SESSION_DRIVER        database

echo
echo "== result =="
grep -E "^(APP_URL|FRONTEND_URL|GOOGLE_REDIRECT_URI|SESSION_DOMAIN|SESSION_SECURE_COOKIE|SESSION_SAME_SITE|SESSION_DRIVER)=" "$ENV_FILE"

echo
echo "== clearing cached config =="
cd /var/www/adscope/backend
sudo -u www-data php artisan optimize:clear
sudo -u www-data php artisan config:cache

echo
echo "== restarting API =="
sudo systemctl restart adscope-api
sleep 2

echo "== verifying =="
curl -s -o /dev/null -w '  redirect: HTTP %{http_code}\n' -H 'Accept: text/html' \
    "$SPA_ORIGIN/api/auth/google/redirect"
echo -n "  redirect_uri sent to Google: "
curl -s -o /dev/null -w '%{redirect_url}\n' -H 'Accept: text/html' \
    "$SPA_ORIGIN/api/auth/google/redirect" \
  | python3 -c "import sys,urllib.parse as u; print(u.parse_qs(u.urlparse(sys.stdin.read().strip()).query).get('redirect_uri',['?'])[0])"

cat <<'NOTE'

Expected:
  redirect: HTTP 302
  redirect_uri sent to Google: https://adscope.souqify.app/api/auth/google/callback

Now register that exact URI in Google Cloud Console -> Credentials ->
OAuth 2.0 Client -> Authorized redirect URIs, then test in a private window.
NOTE
