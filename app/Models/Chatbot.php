<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Chatbot extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id', 'store_id', 'name', 'welcome_message', 'language',
        'tone', 'instructions', 'brand_color', 'is_enabled', 'human_handoff_enabled',
    ];

    protected $casts = [
        'is_enabled'            => 'boolean',
        'human_handoff_enabled' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Chatbot $bot) {
            $bot->public_key = $bot->public_key ?: 'cb_' . Str::lower(Str::random(32));
        });
    }
}