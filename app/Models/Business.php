<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Business extends Model
{
    protected $fillable = [
        'name', 'slug', 'email', 'phone', 'status', 'plan_id',
        'trial_ends_at', 'subscription_ends_at',
    ];

    protected $casts = [
        'trial_ends_at'        => 'datetime',
        'subscription_ends_at' => 'datetime',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** Kya is business ke staff aur widget abhi kaam kar sakte hain? */
    public function hasAccess(): bool
    {
        return match ($this->status) {
            'trial'  => $this->trial_ends_at === null || $this->trial_ends_at->isFuture(),
            'active' => $this->subscription_ends_at === null || $this->subscription_ends_at->isFuture(),
            default  => false, // expired, suspended
           
            };

    }
     public function teamMembersCount(): int
    {
        return $this->users()->count();
    }

    public function knowledgeSourcesCount(): int
    {
        return KnowledgeSource::withoutGlobalScopes()->where('business_id', $this->id)->count();
    }

    public function monthlyConversationsCount(): int
    {
        return Conversation::withoutGlobalScopes()
            ->where('business_id', $this->id)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
    }

    /** $planColumn jaise 'max_knowledge_sources'. Plan na ho to koi limit nahi. */
    public function limitReached(string $planColumn, int $current): bool
    {
        $max = $this->plan?->{$planColumn};

        return $max !== null && $current >= $max;
    }
}