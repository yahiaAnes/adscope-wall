<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SearchStep extends Model
{
    protected $fillable = [
        'search_id', 'source', 'keyword', 'status', 'progress', 'items_count', 'error', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function search(): BelongsTo
    {
        return $this->belongsTo(Search::class);
    }
}
