<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Search extends Model
{
    protected $fillable = [
        'user_id', 'guest_trial_id', 'type', 'query_text', 'keywords', 'sources', 'filters',
        'country', 'status', 'error_message', 'ads_count', 'videos_count', 'started_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'sources' => 'array',
            'filters' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function steps(): HasMany
    {
        return $this->hasMany(SearchStep::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(SearchImage::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function guestTrial(): BelongsTo
    {
        return $this->belongsTo(GuestTrial::class);
    }

    public function isCancelled(): bool
    {
        return static::whereKey($this->id)->value('status') === 'cancelled';
    }

    public function markRunning(): void
    {
        static::whereKey($this->id)->where('status', 'pending')
            ->update(['status' => 'running', 'started_at' => now()]);
    }

    /**
     * يُستدعى بعد انتهاء كل خطوة. آمن لو استُدعي من أكثر من worker في نفس الوقت.
     */
    public function refreshStatus(): void
    {
        $counts = [
            'ads_count' => DB::table('search_ads')->where('search_id', $this->id)->count(),
            'videos_count' => DB::table('search_tiktok_videos')->where('search_id', $this->id)->count(),
        ];

        if (static::whereKey($this->id)->value('status') === 'cancelled') {
            static::whereKey($this->id)->update($counts);

            return;
        }

        if ($this->steps()->whereIn('status', ['pending', 'running'])->exists()) {
            static::whereKey($this->id)->update($counts);

            return;
        }

        $ok = $this->steps()->where('status', 'completed')->count();
        $firstFailed = $this->steps()->where('status', 'failed')->orderBy('id')->first();
        $status = ($ok === 0 && $firstFailed) ? 'failed' : 'completed';

        static::whereKey($this->id)->update($counts + [
            'status' => $status,
            'error_message' => $status === 'failed' ? $firstFailed->error : null,
            'completed_at' => now(),
        ]);

        // فشل البحث بسبب المزوّد: لا تُحرق تجربة الزائر المجانية
        if ($status === 'failed' && $this->guest_trial_id) {
            GuestTrial::whereKey($this->guest_trial_id)->update(['released_at' => now()]);
        }
    }
}
