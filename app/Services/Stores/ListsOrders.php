<?php

namespace App\Services\Stores;

use Illuminate\Support\Carbon;

interface ListsOrders
{
    /**
     * Naye se purane orders. $since ho to sirf us ke baad badle hue.
     * Har order: external_id, number, status, status_label, payment, total, currency,
     * customer_name, customer_email, items, placed_at
     */
    public function listOrders(?Carbon $since = null): iterable;
}