<?php

use Illuminate\Support\Facades\Route;
use NimbusSage\LibrenmsRrdOps\Http\Controllers\DashboardController;
use NimbusSage\LibrenmsRrdOps\Http\Controllers\DeviceController;

Route::middleware(['web', 'auth', 'can:admin'])
    ->prefix('plugin/rrd-ops')
    ->name('rrd-ops.')
    ->group(function (): void {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('device', [DeviceController::class, 'index'])->name('device');
        Route::post('device', [DeviceController::class, 'rename'])->name('device.rename');
    });
