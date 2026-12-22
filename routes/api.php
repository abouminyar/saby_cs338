<?php

declare(strict_types=1);

use App\Http\Controllers\Api\DeviceIngestController;
use Illuminate\Support\Facades\Route;

// Sensor unit / classifier -> server. Authenticated by device code + key (NFR-04).
// The limiter runs first so that failed key attempts are rate-limited too.
Route::prefix('v1/device')->middleware(['throttle:device', 'device'])->group(function (): void {
    Route::post('/classifications', [DeviceIngestController::class, 'classification'])->name('api.device.classifications');
});
