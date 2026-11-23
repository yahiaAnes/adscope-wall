<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TikTokVideo extends Model
{
    protected $table = 'tiktok_videos';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'posted_at' => 'datetime',
            'oembed_checked_at' => 'datetime',
            'fetched_at' => 'datetime',
        ];
    }

    public static function forUpsert(array $n): array
    {
        $n['created_at'] = $n['updated_at'] = now()->toDateTimeString();

        return $n;
    }
}
