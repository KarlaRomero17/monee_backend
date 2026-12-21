<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Admin\AdminAuthController;
use App\Http\Controllers\Api\V1\CountryController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\Profile\ProfileController;
use App\Http\Controllers\Api\V1\Profile\FinancialProfileController;

Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);
    Route::get('/countries', [CountryController::class, 'index']);

    // Auth (mobile/user)
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);
        Route::post('/onboarding/complete', [ProfileController::class, 'completeOnboarding']);
        Route::get('/financial-profile', [FinancialProfileController::class, 'show']);
        Route::put('/financial-profile', [FinancialProfileController::class, 'upsert']);
    });

    // Admin auth (MFA obligatorio)
    Route::prefix('admin/auth')->group(function () {
        Route::post('/login', [AdminAuthController::class, 'login']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/mfa/setup', [AdminAuthController::class, 'setupMfa']);
            Route::post('/mfa/confirm', [AdminAuthController::class, 'confirmMfa']);
            Route::post('/mfa/verify', [AdminAuthController::class, 'verifyMfa']);
            Route::get('/me', [AdminAuthController::class, 'me']);
            Route::post('/logout', [AdminAuthController::class, 'logout']);
        });
    });
});
