<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MonitorController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\SiteController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MonitorStatsController;

Route::prefix('v1')->group(function () {

    Route::post('/auth/register', [AuthController::class, 'register'])
        ->middleware('throttle:10,1');

    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1');

    Route::middleware('auth:sanctum')->group(function () {

        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);

        Route::prefix('organizations/{organization}')
            ->scopeBindings()
            ->group(function () {

                // Sites
                Route::get('sites', [SiteController::class, 'index'])->name('sites.index');
                Route::post('sites', [SiteController::class, 'store'])->name('sites.store');
                Route::get('sites/{site}', [SiteController::class, 'show'])->name('sites.show');
                Route::delete('sites/{site}', [SiteController::class, 'destroy'])->name('sites.destroy');

                // Monitors
                Route::get('monitors', [MonitorController::class, 'index'])->name('monitors.index');
                Route::post('monitors', [MonitorController::class, 'store'])->name('monitors.store');
                Route::get('monitors/{monitor}', [MonitorController::class, 'show'])->name('monitors.show');
                Route::match(['put', 'patch'], 'monitors/{monitor}', [MonitorController::class, 'update'])->name('monitors.update');
                Route::delete('monitors/{monitor}', [MonitorController::class, 'destroy'])->name('monitors.destroy');

                Route::get('overview', [MonitorStatsController::class, 'overview'])->name('overview');
                Route::get('monitors/{monitor}/stats', [MonitorStatsController::class, 'show'])->name('monitors.stats');
            });
    });
});
