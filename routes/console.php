<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Jobs\SyncStoreOrdersJob;
use App\Models\Store;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
Schedule::call(function () {
    Store::whereIn('platform', ['shopify', 'woocommerce'])
        ->where('status', 'connected')
        ->pluck('id')
        ->each(fn ($id) => SyncStoreOrdersJob::dispatch($id));
})->everyFiveMinutes()->name('sync-store-orders');
