<?php

namespace App\Services\Sources;

use Closure;

/** مصدر إعلانات ميتا الحقيقي عبر Apify (مكتبة إعلانات فيسبوك، الجزائر). */
final class MetaAdLibrarySource implements AdSourceInterface
{
    public const COST_ACTOR = 'meta';

    public function __construct(private ApifyClient $apify)
    {
    }

    public function fetch(string $keyword, array $filters, Closure $onItems, Closure $onProgress, Closure $shouldCancel): ApifyRunResult
    {
        $max = (int) ($filters['max_items'] ?? 30);

        $input = [
            'maxItems' => $max,
            'query' => $keyword,
            'country' => 'DZ',
            'category' => 'all',
            'mediaType' => $filters['media_type'] ?? 'all',
            'sortBy' => $filters['sort_by'] ?? 'mostRecent',
            'activeStatus' => $filters['status'] ?? 'all',
            'fetchDetails' => false,
        ];
        if (! empty($filters['min_date'])) {
            $input['minDate'] = $filters['min_date'];
        }
        if (! empty($filters['max_date'])) {
            $input['maxDate'] = $filters['max_date'];
        }

        return $this->apify->runAndStream(
            config('adscope.apify.meta_actor'),
            $input,
            function (array $raw) use ($onItems) {
                $rows = [];
                foreach ($raw as $r) {
                    if (is_array($r) && ($n = MetaAdNormalizer::normalize($r))) {
                        $rows[] = $n;
                    }
                }
                if ($rows) {
                    $onItems($rows);
                }
            },
            $onProgress,
            $shouldCancel,
            $max,
        );
    }
}
