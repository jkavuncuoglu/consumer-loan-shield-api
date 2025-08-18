<?php

use App\Domains\Garage\Http\Controllers\GarageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified', 'permission:subscription-view'])->group(function () {
    Route::get('/garage', [GarageController::class, 'index'])->name('garage.index');
    Route::post('/garage', [GarageController::class, 'store'])->name('garage.store');
    Route::delete('/garage/{id}', [GarageController::class, 'destroy'])->name('garage.destroy');
});
