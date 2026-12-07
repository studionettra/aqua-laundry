<?php

use App\Http\Controllers\OrderTrackingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('orders/{order_code}', [OrderTrackingController::class, 'showApi'])
        ->where('order_code', '[A-Za-z0-9\-_]{3,50}')
        ->middleware('throttle:20,1')
        ->name('orders.track');

    Route::get('store-profile', [OrderTrackingController::class, 'storeProfileApi'])
        ->middleware('throttle:60,1')
        ->name('store-profile');
});
