<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('business.{businessId}', function ($user, $businessId) {
    return (int) $user->business_id === (int) $businessId;
});
