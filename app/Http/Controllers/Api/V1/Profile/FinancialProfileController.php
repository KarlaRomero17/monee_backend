<?php

namespace App\Http\Controllers\Api\V1\Profile;

use App\Http\Controllers\Controller;
use App\Models\FinancialProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinancialProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(['financial_profile' => $request->user()->financialProfile]);
    }

    public function upsert(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employment_status' => ['nullable', 'string', 'max:30'],
            'occupation_type' => ['nullable', 'string', 'max:30'],
            'employment_sector' => ['nullable', 'string', 'max:30'],
            'pay_frequency' => ['nullable', 'string', 'max:30'],
            'has_salary' => ['nullable', 'boolean'],
            'declared_monthly_income' => ['nullable', 'numeric', 'min:0'],
            'declared_monthly_expenses' => ['nullable', 'numeric', 'min:0'],
            'has_savings' => ['nullable', 'boolean'],
            'savings_balance' => ['nullable', 'numeric', 'min:0'],
            'has_debts' => ['nullable', 'boolean'],
            'debts_balance' => ['nullable', 'numeric', 'min:0'],
            'goals' => ['nullable', 'array'],
            'expense_categories' => ['nullable', 'array'],
        ]);

        $profile = FinancialProfile::updateOrCreate(
            ['user_id' => $request->user()->id],
            $data
        );

        return response()->json(['financial_profile' => $profile->fresh()]);
    }
}
