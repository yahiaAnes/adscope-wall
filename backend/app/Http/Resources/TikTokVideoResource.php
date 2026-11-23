<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\TikTokVideo */
class TikTokVideoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pivot_id' => $this->pivot_id ?? null,
            'external_id' => $this->external_id,
            'keyword' => $this->matched_keyword ?? null,
            'url' => $this->video_url,
            'author' => $this->oembed_author ?: $this->author_username,
            'caption' => $this->oembed_title ?: ($this->description ?? ''),
            'cover' => $this->oembed_thumb ?: $this->cover_url,
            'views' => (int) $this->play_count,
            'likes' => (int) $this->like_count,
            'comments' => (int) $this->comment_count,
            'shares' => (int) $this->share_count,
            'posted_at' => $this->posted_at?->toIso8601String(),
            'verified' => $this->oembed_status === 'ok',
        ];
    }
}
