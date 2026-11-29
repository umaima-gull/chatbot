<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasRoles;

    // Itni der se zyada heartbeat na aaye to agent offline maana jata hai
    public const PRESENCE_WINDOW_MINUTES = 5;

    protected $fillable = [
        'business_id', 'name', 'email', 'password', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
            'is_available'      => 'boolean',
            'last_seen_at'      => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function scopeAvailableForChat(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('is_available', true)
            ->where('last_seen_at', '>=', now()->subMinutes(self::PRESENCE_WINDOW_MINUTES));
    }

    public function getOnlineAttribute(): bool
    {
        return (bool) $this->is_active
            && (bool) $this->is_available
            && $this->last_seen_at !== null
            && $this->last_seen_at->gte(now()->subMinutes(self::PRESENCE_WINDOW_MINUTES));
    }
}