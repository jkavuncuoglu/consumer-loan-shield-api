<?php

use App\Domain\Users\Presentation\Http\Controllers\WaitlistController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    Route::post('/waitlist', [WaitlistController::class, 'store'])->name('waitlist.store');
});
