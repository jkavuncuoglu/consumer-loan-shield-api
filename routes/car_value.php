<?php

use App\Domains\Cars\Http\Controllers\CarValueEstimatorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web'])->group(function () {
    Route::get('/car-value-estimator', [CarValueEstimatorController::class, 'create'])->name('car-value.create');
    Route::post('/car-value-estimator', [CarValueEstimatorController::class, 'store'])->name('car-value.store');
});
