<?php

use App\Http\Controllers\Api\CarController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\CarValueController;
use App\Http\Controllers\Api\ServiceRecallController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Protected API routes
Route::middleware('auth:sanctum')->group(function () {
    // Car routes
    Route::apiResource('cars', CarController::class);

    // Loan routes
    Route::apiResource('loans', LoanController::class);
    Route::get('loans/{id}/underwater', [LoanController::class, 'checkUnderwater']);
    Route::get('loans/{id}/payoff', [LoanController::class, 'calculatePayoff']);

    // Car Value routes
    Route::apiResource('car-values', CarValueController::class);
    Route::post('car-values/{id}/estimate', [CarValueController::class, 'estimateFutureValue']);
    Route::get('car-values/{id}/history', [CarValueController::class, 'getValueHistory']);

    // Service Recall routes
    Route::apiResource('service-recalls', ServiceRecallController::class);
    Route::put('service-recalls/{id}/resolve', [ServiceRecallController::class, 'markAsResolved']);
    Route::get('service-recalls/unresolved', [ServiceRecallController::class, 'getUnresolved']);
    Route::get('service-recalls/by-severity', [ServiceRecallController::class, 'getBySeverity']);
});
