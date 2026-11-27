<?php

namespace App\Services;

use App\Http\Resources\AdResource;
use App\Http\Resources\TikTokVideoResource;
use App\Models\Ad;
use App\Models\Search;
use App\Models\TikTokVideo;
use App\Services\Apify\ApifyUsageRecorder;
use Illuminate\Support\Facades\DB;

/**
 * شكل الاستجابة الموحّد للبحث: بيانات البحث + دفعة جديدة من الإعلانات والفيديوهات.
 * الواجهة ترسل آخر pivot_id استلمته (after) فتصلها الجديد فقط (نتائج حيّة).
 */
class SearchResults
{
    private const PAGE = 200;

    public function __construct(private ApifyUsageRecorder $usage)
    {
    }

    public function payload(Search $search, int $adsAfter = 0, int $videosAfter = 0): array
    {
        return [
            'search' => $this->meta($search),
            'ads' => $this->ads($search, $adsAfter),
            'videos' => $this->videos($search, $videosAfter),
        ];
    }

    public function meta(Search $search): array
    {
        $steps = $search->steps()->orderBy('id')->get();
        $done = ['completed', 'failed', 'skipped', 'cancelled'];
        $progress = $steps->isEmpty() ? 0 : (int) round(
            $steps->avg(fn ($s) => in_array($s->status, $done, true) ? 100 : $s->progress)
        );

        return [
            'id' => $search->id,
            'type' => $search->type,
            'demo' => $this->isDemo($search),
            'status' => $search->status,
            'keywords' => $search->keywords,
            'sources' => $search->sources,
            'filters' => $search->filters,
            'ads_count' => $search->ads_count,
            'videos_count' => $search->videos_count,
            'progress' => $progress,
            'cost' => $this->usage->searchSummary($search),
            'error' => $search->error_message,
            'steps' => $steps->map(fn ($s) => [
                'id' => $s->id, 'source' => $s->source, 'keyword' => $s->keyword,
                'status' => $s->status, 'progress' => $s->progress, 'items' => $s->items_count, 'error' => $s->error,
            ])->values(),
            'created_at' => $search->created_at?->toIso8601String(),
            'started_at' => $search->started_at?->toIso8601String(),
            'completed_at' => $search->completed_at?->toIso8601String(),
        ];
    }

    /**
     * Did this search's results come from the fake source? (their ids start with "fake-")
     * We inspect the stored results, not the config, because the queue worker may be
     * running with old settings while the web server reads the new ones.
     */
    private function isDemo(Search $search): bool
    {
        return DB::table('search_ads')
            ->join('ads', 'ads.id', '=', 'search_ads.ad_id')
            ->where('search_ads.search_id', $search->id)
            ->where('ads.external_id', 'like', 'fake-%')
            ->exists()
            || DB::table('search_tiktok_videos as s')
                ->join('tiktok_videos as t', 't.id', '=', 's.tiktok_video_id')
                ->where('s.search_id', $search->id)
                ->where('t.external_id', 'like', 'fake-%')
                ->exists();
    }

    private function ads(Search $search, int $after): array
    {
        $rows = Ad::query()
            ->join('search_ads', 'search_ads.ad_id', '=', 'ads.id')
            ->where('search_ads.search_id', $search->id)
            ->where('search_ads.id', '>', $after)
            ->orderBy('search_ads.id')
            ->limit(self::PAGE)
            ->select('ads.*', 'search_ads.id as pivot_id', 'search_ads.matched_keyword')
            ->get();

        return [
            'data' => AdResource::collection($rows)->resolve(),
            'last_id' => (int) ($rows->last()?->pivot_id ?? $after),
            'has_more' => $rows->count() === self::PAGE,
        ];
    }

    private function videos(Search $search, int $after): array
    {
        $rows = TikTokVideo::query()
            ->join('search_tiktok_videos as stv', 'stv.tiktok_video_id', '=', 'tiktok_videos.id')
            ->where('stv.search_id', $search->id)
            ->where('stv.id', '>', $after)
            ->orderBy('stv.id')
            ->limit(self::PAGE)
            ->select('tiktok_videos.*', 'stv.id as pivot_id', 'stv.matched_keyword')
            ->get();

        return [
            'data' => TikTokVideoResource::collection($rows)->resolve(),
            'last_id' => (int) ($rows->last()?->pivot_id ?? $after),
            'has_more' => $rows->count() === self::PAGE,
        ];
    }
}
