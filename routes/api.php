<?php

use App\Http\Controllers\Api\BulkDispatchController;
use App\Http\Controllers\Api\ProviderWebhookController;
use App\Http\Controllers\Api\SubscriberNotificationController;
use Illuminate\Support\Facades\Route;

Route::post('/notifications/bulk', BulkDispatchController::class)
    ->middleware('idempotent')
    ->name('notifications.bulk');

Route::get('/subscribers/{subscriberId}/notifications', SubscriberNotificationController::class)
    ->name('subscribers.notifications');

Route::post('/webhooks/providers/{provider}', ProviderWebhookController::class)
    ->name('webhooks.providers');
