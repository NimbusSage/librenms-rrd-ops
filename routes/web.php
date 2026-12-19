<?php

use Illuminate\Support\Facades\Route;
use NimbusSage\LibrenmsRrdOps\Http\Controllers\CacheController;
use NimbusSage\LibrenmsRrdOps\Http\Controllers\DashboardController;
use NimbusSage\LibrenmsRrdOps\Http\Controllers\DeviceController;
use NimbusSage\LibrenmsRrdOps\Http\Controllers\MaintenanceController;

Route::middleware(['web', 'auth', 'can:admin'])
    ->prefix('plugin/rrd-ops')
    ->name('rrd-ops.')
    ->group(function (): void {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('device', [DeviceController::class, 'index'])->name('device');
        Route::post('device', [DeviceController::class, 'rename'])->name('device.rename');
        Route::get('maintenance', [MaintenanceController::class, 'index'])->name('maintenance');
        Route::post('maintenance/purge', [MaintenanceController::class, 'purge'])->name('maintenance.purge');
        Route::post('cache/flush-all', [CacheController::class, 'flushAll'])->name('cache.flush-all');
        Route::post('cache/device/{device}/{operation}', [CacheController::class, 'device'])
            ->whereIn('operation', ['flush', 'suspend', 'resume'])
            ->whereNumber('device')
            ->name('cache.device');
    });
