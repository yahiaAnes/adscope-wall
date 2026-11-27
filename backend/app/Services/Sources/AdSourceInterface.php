<?php

namespace App\Services\Sources;

use Closure;

/**
 * واجهة موحّدة لمصدر إعلانات ميتا. بدّل المزوّد (Apify / مزوّد آخر / fake)
 * دون لمس باقي الكود.
 */
interface AdSourceInterface
{
    /**
     * @param  Closure(array<int,array>): void  $onItems  يُستدعى بدفعات من الإعلانات المطبَّعة (MetaAdNormalizer)
     * @param  Closure(int,int): void  $onProgress  (نسبة 0-100، عدد المستلم)
     * @param  Closure(): bool  $shouldCancel
     * @return int|ApifyRunResult مجموع ما استُلم (والمصادر الحقيقية ترجع تفاصيل التشغيل لحساب التكلفة)
     *
     * @throws SourceException
     * @throws SearchCancelledException
     */
    public function fetch(string $keyword, array $filters, Closure $onItems, Closure $onProgress, Closure $shouldCancel): int|ApifyRunResult;
}
