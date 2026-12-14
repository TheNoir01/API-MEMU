<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MasterDataController;
use App\Http\Controllers\Api\PortalController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/portal', [PortalController::class, 'index']);
        Route::get('/portal/inventory', [PortalController::class, 'inventory']);
        Route::get('/portal/export', [PortalController::class, 'export']);

        Route::middleware('admin')->group(function () {
            Route::apiResource('projects', ProjectController::class);
            Route::get('/projects/{project}/cameras', [ProjectController::class, 'cameras']);
            Route::post('/projects/{project}/cameras', [ProjectController::class, 'storeCamera']);
            Route::patch('/cameras/{camera}', [ProjectController::class, 'updateCamera']);
            Route::delete('/cameras/{camera}', [ProjectController::class, 'destroyCamera']);

            Route::apiResource('companies', MasterDataController::class)->parameters(['companies' => 'company']);
            Route::get('/items', [MasterDataController::class, 'items']);
            Route::post('/items', [MasterDataController::class, 'storeItem']);
            Route::put('/items/{item}', [MasterDataController::class, 'updateItem']);
            Route::patch('/items/{item}', [MasterDataController::class, 'updateItem']);
            Route::delete('/items/{item}', [MasterDataController::class, 'destroyItem']);

            Route::get('/transactions', [TransactionController::class, 'index']);
            Route::post('/transactions', [TransactionController::class, 'store']);
        });

        Route::middleware('super')->group(function () {
            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store']);
            Route::patch('/users/{user}', [UserController::class, 'update']);
            Route::get('/audit-logs', [AuditLogController::class, 'index']);
        });
    });
});
