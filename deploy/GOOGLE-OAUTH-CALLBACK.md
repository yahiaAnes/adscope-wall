# Google login fails at the callback

## Symptom

You see the Google account picker, choose an account, and come back to:

> تعذّر إكمال تسجيل الدخول

with HTTP 500 in the network tab.

## How the two domains are wired

| Domain | Serves |
|---|---|
| `adscope.souqify.app` | The React SPA (`root /var/www/adscope/frontend/dist`) |
| `adscope-panel.souqify.app` | The Laravel backend |

The SPA calls the API with **relative paths** (`baseURL: "/"` in
`frontend/src/api/client.js`), and nginx on `adscope.souqify.app` proxies
`/api/` and `/sanctum/` to the backend. So **the frontend and its API are
same-origin** — the split is only at the nginx level, not in the browser.

Because the API is same-origin, the session cookie must stay **host-only**. Do
not widen it to `.souqify.app`: that domain is a wildcard shared with every
store, and there is nothing to gain from it.

## Cause

The login is **started on the SPA origin and finished on the backend origin**:

| | Host |
|---|---|
| Page with the "Continue with Google" button | `https://adscope.souqify.app` |
| `redirect_uri` sent to Google (from `GOOGLE_REDIRECT_URI`) | `https://adscope-panel.souqify.app/api/auth/google/callback` |

**Cookies are scoped to a host.** The OAuth `state` is stored in the PHP
session, and the session id lives in the `adscopewall-session` cookie set on
`adscope.souqify.app`. When the callback arrives on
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

### 1. Point APP_URL / GOOGLE_REDIRECT_URI at the SPA origin

The callback must return to the **same origin the user started from**, which is
the SPA origin (its `/api/` prefix is proxied to Laravel by nginx).

In `/var/www/adscope/backend/.env`:

```dotenv
APP_URL=https://adscope.souqify.app
FRONTEND_URL=https://adscope.souqify.app
GOOGLE_REDIRECT_URI=https://adscope.souqify.app/api/auth/google/callback
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
```

`SESSION_DOMAIN=null` keeps the cookie **host-only** (`adscope.souqify.app`),
which is what you want: the SPA and its API share one origin, so the cookie
never needs to travel to `adscope-panel.souqify.app`. Widening it to
`.souqify.app` would expose the session cookie to every store subdomain on the
wildcard and buy nothing.

`SESSION_SAME_SITE=lax` is required, not optional: the callback is reached by a
top-level cross-site navigation from `accounts.google.com`, and a `strict`
cookie would not be sent with it.

> Keep `adscope-panel.souqify.app` working as a **backend/admin** origin. It is
> fine for Laravel's own routes and the Filament panel; it just must not be the
> value of `GOOGLE_REDIRECT_URI`.

### 2. Register that exact URI in Google Cloud Console

**APIs & Services → Credentials → (your OAuth 2.0 Client ID) → Authorized redirect URIs**

Add, exactly:

```
https://adscope.souqify.app/api/auth/google/callback
```

If you also kick off Google login directly from the panel host, add that one too:

```
https://adscope-panel.souqify.app/api/auth/google/callback
```

But an OAuth client sends one `redirect_uri` per request, so the flow only
ever lands on the host named in `GOOGLE_REDIRECT_URI`. Values must match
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
host and the start host do not share the cookie. Recheck `SESSION_DOMAIN` (must
be `null`) and `GOOGLE_REDIRECT_URI` (must be the SPA host).

## Then test for real

Open a private window, go to `https://adscope.souqify.app`, click
**إنشاء الحساب باستخدام Google**, pick an account, and you should land back on
`/app` with `?oauth=success`.

## Local development

The same rule applies locally: start from the SPA origin and let its Vite proxy
forward `/api` to Laravel.

```bash
# backend
cd backend && php artisan serve --host=127.0.0.1 --port=8000

# frontend — point the proxy at the LOCAL backend, not the panel
cd frontend && VITE_BACKEND=http://127.0.0.1:8000 npm run dev
```

Then use `http://localhost:5173` (Vite) and register
`http://localhost:8000/api/auth/google/callback` in the Google Console, with
`GOOGLE_REDIRECT_URI` matching.

> `vite.config.js` defaults `VITE_BACKEND` to `https://adscope-panel.souqify.app`.
> Without the variable above, local `/api` calls hit production and the callback
> returns to a host that has no local session — the same failure as production.

If it still fails, the log now tells you which of the three stages broke:

```bash
grep -a 'Google OAuth failed' storage/logs/laravel.log | tail -3
```

| Log message | Meaning |
|---|---|
| `no matching state in this host's session` | host/cookie mismatch (this document) |
| `POST .../oauth2/v4/token 400 Bad Request` | `redirect_uri` not registered in Google Console, or code expired/reused |
| `invalid_client` / `unauthorized_client` | wrong `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` |
