<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Admin\AdminAuthController;
use App\Http\Controllers\Api\V1\Admin\AdminManagementController;
use App\Http\Controllers\Api\V1\CountryController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\Profile\ProfileController;
use App\Http\Controllers\Api\V1\Profile\FinancialProfileController;
use App\Http\Controllers\Api\V1\Finance\CategoryController;
use App\Http\Controllers\Api\V1\Finance\TransactionController;
use App\Http\Controllers\Api\V1\Finance\BudgetController;
use App\Http\Controllers\Api\V1\Finance\SavingsGoalController;
use App\Http\Controllers\Api\V1\Finance\PaymentMethodController;
use App\Http\Controllers\Api\V1\Finance\ReportController;
use App\Http\Controllers\Api\V1\Finance\RelatedPersonController;
use App\Http\Controllers\Api\V1\Finance\PersonLoanController;
use App\Http\Controllers\Api\V1\Finance\MovementLinkController;
use App\Http\Controllers\Api\V1\Payroll\DeductionController;

Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);
    Route::get('/countries', [CountryController::class, 'index']);

    // Auth (mobile/user)
    Route::prefix('auth')->middleware('throttle:20,1')->group(function () {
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
        Route::get('/account', [ProfileController::class, 'account']);
        Route::put('/account', [ProfileController::class, 'updateAccount']);
        Route::put('/account/password', [ProfileController::class, 'changePassword']);

        // Unified payment methods (cuentas + tarjetas)
        Route::get('/payment-methods', [PaymentMethodController::class, 'index']);
        Route::post('/payment-methods', [PaymentMethodController::class, 'store']);
        Route::put('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update']);
        Route::delete('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy']);

        // Legacy aliases (compat) -> same unified controller
        Route::get('/accounts', [PaymentMethodController::class, 'index']);
        Route::post('/accounts', [PaymentMethodController::class, 'store']);
        Route::get('/cards', [PaymentMethodController::class, 'index']);
        Route::post('/cards', [PaymentMethodController::class, 'store']);

        Route::get('/categories', [CategoryController::class, 'index']);
        Route::post('/categories', [CategoryController::class, 'store']);

        Route::get('/transactions', [TransactionController::class, 'index']);
        Route::post('/transactions', [TransactionController::class, 'store']);
        Route::put('/transactions/{transaction}', [TransactionController::class, 'update']);
        Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy']);

        Route::get('/budgets', [BudgetController::class, 'index']);
        Route::post('/budgets', [BudgetController::class, 'store']);

        Route::get('/savings-goals', [SavingsGoalController::class, 'index']);
        Route::post('/savings-goals', [SavingsGoalController::class, 'store']);
        Route::post('/savings-goals/{savingsGoal}/contributions', [SavingsGoalController::class, 'contribute']);

        Route::get('/reports/monthly-summary', [ReportController::class, 'monthlySummary']);
        Route::get('/reports/person-summary', [ReportController::class, 'personSummary']);
        Route::get('/reports/card-statements', [ReportController::class, 'cardStatements']);
        Route::post('/reports/card-statements/paid', [ReportController::class, 'markCardStatementPaid']);
        Route::get('/reports/card-statements/{paymentMethod}', [ReportController::class, 'cardStatementDetail']);

        Route::get('/related-persons', [RelatedPersonController::class, 'index']);
        Route::post('/related-persons', [RelatedPersonController::class, 'store']);
        Route::put('/related-persons/{relatedPerson}', [RelatedPersonController::class, 'update']);

        Route::get('/person-loans', [PersonLoanController::class, 'index']);
        Route::post('/person-loans', [PersonLoanController::class, 'store']);
        Route::post('/person-loans/{personLoan}/payments', [PersonLoanController::class, 'addPayment']);

        Route::get('/movement-links', [MovementLinkController::class, 'index']);
        Route::post('/movement-links', [MovementLinkController::class, 'store']);

        Route::get('/deductions', [DeductionController::class, 'index']);
        Route::post('/deductions', [DeductionController::class, 'store']);
        Route::put('/deductions/{deduction}', [DeductionController::class, 'update']);
        Route::post('/deductions/{deduction}/deactivate', [DeductionController::class, 'deactivate']);
        Route::post('/deductions/{deduction}/archive', [DeductionController::class, 'archive']);
        Route::delete('/deductions/{deduction}', [DeductionController::class, 'destroy']);
        Route::post('/payroll/calculate', [DeductionController::class, 'calculate']);
        Route::get('/payroll/calculations', [DeductionController::class, 'history']);
    });

    // Admin auth (MFA obligatorio)
    Route::prefix('admin/auth')->middleware('throttle:10,1')->group(function () {
        Route::post('/login', [AdminAuthController::class, 'login']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/mfa/setup', [AdminAuthController::class, 'setupMfa']);
            Route::post('/mfa/confirm', [AdminAuthController::class, 'confirmMfa']);
            Route::post('/mfa/verify', [AdminAuthController::class, 'verifyMfa']);
            Route::get('/me', [AdminAuthController::class, 'me']);
            Route::post('/logout', [AdminAuthController::class, 'logout']);
        });
    });

    // Admin management (no private financial data)
    Route::prefix('admin')->middleware('auth:sanctum')->group(function () {
        Route::get('/users', [AdminManagementController::class, 'users']);
        Route::patch('/users/{user}/status', [AdminManagementController::class, 'updateUserStatus']);
        Route::post('/users/{user}/role', [AdminManagementController::class, 'assignRole']);
        Route::get('/roles', [AdminManagementController::class, 'roles']);
        Route::get('/audit-logs', [AdminManagementController::class, 'auditLogs']);
        Route::get('/countries', [AdminManagementController::class, 'countries']);
        Route::patch('/countries/{country}/status', [AdminManagementController::class, 'updateCountryStatus']);
    });
});
