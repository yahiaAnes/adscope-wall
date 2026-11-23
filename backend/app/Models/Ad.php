<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ad extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'media' => 'array',
            'publisher_platforms' => 'array',
            'extra' => 'array',
            'is_active' => 'boolean',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'fetched_at' => 'datetime',
        ];
    }

    /**
     * upsert() لا يطبّق الـ casts، لذلك نحوّل الأعمدة JSON إلى نص بأنفسنا.
     */
    public static function forUpsert(array $n): array
    {
        foreach (['media', 'publisher_platforms', 'extra'] as $col) {
            $n[$col] = isset($n[$col]) ? json_encode($n[$col], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        }
        $n['created_at'] = $n['updated_at'] = now()->toDateTimeString();

        return $n;
    }
}
