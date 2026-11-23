<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
