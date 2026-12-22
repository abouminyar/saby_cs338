<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\DeviceController as AdminDeviceController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Live\AdminFeedController;
use App\Http\Controllers\Live\ChildStatusController;
use App\Http\Controllers\Live\DeviceLiveController;
use App\Http\Controllers\Live\SeizureFeedController;
use App\Http\Controllers\Parent\ChildController;
use App\Http\Controllers\Parent\DashboardController;
use App\Http\Controllers\Parent\DeviceLinkController;
use App\Http\Controllers\Parent\SeizureLogController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();

    return $user instanceof User ? redirect()->route($user->role->homeRoute()) : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:register')->name('register.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Parent area (UI-03 .. UI-05)
    Route::middleware('role:parent')->name('parent.')->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/seizures', [SeizureLogController::class, 'index'])->name('seizures');
        Route::patch('/seizures/{seizureEvent}/note', [SeizureLogController::class, 'updateNote'])->name('seizures.note');
        Route::get('/children/create', [ChildController::class, 'create'])->name('children.create');
        Route::post('/children', [ChildController::class, 'store'])->name('children.store');
        Route::get('/device', [DeviceLinkController::class, 'create'])->name('device');
        Route::post('/device', [DeviceLinkController::class, 'store'])->name('device.link');
    });

    // Admin area (UI-06 .. UI-08)
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', OverviewController::class)->name('overview');
        Route::get('/users', [UserController::class, 'index'])->name('users');
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/devices', [AdminDeviceController::class, 'index'])->name('devices');
    });

    // JSON endpoints polled by Alpine components (session-authenticated)
    Route::prefix('live')->name('live.')->group(function (): void {
        Route::get('/children/{child}/status', ChildStatusController::class)->name('child.status');
        Route::get('/seizures', SeizureFeedController::class)->middleware('role:parent')->name('seizures');
        Route::get('/devices/{device}', [DeviceLiveController::class, 'show'])->name('device');
        Route::post('/devices/{device}/test', [DeviceLiveController::class, 'test'])->name('device.test');
        Route::post('/devices/{device}/stop', [DeviceLiveController::class, 'stop'])->name('device.stop');
        Route::post('/devices/{device}/monitoring', [DeviceLiveController::class, 'monitoring'])->name('device.monitoring');
        Route::post('/devices/{device}/wifi', [DeviceLiveController::class, 'wifi'])->name('device.wifi');
        Route::get('/admin/devices', [AdminFeedController::class, 'devices'])->middleware('role:admin')->name('admin.devices');
        Route::get('/admin/stats', [AdminFeedController::class, 'stats'])->middleware('role:admin')->name('admin.stats');
    });
});
