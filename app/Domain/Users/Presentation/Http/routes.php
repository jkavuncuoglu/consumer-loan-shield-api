<?php

use Illuminate\Support\Facades\Route;
use App\Domain\Users\Presentation\Http\Controllers\WaitlistController;

Route::middleware('web')->group(function () {
    Route::post('/waitlist', [WaitlistController::class, 'store'])->name('waitlist.store');
});
