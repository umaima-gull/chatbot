<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id', 'platform', 'name', 'store_url',
        'credentials', 'status', 'last_error', 'last_synced_at',
        'site_key', 'connect_code', 'plugin_token_hash', 'script_seen_at', 'plugin_connected_at'
    ];

    // API keys database mein encrypted save hongi
    protected $casts = [
        'credentials'    => 'encrypted:array',
        'last_synced_at' => 'datetime',
                'script_seen_at'      => 'datetime',
        'plugin_connected_at' => 'datetime',
    ];

    // API response mein credentials kabhi na jayein
        protected $hidden = ['credentials', 'plugin_token_hash'];
}