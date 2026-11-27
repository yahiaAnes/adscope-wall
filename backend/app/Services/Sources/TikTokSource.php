<?php

namespace App\Services\Sources;

use Closure;

/** مصدر فيديوهات تيك توك الحقيقي عبر Apify. */
final class TikTokSource implements TikTokSourceInterface
{
    public const COST_ACTOR = 'tiktok';

    public function __construct(private ApifyClient $apify)
    {
    }

    public function fetch(string $keyword, array $filters, Closure $onItems, Closure $onProgress, Closure $shouldCancel): ApifyRunResult
    {
        $max = (int) ($filters['max_videos'] ?? 12);

        $template = config('adscope.apify.tiktok_input_template');
        $decoded = $template ? json_decode($template, true) : null;

        $input = is_array($decoded)
            ? TikTokNormalizer::fillTemplate($decoded, ['keywords' => [$keyword], 'query' => $keyword, 'max' => $max])
            : ['keywords' => [$keyword], 'maxVideosPerKeyword' => $max, 'maxVideosTotal' => $max];

        return $this->apify->runAndStream(
            config('adscope.apify.tiktok_actor'),
            $input,
            function (array $raw) use ($onItems) {
                $rows = [];
                foreach ($raw as $r) {
                    if (is_array($r) && ($n = TikTokNormalizer::normalize($r))) {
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
