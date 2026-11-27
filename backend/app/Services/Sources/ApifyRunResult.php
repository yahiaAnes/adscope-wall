<?php

namespace App\Services\Sources;

/** نتيجة تشغيل Apify: عدد العناصر المستلمة + بيانات التشغيل (لحساب التكلفة). */
final class ApifyRunResult
{
    public function __construct(
        public int $fetched,
        public array $run = [],
    ) {
    }
}
