<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\Search;
use App\Models\SearchStep;
use App\Models\TikTokVideo;
use App\Services\Apify\ApifyUsageRecorder;
use App\Services\Sources\AdSourceInterface;
use App\Services\Sources\ApifyRunResult;
use App\Services\Sources\MetaAdLibrarySource;
use App\Services\Sources\SearchCancelledException;
use App\Services\Sources\SourceException;
use App\Services\Sources\TikTokSource;
use App\Services\Sources\TikTokSourceInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

/** ينفّذ خطوة واحدة (مصدر × كلمة) ويخزّن النتائج أولًا بأول ليراها المستخدم مباشرة. */
class SearchOrchestrator
{
    public function __construct(
        private AdSourceInterface $ads,
        private TikTokSourceInterface $tiktok,
        private TikTokOEmbed $oembed,
        private ApifyUsageRecorder $usage,
    ) {
    }

    public function runStep(SearchStep $step): void
    {
        $search = $step->search;

        if ($search->isCancelled()) {
            $step->update(['status' => 'skipped', 'finished_at' => now()]);
            $search->refreshStatus();

            return;
        }

        $step->update(['status' => 'running', 'started_at' => now(), 'progress' => 3]);
        $search->markRunning();

        try {
            $count = $step->source === 'ads'
                ? $this->runAds($search, $step)
                : $this->runVideos($search, $step);

            $step->update(['status' => 'completed', 'progress' => 100, 'items_count' => $count, 'finished_at' => now()]);
        } catch (SearchCancelledException $e) {
            $step->update(['status' => 'cancelled', 'finished_at' => now()]);
            $this->recordUsage($search, $step, $e->apifyRun, (int) $step->items_count);
        } catch (SourceException $e) {
            $step->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500), 'finished_at' => now()]);
            $this->recordUsage($search, $step, $e->apifyRun, (int) $step->items_count);
        } catch (Throwable $e) {
            report($e);
            $step->update(['status' => 'failed', 'error' => 'حدث خطأ غير متوقع أثناء الجلب.', 'finished_at' => now()]);
        }

        $search->refreshStatus();
    }

    /** تسجيل التكلفة عند فشل/إلغاء الخطوة: Apify تقاضي التكلفة على أي حال. */
    private function recordUsage(Search $search, SearchStep $step, ?array $run, int $items): void
    {
        if (config('adscope.source') !== 'apify') {
            return;
        }

        $this->usage->record(
            $step->source === 'ads' ? MetaAdLibrarySource::COST_ACTOR : TikTokSource::COST_ACTOR,
            $run,
            $items,
            $step->keyword,
            $step,
            $search,
        );
    }

    private function progress(SearchStep $step): \Closure
    {
        return fn (int $p, int $c) => SearchStep::whereKey($step->id)->update(['progress' => $p, 'items_count' => $c]);
    }

    private function cancelCheck(Search $search): \Closure
    {
        return fn () => $search->isCancelled();
    }

    private function runAds(Search $search, SearchStep $step): int
    {
        $stored = 0;

        $result = $this->ads->fetch(
            $step->keyword,
            $search->filters ?? [],
            function (array $items) use ($search, $step, &$stored) {
                $stored += $this->storeAds($search, $step->keyword, $items, $stored);
            },
            $this->progress($step),
            $this->cancelCheck($search),
        );

        $this->recordUsageForResult($search, $step, $result, $stored);

        return $stored;
    }

    private function storeAds(Search $search, string $keyword, array $items, int $rankOffset): int
    {
        $rows = array_map(fn ($n) => Ad::forUpsert($n), $items);
        $update = array_values(array_diff(array_keys($rows[0]), ['platform', 'external_id', 'created_at']));
        Ad::upsert($rows, ['platform', 'external_id'], $update);

        $ids = Ad::where('platform', 'meta')
            ->whereIn('external_id', array_column($rows, 'external_id'))
            ->pluck('id', 'external_id');

        $pivot = [];
        foreach ($rows as $i => $row) {
            if ($id = $ids[$row['external_id']] ?? null) {
                $pivot[] = ['search_id' => $search->id, 'ad_id' => $id, 'matched_keyword' => $keyword, 'rank' => $rankOffset + $i];
            }
        }

        // unique(search_id, ad_id): الإعلان الذي ظهر مع كلمة أخرى لا يتكرر
        return $pivot ? DB::table('search_ads')->insertOrIgnore($pivot) : 0;
    }

    private function runVideos(Search $search, SearchStep $step): int
    {
        $stored = 0;

        $result = $this->tiktok->fetch(
            $step->keyword,
            $search->filters ?? [],
            function (array $items) use ($search, $step, &$stored) {
                $stored += $this->storeVideos($search, $step->keyword, $items, $stored);
            },
            $this->progress($step),
            $this->cancelCheck($search),
        );

        $this->recordUsageForResult($search, $step, $result, $stored);

        return $stored;
    }

    /** المصادر الحقيقية ترجع ApifyRunResult، والوهمية ترجع int فقط. */
    private function recordUsageForResult(Search $search, SearchStep $step, int|ApifyRunResult $result, int $stored): void
    {
        if (config('adscope.source') !== 'apify') {
            return;
        }

        $run = $result instanceof ApifyRunResult ? $result->run : null;
        $count = $result instanceof ApifyRunResult ? $result->fetched : $result;

        $this->usage->record(
            $step->source === 'ads' ? MetaAdLibrarySource::COST_ACTOR : TikTokSource::COST_ACTOR,
            $run,
            (int) $count,
            $step->keyword,
            $step,
            $search,
        );
    }

    private function storeVideos(Search $search, string $keyword, array $items, int $rankOffset): int
    {
        $rows = array_map(fn ($n) => TikTokVideo::forUpsert($n), $items);
        $update = array_values(array_diff(array_keys($rows[0]), ['external_id', 'created_at']));
        TikTokVideo::upsert($rows, ['external_id'], $update);

        $ids = TikTokVideo::whereIn('external_id', array_column($rows, 'external_id'))->pluck('id', 'external_id');

        // التحقق عبر oEmbed قبل العرض: المحذوفة لا تظهر أبدًا (الـ feed لا يسمح بسحب عنصر بعد إرساله).
        // في الوضع التجريبي المعرّفات وهمية فنتخطّى التحقق.
        if (config('adscope.source') !== 'fake') {
            $this->oembed->enrich($ids->values()->all());
        }
        $gone = TikTokVideo::whereIn('id', $ids->values())->where('oembed_status', 'gone')->pluck('id')->flip();

        $pivot = [];
        foreach ($rows as $i => $row) {
            $id = $ids[$row['external_id']] ?? null;
            if ($id && ! isset($gone[$id])) {
                $pivot[] = ['search_id' => $search->id, 'tiktok_video_id' => $id, 'matched_keyword' => $keyword, 'rank' => $rankOffset + $i];
            }
        }

        return $pivot ? DB::table('search_tiktok_videos')->insertOrIgnore($pivot) : 0;
    }
}
