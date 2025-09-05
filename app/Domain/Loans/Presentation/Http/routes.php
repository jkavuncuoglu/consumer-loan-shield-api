<?php

use App\Domain\Loans\Presentation\Http\Controllers\LoanAnalyzerController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/tools/loan-analyzer', [LoanAnalyzerController::class, 'create'])
        ->name('loan-analyzer.create');
    
    Route::post('/tools/loan-analyzer', [LoanAnalyzerController::class, 'store'])
        ->name('loan-analyzer.store');
});