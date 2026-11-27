<?php

return [

    // fake  = بيانات تجريبية بدون أي مزوّد (للتطوير وبناء الواجهة)
    // apify = جلب حقيقي عبر Apify
    'source' => env('ADSCOPE_SOURCE', 'fake'),

    'admin_email' => env('ADMIN_EMAIL', 'hanane@gmail.com'),

    // فارغ = بدون وسيط (Nginx مباشرة). "1.2.3.4,5.6.7.8" أو "*" فقط خلف وسيط موثوق.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'apify' => [
        'token' => env('APIFY_TOKEN'),
        'base_url' => 'https://api.apify.com/v2',
        'meta_actor' => env('APIFY_META_ACTOR', 'igolaizola~facebook-ad-library-scraper'),
        'tiktok_actor' => env('APIFY_TIKTOK_ACTOR', 'deepmine~tiktok-search-api'),
        // JSON اختياري يحتوي الرموز "$QUERY" و"$MAX"، مثال: {"searchQuery":"$QUERY","maxResults":"$MAX"}
        'tiktok_input_template' => env('APIFY_TIKTOK_INPUT_TEMPLATE'),
        'poll_seconds' => 2,
        'max_polls' => 600,
    ],

    'openrouter' => [
        'key' => env('OPENROUTER_API_KEY'),
        'model' => env('OPENROUTER_MODEL', 'google/gemma-4-31b-it:free'),
        'fallback_enabled' => true,
        'fallbacks' => [
            'google/gemma-4-31b-it:free',
            'google/gemma-4-26b-a4b-it:free',
            'nvidia/nemotron-3.5-super-vl:free',
            'thinkingmachines/inkling-2-small:free',
            'openrouter/free',
        ],
        'timeout' => 30,
        'keywords_count' => 8,
        // ar | darija | fr
        'language' => env('OPENROUTER_KEYWORD_LANG', 'fr'),
    ],

    // أسعار Apify لكل حدث (USD). القيم هنا تخصّ خطة FREE على Apify؛
    // عدّلها إن غيّرت الخطة. المفتاح يجب أن يطابق eventTitle في تسعير الـ Actor
    // (نرى الأسعار الحقيقية عبر GET /actor-runs/{id} -> usageTotalUsd).
    'pricing' => [
        'currency' => 'USD',
        'actors' => [
            'meta' => [
                'label' => 'Facebook Ads Library',
                'events' => [
                    'Actor Start' => 0.0075,
                    'Result' => 0.00075,
                ],
            ],
            'tiktok' => [
                'label' => 'TikTok Search',
                'events' => [
                    'result' => 0.00025,
                ],
            ],
        ],
    ],

    'limits' => [
        'user' => ['max_keywords' => 10, 'ads_per_keyword' => 30, 'videos_per_keyword' => 12],
        'trial' => ['max_keywords' => 3, 'ads_per_keyword' => 10, 'videos_per_keyword' => 6],
        'image_max_kb' => 5120,
    ],

    'trial' => [
        'cookie' => 'adscope_trial',
    ],
];
