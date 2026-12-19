<?php

use Illuminate\Support\Facades\Route;
use NimbusSage\LibrenmsRrdOps\Http\Controllers\DashboardController;

Route::middleware(['web', 'auth', 'can:admin'])
    ->prefix('plugin/rrd-ops')
    ->name('rrd-ops.')
    ->group(function (): void {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
    });
