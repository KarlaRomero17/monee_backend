<?php

namespace App\Http\Controllers\Api\V1\Profile;

use App\Http\Controllers\Controller;
use App\Models\FinancialProfile;
use App\Models\UserDeductionSetting;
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

        $this->syncSvDefaultDeductions($request->user(), $profile->employment_status);

        return response()->json(['financial_profile' => $profile->fresh()]);
    }

    private function syncSvDefaultDeductions($user, ?string $employmentStatus): void
    {
        $country = $user->profile?->residence_country_code;
        if ($country !== 'SV') return;

        $defaults = [
            ['name' => 'ISSS (SV)', 'percentage' => 3.0000, 'calculation_type' => 'percentage', 'base_type' => 'gross_salary'],
            ['name' => 'AFP (SV)', 'percentage' => 7.2500, 'calculation_type' => 'percentage', 'base_type' => 'gross_salary'],
            ['name' => 'ISR estimado (SV)', 'percentage' => 0.0000, 'calculation_type' => 'fixed', 'amount' => 0.00, 'base_type' => 'gross_salary'],
        ];

        $isFormal = $employmentStatus === 'asalariado_formal';
        $isInformal = $employmentStatus === 'independiente_informal';

        foreach ($defaults as $d) {
            $existing = UserDeductionSetting::where('user_id', $user->id)
                ->where('notes', '[SV_DEFAULT]')
                ->where('name', $d['name'])
                ->first();

            if ($isFormal) {
                if (!$existing) {
                    UserDeductionSetting::create([
                        'user_id' => $user->id,
                        'name' => $d['name'],
                        'source_type' => 'estimated', // hasta regla oficial verificada
                        'calculation_type' => $d['calculation_type'],
                        'amount' => $d['amount'] ?? null,
                        'percentage' => $d['percentage'] ?? null,
                        'base_type' => $d['base_type'],
                        'currency_code' => $user->profile?->base_currency_code ?? 'USD',
                        'frequency' => 'monthly',
                        'is_active' => true,
                        'notes' => '[SV_DEFAULT]',
                    ]);
                } else {
                    $existing->update(['is_active' => true, 'archived_at' => null]);
                }
            } elseif ($isInformal && $existing) {
                $existing->update(['is_active' => false]);
            }
            // mixto/no_aplica/null: no tocar (el usuario decide)
        }
    }
}
