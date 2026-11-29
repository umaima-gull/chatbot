<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Ticket extends Model
{
    use BelongsToBusiness;

    public const STATUSES = ['open', 'pending', 'in_progress', 'resolved', 'closed'];

    protected $fillable = [
        'business_id', 'customer_id', 'conversation_id', 'assigned_user_id',
        'number', 'subject', 'description', 'priority', 'status',
    ];

    protected static function booted(): void
    {
        static::creating(function (Ticket $t) {
            $t->number = $t->number ?: 'TKT-' . strtoupper(Str::random(8));
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class);
    }
}