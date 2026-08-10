<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\HireJobController;
use App\Http\Controllers\Api\OperatorController;
use App\Http\Controllers\Api\ReadyController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);
Route::get('/ready', ReadyController::class);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [AuthController::class, 'me']);
    Route::get('/dashboard', DashboardController::class);

    Route::apiResource('customers', CustomerController::class);
    Route::apiResource('equipment', EquipmentController::class);
    Route::apiResource('operators', OperatorController::class);
    Route::apiResource('hire-jobs', HireJobController::class);

    Route::post('hire-jobs/{hire_job}/transition', [HireJobController::class, 'transition']);
    Route::post('hire-jobs/{hire_job}/assignments', [HireJobController::class, 'storeAssignment']);
    Route::delete('hire-jobs/{hire_job}/assignments/{assignment}', [HireJobController::class, 'destroyAssignment']);
});
