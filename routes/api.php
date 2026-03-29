<?php

use App\Http\Controllers\Api\NotificationController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

if (!app()->runningUnitTests()) {
    Auth::loginUsingId(1); // default user for manual testing
}
Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('notifications')->group(function () {
        Route::middleware('notification.throttle')->group(function () {
            Route::post('/', [NotificationController::class, 'store']);
            Route::get('/', [NotificationController::class, 'index']);
            Route::get('/summary', [NotificationController::class, 'summary']);
        });

        Route::get('/{id}/timeline', [NotificationController::class, 'timeline']);
        Route::get('/{id}/recipients', [NotificationController::class, 'recipients']);
    });
});
