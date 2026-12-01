<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id', 'store_id', 'external_id', 'number', 'status', 'status_label', 'payment',
        'total', 'currency', 'customer_name', 'customer_email', 'items', 'placed_at',
    ];

    protected $casts = [
        'items'     => 'array',
        'total'     => 'decimal:2',
        'placed_at' => 'datetime',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}