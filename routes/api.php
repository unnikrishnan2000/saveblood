<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthenticationController;
use App\Http\Controllers\BloodBankController;
use App\Http\Controllers\RefrigeratorController;
use App\Http\Controllers\TemperatureLogController;
use App\Http\Controllers\BloodBagController;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');
Route::post('registration', [AuthenticationController::class, 'registration']);
Route::post('login', [AuthenticationController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    // Read-only endpoints (accessible by anyone with blood-bags.view permission)
    Route::middleware('permission:blood-bags.view')->group(function () {
        Route::get('dashboard', [AuthenticationController::class, 'dashboard']);
        Route::get('blood-banks', [BloodBankController::class, 'index']);
        Route::get('blood-banks/{id}', [BloodBankController::class, 'show']);
        
        Route::get('refrigerators', [RefrigeratorController::class, 'index']);
        Route::get('refrigerators/{id}/analytics', [RefrigeratorController::class, 'analytics']);
        
        Route::get('blood-bags', [BloodBagController::class, 'index']);
        Route::get('blood-bags/expiring-soon', [BloodBagController::class, 'expiringSoon']);
        Route::get('blood-bags/expired', [BloodBagController::class, 'expired']);
        Route::get('blood-bags/near-risk-percentage', [BloodBagController::class, 'nearRiskPercentage']);
        Route::get('blood-bags/{id}', [BloodBagController::class, 'show']);
    });

    // Write endpoints (accessible only by those with blood-bags.manage permission)
    Route::middleware('permission:blood-bags.manage')->group(function () {
        Route::post('blood-banks', [BloodBankController::class, 'store']);
        Route::post('refrigerators', [RefrigeratorController::class, 'store']);
        Route::post('temperature-logs', [TemperatureLogController::class, 'store']);
        
        Route::post('blood-bags', [BloodBagController::class, 'store']);
        Route::put('blood-bags/{id}', [BloodBagController::class, 'update']);
        Route::delete('blood-bags/{id}', [BloodBagController::class, 'destroy']);
    });
});
