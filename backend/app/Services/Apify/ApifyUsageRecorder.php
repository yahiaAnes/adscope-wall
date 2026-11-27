<?php

namespace App\Services\Apify;

use App\Models\ApifyUsageEvent;
use App\Models\Search;
use App\Models\SearchStep;
use Throwable;

/** يسجّل تكلفة كل تشغيل Apify ويلخّصها لكل مستخدم / بحث. */
class ApifyUsageRecorder
{
    /**
     * يسجّل تشغيلًا واحدًا. لا يرمي أي استثناء: فشل التسجيل يجب ألا يُفشل البحث.
     *
     * @param  array|null  $run  بيانات التشغيل من Apify (اختياري)
     */
    public function record(
        string $actorKey,
        ?array $run,
        int $results,
        ?string $keyword = null,
        ?SearchStep $step = null,
        ?Search $search = null,
        ?string $error = null,
    ): ?ApifyUsageEvent {
        try {
            $run ??= [];
            $cost = ApifyCostCalculator::resolve($actorKey, $run, $results);

            return ApifyUsageEvent::create([
                'user_id' => $search?->user_id,
                'search_id' => $search?->id,
                'search_step_id' => $step?->id,
                'actor' => $actorKey,
                'actor_id' => config("adscope.pricing.actors.{$actorKey}.actor")
                    ?? ($actorKey === 'meta' ? config('adscope.apify.meta_actor') : config('adscope.apify.tiktok_actor')),
                'run_id' => $run['id'] ?? null,
                'dataset_id' => $run['defaultDatasetId'] ?? null,
                'keyword' => $keyword,
                'status' => $run['status'] ?? ($error ? 'FAILED' : null),
                'results' => max(0, $results),
                'actual_cost_usd' => $cost['actual'],
                'estimated_cost_usd' => $cost['estimated'],
                'recorded_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /** ملخّص التكلفة لبحث واحد (يُعرض في واجهة النتائج). */
    public function searchSummary(Search $search): array
    {
        $events = ApifyUsageEvent::where('search_id', $search->id)->get();

        return $this->summary($events);
    }

    /** @return array<int,float> تكلفة كل بحث: search_id => USD */
    public function costsForSearches(array $searchIds): array
    {
        if ($searchIds === []) {
            return [];
        }

        $out = [];
        $rows = ApifyUsageEvent::whereIn('search_id', $searchIds)
            ->get(['search_id', 'actual_cost_usd', 'estimated_cost_usd']);

        foreach ($rows as $row) {
            $cost = $row->actual_cost_usd ?? $row->estimated_cost_usd;
            $out[$row->search_id] = round(($out[$row->search_id] ?? 0) + $cost, 6);
        }

        return $out;
    }

    /** ملخّص التكلفة لمستخدم (إجمالي + آخر 30 يومًا). */
    public function userSummary(int $userId): array
    {
        $all = ApifyUsageEvent::where('user_id', $userId)->get();
        $last30 = $all->filter(fn ($e) => $e->recorded_at && $e->recorded_at->gte(now()->subDays(30)));

        return $this->summary($all) + [
            'last_30_days_usd' => round($last30->sum(fn ($e) => $e->cost()), 6),
            'runs_30_days' => $last30->count(),
        ];
    }

    private function summary(iterable $events): array
    {
        $byActor = [];
        $total = 0.0;
        $results = 0;
        $runs = 0;

        foreach ($events as $e) {
            $runs++;
            $cost = $e->cost();
            $total += $cost;
            $results += $e->results;

            $g = $byActor[$e->actor] ?? [
                'actor' => $e->actor,
                'label' => ApifyCostCalculator::label($e->actor),
                'runs' => 0, 'results' => 0, 'cost_usd' => 0.0,
            ];
            $g['runs']++;
            $g['results'] += $e->results;
            $g['cost_usd'] = round($g['cost_usd'] + $cost, 6);
            $byActor[$e->actor] = $g;
        }

        return [
            'total_usd' => round($total, 6),
            'runs' => $runs,
            'results' => $results,
            'by_actor' => array_values($byActor),
        ];
    }
}
