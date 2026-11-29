<?php

namespace App\Models;

use App\Events\MessageCreated;
use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'conversation_id', 'sender_type', 'sender_id', 'body'];

    protected static function booted(): void
    {
        // Har naye message par real-time event
        static::created(function (Message $message) {
            event(new MessageCreated($message));
        });
    }
}