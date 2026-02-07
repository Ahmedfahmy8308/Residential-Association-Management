<?php

/**
 * Console Routes (Scheduler, Commands)
 */

use Illuminate\Support\Facades\Schedule;

// Auto-expire subscriptions daily
Schedule::call(function () {
    app(\App\Services\SubscriptionService::class)->markExpiredSubscriptions();
})->daily()->description('Mark expired subscriptions');
