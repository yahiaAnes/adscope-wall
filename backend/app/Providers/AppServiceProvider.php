<?php

namespace App\Providers;

use App\Services\Sources\AdSourceInterface;
use App\Services\Sources\FakeAdSource;
use App\Services\Sources\FakeTikTokSource;
use App\Services\Sources\MetaAdLibrarySource;
use App\Services\Sources\TikTokSource;
use App\Services\Sources\TikTokSourceInterface;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // تبديل المصدر من .env: ADSCOPE_SOURCE=fake|apify
        $this->app->bind(AdSourceInterface::class, fn ($app) => config('adscope.source') === 'apify'
            ? $app->make(MetaAdLibrarySource::class)
            : new FakeAdSource());

        $this->app->bind(TikTokSourceInterface::class, fn ($app) => config('adscope.source') === 'apify'
            ? $app->make(TikTokSource::class)
            : new FakeTikTokSource());
    }

    public function boot(): void
    {
        // Only when a reverse proxy (Cloudflare, another Nginx) sits in front of this app.
        // Direct Nginx -> PHP-FPM needs nothing: leave TRUSTED_PROXIES empty.
        // Never use "*" if the origin is reachable directly: X-Forwarded-For could then be spoofed
        // to get unlimited free trials.
        if ($proxies = config('adscope.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    }
}
