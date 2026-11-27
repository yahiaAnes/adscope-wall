<?php

namespace App\Services\Sources;

use RuntimeException;

class SearchCancelledException extends RuntimeException
{
    /** بيانات تشغيل Apify إن وُجدت، لتسجيل التكلفة حتى عند الإلغاء. */
    public ?array $apifyRun = null;
}
