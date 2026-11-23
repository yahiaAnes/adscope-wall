<?php

namespace App\Services;

use App\Jobs\RunSearchStepJob;
use App\Models\GuestTrial;
use App\Models\Search;
use App\Models\SearchImage;
use App\Models\User;

class SearchService
{
    /**
     * ينشئ البحث وخطواته (مصدر × كلمة) ويرسل Job لكل خطوة بعد الـ commit.
     * حدود التجربة المجانية تُفرض هنا على الخادم بغضّ النظر عمّا أرسلته الواجهة.
     */
    public function create(?User $user, ?GuestTrial $trial, array $data, ?SearchImage $image = null): Search
    {
        $limits = config($trial ? 'adscope.limits.trial' : 'adscope.limits.user');

        $keywords = [];
        foreach ($data['keywords'] as $k) {
            $k = trim((string) $k);
            if ($k !== '') {
                $keywords[mb_strtolower($k)] ??= $k;
            }
        }
        $keywords = array_slice(array_values($keywords), 0, $limits['max_keywords']);

        $sources = array_values(array_intersect(['ads', 'tiktok'], $data['sources'] ?? ['ads', 'tiktok']));
        $sources = $sources ?: ['ads', 'tiktok'];

        $f = $data['filters'] ?? [];
        $filters = [
            'status' => $f['status'] ?? 'all',
            'media_type' => $f['media_type'] ?? 'all',
            'sort_by' => $f['sort_by'] ?? 'mostRecent',
            'min_date' => $f['min_date'] ?? null,
            'max_date' => $f['max_date'] ?? null,
            'max_items' => $trial ? $limits['ads_per_keyword'] : (int) ($f['max_items'] ?? $limits['ads_per_keyword']),
            'max_videos' => $trial ? $limits['videos_per_keyword'] : (int) ($f['max_videos'] ?? $limits['videos_per_keyword']),
        ];

        $search = Search::create([
            'user_id' => $user?->id,
            'guest_trial_id' => $trial?->id,
            'type' => $image ? 'image' : 'keywords',
            'query_text' => mb_substr(implode('، ', $keywords), 0, 500),
            'keywords' => $keywords,
            'sources' => $sources,
            'filters' => $filters,
            'country' => 'DZ',
            'status' => 'pending',
        ]);

        $image?->update(['search_id' => $search->id]);

        $steps = [];
        foreach ($sources as $source) {
            foreach ($keywords as $keyword) {
                $steps[] = $search->steps()->create(['source' => $source, 'keyword' => $keyword]);
            }
        }
        foreach ($steps as $step) {
            RunSearchStepJob::dispatch($step->id)->afterCommit();
        }

        return $search;
    }
}
