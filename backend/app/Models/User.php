<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Filament\Panel;
use Filament\Models\Contracts\FilamentUser;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'locale', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function searches(): HasMany
    {
        return $this->hasMany(Search::class);
    }

    public function toApi(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'email' => $this->email];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->email !== null
            && mb_strtolower($this->email) === mb_strtolower((string) config('adscope.admin_email'));
    }
}
