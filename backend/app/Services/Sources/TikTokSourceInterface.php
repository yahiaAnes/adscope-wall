<?php

namespace App\Services\Sources;

use Closure;

interface TikTokSourceInterface
{
    /**
     * @param  Closure(array<int,array>): void  $onItems  دفعات مطبَّعة (TikTokNormalizer)
     * @param  Closure(int,int): void  $onProgress
     * @param  Closure(): bool  $shouldCancel
     * @return int|ApifyRunResult
     */
    public function fetch(string $keyword, array $filters, Closure $onItems, Closure $onProgress, Closure $shouldCancel): int|ApifyRunResult;
}
