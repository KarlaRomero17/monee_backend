<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\HealthController;

Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);

    // Auth (Fase 1 - pendiente implementación)
    Route::prefix('auth')->group(function () {
        // POST /api/v1/auth/register
        // POST /api/v1/auth/login
        // POST /api/v1/auth/logout
    });

    // Admin (Fase 1 - pendiente implementación)
    Route::prefix('admin')->group(function () {
        // POST /api/v1/admin/auth/login
    });
});
