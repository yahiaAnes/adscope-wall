# Google login fails at the callback

## Symptom

You see the Google account picker, choose an account, and come back to:

> تعذّر إكمال تسجيل الدخول

with HTTP 500 in the network tab.

## Cause

The login is **started on one hostname and finished on another**:

| | Host |
|---|---|
| Page with the "Continue with Google" button | `https://adscope.souqify.app` |
| `redirect_uri` sent to Google (from `GOOGLE_REDIRECT_URI`) | `https://adscope-panel.souqify.app/api/auth/google/callback` |

Both hostnames serve the same app, but **cookies are scoped to a host**. The OAuth
`state` is stored in the PHP session, and the session id lives in the
`adscopewall-session` cookie. When the callback arrives on
`adscope-panel.souqify.app`, the browser has no cookie for that host, so Laravel
looks up a session that does not contain `state` and the code exchange fails.

Proof in `storage/logs/laravel.log`:

```
Google OAuth failed (callback): OAuth callback arrived without a matching state in this host's session (started on adscope.souqify.app)
```

(The app now logs that sentence explicitly; before, it was a generic
"invalid state" message.)

## Fix

Make the callback land on the **same host** the user started from.

### 1. Point APP_URL / GOOGLE_REDIRECT_URI at the public domain

In `/var/www/adscope/backend/.env`:

```dotenv
APP_URL=https://adscope.souqify.app
FRONTEND_URL=https://adscope.souqify.app
GOOGLE_REDIRECT_URI=https://adscope.souqify.app/api/auth/google/callback
SESSION_DOMAIN=".souqify.app"
SESSION_SECURE_COOKIE=true
```

`SESSION_DOMAIN=.souqify.app` (leading dot) also lets a session be shared across
`adscope.souqify.app` and `adscope-panel.souqify.app`, so a mismatch there no
longer breaks the round-trip. It only applies to your subdomains.

> Leave `SESSION_DOMAIN=null` if you would rather keep sessions strictly per-host
> — but then every entry point must use the same hostname. In practice, setting
> the cookie on `.souqify.app` plus a matching `GOOGLE_REDIRECT_URI` is the
> combination that just works.

### 2. Register that exact URI in Google Cloud Console

**APIs & Services → Credentials → (your OAuth 2.0 Client ID) → Authorized redirect URIs**

Add, exactly:

```
https://adscope.souqify.app/api/auth/google/callback
https://adscope-panel.souqify.app/api/auth/google/callback
```

Add both while you migrate, so either hostname works. Values must match
**character for character** — Google rejects the request otherwise with
`redirect_uri_mismatch`. No trailing slash.

### 3. Clear the cached config (it pins the old values)

```bash
cd /var/www/adscope/backend
php artisan optimize:clear
php artisan config:cache
sudo systemctl restart adscope-api   # or: sudo systemctl reload php-fpm
```

### 4. Verify

```bash
cd /var/www/adscope/backend

# 1. Which redirect_uri does the app hand to Google?
curl -s -o /dev/null -w '%{redirect_url}\n' \
  -H 'Accept: text/html' https://adscope.souqify.app/api/auth/google/redirect \
  | python3 -c "import sys,urllib.parse as u; print(u.parse_qs(u.urlparse(sys.stdin.read().strip()).query)['redirect_uri'][0])"
# expected: https://adscope.souqify.app/api/auth/google/callback

# 2. Does that callback host hold the session? (simulate the round-trip)
JAR=$(mktemp)
BASE=https://adscope.souqify.app
STATE=$(curl -s -c "$JAR" -o /dev/null -w '%{redirect_url}' -H 'Accept: text/html' \
  "$BASE/api/auth/google/redirect" \
  | python3 -c "import sys,urllib.parse as u; print(u.parse_qs(u.urlparse(sys.stdin.read().strip()).query)['state'][0])")
curl -s -b "$JAR" -o /tmp/cb -w 'http=%{http_code}\n' -H 'Accept: text/html' \
  "$BASE/api/auth/google/callback?code=bogus&state=$STATE"
grep -oE '<h1>[^<]*</h1>' /tmp/cb
rm -f "$JAR" /tmp/cb
```

Expected: the heading is `تعذّر إكمال تسجيل الدخول` (generic failure — the fake
`code=bogus` is refused by Google, which is correct).

If instead you see `انتهت صلاحية الجلسة`, the state was still lost: the callback
host and the start host do not share the cookie. Recheck `SESSION_DOMAIN` and
`GOOGLE_REDIRECT_URI`.

## Then test for real

Open a private window, go to `https://adscope.souqify.app`, click
**إنشاء الحساب باستخدام Google**, pick an account, and you should land back on
`/app` with `?oauth=success`.

If it still fails, the log now tells you which of the three stages broke:

```bash
grep -a 'Google OAuth failed' storage/logs/laravel.log | tail -3
```

| Log message | Meaning |
|---|---|
| `no matching state in this host's session` | host/cookie mismatch (this document) |
| `POST .../oauth2/v4/token 400 Bad Request` | `redirect_uri` not registered in Google Console, or code expired/reused |
| `invalid_client` / `unauthorized_client` | wrong `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` |
