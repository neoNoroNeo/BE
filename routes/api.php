<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProductController;

Route::prefix('v1')->group(function () {
    // Auth
    Route::post('/login', [AuthController::class, 'login']);

    // Register: only superadmin (protected)
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware(['auth:sanctum', 'isSuperadmin']);

    // Authenticated routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
        Route::get('/me', [AuthController::class, 'me']);

        // Products - create/update/destroy require auth, update/destroy checked for ownership in controller
        Route::post('/products', [ProductController::class, 'store']);
        Route::patch('/products/{id}', [ProductController::class, 'update']);
        Route::delete('/products/{id}', [ProductController::class, 'destroy']);
    });

    // Public product routes
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{id}', [ProductController::class, 'show']);

    // Categories
    Route::get('/categories', [\App\Http\Controllers\Api\V1\CategoryController::class, 'index']);
    Route::post('/categories', [\App\Http\Controllers\Api\V1\CategoryController::class, 'store'])->middleware(['auth:sanctum', 'isAdmin']);
    Route::get('/categories/{id}', [\App\Http\Controllers\Api\V1\CategoryController::class, 'show']);
    Route::patch('/categories/{id}', [\App\Http\Controllers\Api\V1\CategoryController::class, 'update'])->middleware(['auth:sanctum', 'isAdmin']);
    Route::delete('/categories/{id}', [\App\Http\Controllers\Api\V1\CategoryController::class, 'destroy'])->middleware(['auth:sanctum', 'isAdmin']);
});
