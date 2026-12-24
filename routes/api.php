<?php

use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\OperationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TokenController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('login', [TokenController::class, 'store'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::delete('logout', [TokenController::class, 'destroy']);
        Route::get('equipment/preventive-due', [ReportController::class, 'due']);
        Route::apiResource('equipment', EquipmentController::class)->parameters(['equipment' => 'equipment']);
        Route::post('equipment/{equipment}/fuel-loads', [OperationController::class, 'fuel']);
        Route::post('equipment/{equipment}/maintenances', [OperationController::class, 'maintenance']);
        Route::get('equipment/{equipment}/report', [ReportController::class, 'show']);
    });
});
