# AdScope Wall — MVP

AdScope Wall is a web platform for discovering **Meta (Facebook/Instagram) ads** and **TikTok videos** for the Algerian market (`country = DZ`). You type a keyword (in Arabic, French, or Darija) or upload a product photo, and the app searches the Ads Library and TikTok through Apify, then shows the results in one wall-style view with filters and progress tracking.

All calls to Apify and OpenRouter happen **on the server**; no API key is ever exposed to the browser.

## Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13 (PHP 8.3+), Sanctum (SPA cookie auth), Socialite (Google OAuth), Filament 5 (admin panel) |
| Frontend | React 18, React Router 6, Vite 5, Tailwind CSS 3, Axios |
| Database | MySQL (utf8mb4) |
| Queues | Laravel queue workers (database driver by default) |
| External | Apify (Meta Ads Library + TikTok scrapers), OpenRouter (image → keywords), TikTok oEmbed |

## Repository layout

```
adscope-mvp/
├── setup.sh                 # Bootstraps backend/ from scratch (legacy: expects a backend-overlay/ dir)
├── dev.sh                   # Runs API server + 3 queue workers + Vite
├── backend/                 # Laravel application (API + Filament "boss" panel at /boss)
│   ├── app/
│   │   ├── Http/Controllers/Api/    Auth · Google · Trial · Search · Image · Usage · Config
│   │   ├── Http/Middleware/         EnforceGuestTrial.php
│   │   ├── Http/Requests|Resources/
│   │   ├── Jobs/RunSearchStepJob.php        # One queued job per (source × keyword)
│   │   ├── Models/                          User GuestTrial Search SearchStep SearchImage Ad TikTokVideo ApifyUsageEvent
│   │   ├── Filament/Resources/              Admin CRUD for users, searches, ads, videos, trials, images, steps
│   │   └── Services/
│   │       ├── GuestTrialService.php        # One free trial per visitor
│   │       ├── SearchService / SearchOrchestrator / SearchResults
│   │       ├── ImageKeywordExtractor.php    # Image → keywords (OpenRouter, with fallback models)
│   │       ├── TikTokOEmbed.php             # Server-side validation of TikTok videos
│   │       ├── Apify/ApifyCostCalculator · ApifyUsageRecorder   # Per-run cost tracking
│   │       └── Sources/                     # Swappable sources: Apify or Fake
│   ├── config/adscope.php                   # Source mode, limits, pricing, OpenRouter settings
│   ├── database/migrations/                 # Users, trials, searches, steps, images, ads, videos, usage, OAuth
│   ├── routes/api.php                       # SPA API (trial + authenticated)
│   └── routes/web.php                       # Google OAuth redirect/callback (web/session group)
├── frontend/                # React SPA
│   └── src/  api · auth · hooks · components · pages · lib
└── deploy/                  # Nginx config, deploy guide, Google OAuth troubleshooting docs/scripts
```

## How it works

1. **Search request** — the user submits keywords (or an image) and picks sources (`ads`, `tiktok`), filters (media type, max results, max videos, max date). `SearchService` creates a `Search` row plus one `SearchStep` per (source × keyword).
2. **Background jobs** — each step is dispatched as `RunSearchStepJob`. `SearchOrchestrator` calls the configured source, normalizes items (`MetaAdNormalizer` / `TikTokNormalizer`), and upserts shared `ads` / `tiktok_videos` rows plus pivot links (`search_ads` / `search_tiktok_videos`). Progress and errors are written back to the step, which feeds the progress dock in the UI.
3. **Image search** — an uploaded image (max 5 MB) is sent to OpenRouter; the model extracts up to 8 keywords in the configured language (`fr` / `ar` / `darija`), then the normal keyword search runs.
4. **Results** — the SPA polls the search until all steps finish. TikTok videos are never downloaded: they are embedded via the official player and validated through TikTok oEmbed (removed videos are hidden).
5. **Cancellation** — `POST /api/searches/{id}/cancel` marks the search and its pending steps as cancelled; running steps check this flag and stop.
6. **Cost tracking** — every Apify actor run records an `apify_usage_events` row with the actual cost returned by Apify (`usageTotalUsd`) and our estimated cost from `config/adscope.php` pricing. The authenticated user can view their spend via `GET /api/usage`.

## Free trial (one search per visitor)

1. A visitor can search from the landing page without an account via `POST /api/trial/search`.
2. The server reserves the trial **atomically**: it inserts a `guest_trials` row with a UNIQUE constraint on `sha256(ip + APP_KEY)` inside the same transaction as the search creation. Two concurrent requests cannot both pass.
3. A visitor is blocked if either the **IP or the cookie** matches an existing trial (the cookie reduces false blocks on mobile networks that share one IP).
4. After the trial is used, the signup wall appears with the message "Usage is free, but you must sign in to keep browsing." There is no pricing anywhere in the product.
5. Trial results are readable by cookie only (not IP) and survive a page refresh.
6. If a search fails due to the provider (never producing results), the trial is released (`released_at`) rather than burned.
7. Trial limits are enforced server-side (3 keywords, 10 ads and 6 videos per keyword) in `config/adscope.php`; registered users get higher limits (10 keywords, 30 ads / 12 videos).

**Known limitation:** IP + cookie stop casual reuse, not a determined user (VPN + cleared cookies gets through). The goal is protecting Apify/OpenRouter spend, not absolute prevention. Behind Nginx/Cloudflare set `TRUSTED_PROXIES=*` (or the proxy IPs) in `backend/.env`, otherwise every visitor appears with the same IP and everyone is blocked after the first visitor.

## Accounts and auth

- Email + password registration/login with email verification (`/api/email/verify/{id}` signed link, resend endpoint) and password reset (`/api/password/forgot`, `/api/password/reset`).
- **Google login** via Socialite. Routes live in the `web` group under `/api/auth/google/{redirect,callback}` so the OAuth `state` survives in the session. On success the user is redirected back to `FRONTEND_URL` (`/app?oauth=success`).
- Users have a `role`; `boss` and `seller` can access the Filament admin panel at `/boss` (`canAccessPanel()` in `User`). The panel provides CRUD over users, searches, steps, images, ads, TikTok videos, guest trials, and usage events.
- `GET /api/config` exposes public limits to the frontend; `GET /api/me` and `GET /api/usage` are authenticated.

## Database tables

| Table | Purpose |
|---|---|
| `users` | Users (+ `role`, `locale`, `last_login_at`, `google_id`) |
| `guest_trials` | Free trial: UNIQUE `ip_hash` + `cookie_token_hash`, link to converted user, `released_at` |
| `searches` | A search: keywords, sources, filters, status, counters, type (`keywords` / `image`), country |
| `search_steps` | One step = (source × keyword) with status, progress, error message |
| `search_images` | Uploaded images + extracted keywords + model used |
| `ads` + `search_ads` | Meta ads (shared, unique on `external_id`) + pivot to searches |
| `tiktok_videos` + `search_tiktok_videos` | TikTok videos + oEmbed status + pivot |
| `apify_usage_events` | One row per Apify actor run: actor, keyword, results, actual vs estimated cost |
| `personal_access_tokens` | Sanctum tokens |

## Running locally

Requirements: PHP 8.3+, Composer, Node 18+, MySQL.

```bash
# backend/ and frontend/ are already in the repo — no scaffolding step is needed.
# Create the database:  CREATE DATABASE adscope CHARACTER SET utf8mb4;
# Edit DB_USERNAME / DB_PASSWORD in backend/.env (see backend/.env.example for the base)
cd backend && composer install && php artisan key:generate && php artisan migrate && cd ..
cd frontend && npm install && cd ..
./dev.sh                          # Frontend: http://localhost:5173  |  API: http://127.0.0.1:8000
```

> `setup.sh` is a legacy bootstrap script: it recreates `backend/` with `composer create-project` and copies a `backend-overlay/` directory that no longer exists in the repository. It is only useful if you want to rebuild the Laravel skeleton from scratch; for a normal checkout follow the steps above.

By default `ADSCOPE_SOURCE=fake`: sample data lets you exercise the full UI **without any API key**. For real fetching, set in `backend/.env`:

```dotenv
ADSCOPE_SOURCE=apify
APIFY_TOKEN=apify_api_...
OPENROUTER_API_KEY=sk-or-...          # for image search
GOOGLE_CLIENT_ID=...                  # optional, for Google login
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/api/auth/google/callback
FRONTEND_URL=http://localhost:5173
```

Optional tuning in `config/adscope.php` / env: `APIFY_META_ACTOR`, `APIFY_TIKTOK_ACTOR`, `APIFY_TIKTOK_INPUT_TEMPLATE`, `OPENROUTER_MODEL`, `OPENROUTER_KEYWORD_LANG` (`ar` / `darija` / `fr`), `TRUSTED_PROXIES`, `ADMIN_EMAIL`.

> **Queue workers are required.** Searches run in the background; without `queue:work` searches stay `pending`. `dev.sh` starts 3 workers, so 3 steps (each keyword × source) run in parallel. Job timeout is 1200 s, one try per job.

The Vite dev server proxies `/api` and `/sanctum` to `VITE_BACKEND` (default `http://127.0.0.1:8000`). Set `VITE_BACKEND` only if you intentionally point the dev frontend at another backend; mixing session cookies across hosts breaks Google OAuth.

## Notes and design decisions

- **The data source is the project's biggest risk:** Apify actors can change output or be discontinued. Sources are isolated behind `AdSourceInterface` / `TikTokSourceInterface` so they can be swapped without touching the rest; `TikTokNormalizer` tolerates differing field names. Adjust `APIFY_TIKTOK_INPUT_TEMPLATE` if the actor's input schema changes.
- The "no limit" option for ad count was deliberately removed (cost protection); the cap is 100 ads per keyword.
- Videos are not downloaded or stored: they are played through TikTok's official embed, validated server-side via oEmbed, and removed videos are hidden.
- Not in this MVP: payment/billing, seller-side storefront features. (Email verification and password reset **are** implemented.)
- A long-running ad does not prove a winning product; the UI reminds users of that.
- Apify pricing in `config/adscope.php` reflects the FREE plan; update it if the plan or actor pricing changes. Actual cost is always read back from Apify and stored next to the estimate.

## Deployment

Build the frontend with `npm run build` in `frontend/`, serve `dist/` from Nginx on the same domain, and proxy `/api`, `/sanctum`, and `/storage` to Laravel. See `deploy/nginx/adscope.conf` and `deploy/nginx/DEPLOY.md` for the full nginx + systemd setup.

Production checklist:
- `APP_URL`, `FRONTEND_URL`, `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN=null` (host-only cookie), `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`.
- `GOOGLE_REDIRECT_URI` must be on the **same host** the user starts from (the SPA origin); register the exact URI in Google Cloud Console. See `deploy/GOOGLE-OAUTH-CALLBACK.md` and the helper scripts in `deploy/` for diagnosis.
- Run `queue:work` under Supervisor/systemd (with several workers).
- After changing `.env`: `php artisan optimize:clear && php artisan config:cache && php artisan route:cache`.
- `chown -R www-data:www-data storage bootstrap/cache`.
