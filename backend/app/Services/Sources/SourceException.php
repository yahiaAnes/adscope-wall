<?php

namespace App\Services\Sources;

use RuntimeException;

/** خطأ رسالته آمنة وتُعرض للمستخدم كما هي (بالعربية). */
class SourceException extends RuntimeException
{
    /** بيانات تشغيل Apify إن وُجدت، لتسجيل التكلفة حتى عند الفشل. */
    public ?array $apifyRun = null;
}
