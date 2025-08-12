<?php

use App\Domains\Loans\Http\Controllers\LoanAnalyzerController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web'])->group(function () {
    Route::get('/loan-analyzer', [LoanAnalyzerController::class, 'create'])->name('loan-analyzer.create');
    Route::post('/loan-analyzer', [LoanAnalyzerController::class, 'store'])->name('loan-analyzer.store');
});
