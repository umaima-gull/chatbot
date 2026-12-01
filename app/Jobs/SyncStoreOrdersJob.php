<?php

namespace App\Jobs;

use App\Models\Store;
use App\Services\OrderSync;
use App\Services\Stores\StoreException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

class SyncStoreOrdersJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 300;
    public int $uniqueFor = 600; // ek store ka sync ek waqt mein ek hi

    public function __construct(public int $storeId) {}

    public function uniqueId(): string
    {
        return (string) $this->storeId;
    }

    public function handle(OrderSync $sync): void
    {
        $store = Store::withoutGlobalScopes()->find($this->storeId);

        if (! $store) {
            return;
        }

        try {
            $sync->sync($store);
        } catch (StoreException $e) {
            $store->update(['last_error' => Str::limit($e->getMessage(), 490)]);
        }
    }
}