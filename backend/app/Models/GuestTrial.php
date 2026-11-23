<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestTrial extends Model
{
    protected $fillable = [
        'ip_hash', 'cookie_token_hash', 'user_agent', 'search_id',
        'converted_user_id', 'used_at', 'released_at',
    ];

    protected function casts(): array
    {
        return ['used_at' => 'datetime', 'released_at' => 'datetime'];
    }

    /** الرمز الخام يُولَّد مرة واحدة ويُرسل في الكوكي؛ لا يُخزَّن إلا hash له. */
    public ?string $plainToken = null;
}
