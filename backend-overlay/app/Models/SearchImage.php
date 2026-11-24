<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SearchImage extends Model
{
    protected $fillable = [
        'user_id', 'search_id', 'ip_hash', 'path', 'original_name', 'mime', 'size', 'sha256',
        'extracted_keywords', 'model',
    ];

    protected function casts(): array
    {
        return ['extracted_keywords' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function search(): BelongsTo
    {
        return $this->belongsTo(Search::class);
    }
}
