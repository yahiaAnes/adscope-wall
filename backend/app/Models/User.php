<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Filament\Panel;
use Filament\Models\Contracts\FilamentUser;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'role', 'password', 'locale', 'last_login_at', 'google_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Send the email verification notification.
     *
     * @return void
     */
    public function sendEmailVerificationNotification()
    {
        $expires = now()->addMinutes(60);
        $frontendUrl = env('FRONTEND_URL', 'http://localhost:5173')
            . '/verify-email?id=' . $this->id . '&expires=' . $expires->timestamp;

        $signature = hash_hmac('sha256', $frontendUrl, config('app.key'));
        $url = $frontendUrl . '&signature=' . $signature;

        $this->notify(new \Illuminate\Auth\Notifications\VerifyEmail($url));
    }

    public function searches(): HasMany
    {
        return $this->hasMany(Search::class);
    }

    public function apifyUsage(): HasMany
    {
        return $this->hasMany(ApifyUsageEvent::class);
    }

    public function toApi(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'email' => $this->email, 'email_verified_at' => $this->email_verified_at];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role === 'boss' || $this->role === 'seller';
    }
}
