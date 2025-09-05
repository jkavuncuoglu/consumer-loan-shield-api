<?php

use App\Domain\Cars\Presentation\Http\Controllers\CarValueEstimatorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/tools/car-value-estimator', [CarValueEstimatorController::class, 'create'])
        ->name('car-value-estimator.create');
    
    Route::post('/tools/car-value-estimator', [CarValueEstimatorController::class, 'store'])
        ->name('car-value-estimator.store');
});