<?php

namespace App\Providers;

use App\Services\Sources\AdSourceInterface;
use App\Services\Sources\FakeAdSource;
use App\Services\Sources\FakeTikTokSource;
use App\Services\Sources\MetaAdLibrarySource;
use App\Services\Sources\TikTokSource;
use App\Services\Sources\TikTokSourceInterface;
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
    }
}
