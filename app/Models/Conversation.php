<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id', 'chatbot_id', 'customer_id', 'assigned_user_id',
        'channel', 'status', 'session_token_hash', 'last_message_at',
    ];

    protected $hidden = ['session_token_hash'];

    protected $casts = ['last_message_at' => 'datetime'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}