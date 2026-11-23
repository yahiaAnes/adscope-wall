<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Ad */
class AdResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $end = $this->ended_at ?? now();
        $days = $this->started_at ? max(0, (int) round(($end->getTimestamp() - $this->started_at->getTimestamp()) / 86400)) : 0;

        return [
            'id' => $this->id,
            'pivot_id' => $this->pivot_id ?? null,
            'external_id' => $this->external_id,
            'keyword' => $this->matched_keyword ?? null,
            'page_id' => $this->page_id,
            'page_name' => $this->page_name ?: 'معلن غير معروف',
            'avatar' => $this->page_avatar_url,
            'page_url' => $this->page_url,
            'category' => $this->page_category,
            'text' => $this->ad_text ?? '',
            'title' => $this->title,
            'display_format' => $this->display_format,
            'cta_text' => $this->cta_text,
            'landing_url' => $this->landing_url,
            'ad_url' => $this->ad_url,
            'platforms' => $this->publisher_platforms ?? [],
            'is_active' => (bool) $this->is_active,
            'kind' => $this->media_type,
            'media' => $this->media ?? [],
            'thumb' => $this->thumbnail_url,
            'started_at' => $this->started_at?->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'days' => $days,
            'extra' => $this->extra,
        ];
    }
}
