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
    ];

    // API keys database mein encrypted save hongi
    protected $casts = [
        'credentials'    => 'encrypted:array',
        'last_synced_at' => 'datetime',
    ];

    // API response mein credentials kabhi na jayein
    protected $hidden = ['credentials'];
}