<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Store;
use App\Services\Stores\ListsOrders;
use App\Services\Stores\StoreConnector;
use App\Services\Stores\StoreException;
use Illuminate\Support\Carbon;

class OrderSync
{
    /** Store ke naye aur badle hue orders save karta hai. Kitne aaye, wo wapas karta hai. */
    public function sync(Store $store): int
    {
        $client = StoreConnector::for($store);

        if (! $client instanceof ListsOrders) {
            throw new StoreException('Order sync is not available for this type of store yet.');
        }

        $started = now();
        // 5 minute peeche se, taake koi order beech mein reh na jaye
        $since = $store->last_synced_at?->copy()->subMinutes(5);
        $count = 0;

        foreach ($client->listOrders($since) as $data) {
            // Queue mein login user nahi, is liye business_id khud lagate hain
            Order::withoutGlobalScopes()->updateOrCreate(
                ['store_id' => $store->id, 'external_id' => $data['external_id']],
                array_merge($data, [
                    'business_id' => $store->business_id,
                    'placed_at'   => $data['placed_at'] ? Carbon::parse($data['placed_at'])->utc() : null,
                ])
            );

            $count++;
        }

        $store->update(['last_synced_at' => $started, 'last_error' => null]);

        return $count;
    }
}