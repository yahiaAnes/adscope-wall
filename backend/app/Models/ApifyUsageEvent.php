<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApifyUsageEvent extends Model
{
    protected $fillable = [
        'user_id', 'search_id', 'search_step_id', 'actor', 'actor_id', 'run_id', 'dataset_id',
        'keyword', 'status', 'results', 'actual_cost_usd', 'estimated_cost_usd', 'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'results' => 'integer',
            'actual_cost_usd' => 'float',
            'estimated_cost_usd' => 'float',
            'recorded_at' => 'datetime',
        ];
    }

    /** التكلفة المعتمدة: الفعلية إن وُجدت، وإلا التقدير. */
    public function cost(): float
    {
        return $this->actual_cost_usd ?? $this->estimated_cost_usd;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function search(): BelongsTo
    {
        return $this->belongsTo(Search::class);
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(SearchStep::class, 'search_step_id');
    }
}
