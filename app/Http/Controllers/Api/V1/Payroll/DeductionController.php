<?php

namespace App\Http\Controllers\Api\V1\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollCalculation;
use App\Models\UserDeductionSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeductionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = UserDeductionSetting::where('user_id', $request->user()->id)
            ->orderByDesc('is_active')->orderBy('name')->get();
        return response()->json(['data' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateData($request);
        $data['user_id'] = $request->user()->id;
        $data['source_type'] = $data['source_type'] ?? 'personalized';
        $item = UserDeductionSetting::create($data);
        return response()->json(['data' => $item], 201);
    }

    public function update(Request $request, UserDeductionSetting $deduction): JsonResponse
    {
        abort_unless($deduction->user_id === $request->user()->id, 404);
        $data = $this->validateData($request, true);
        $deduction->update($data);
        return response()->json(['data' => $deduction->fresh()]);
    }

    public function deactivate(Request $request, UserDeductionSetting $deduction): JsonResponse
    {
        abort_unless($deduction->user_id === $request->user()->id, 404);
        $deduction->update(['is_active' => false]);
        return response()->json(['data' => $deduction->fresh()]);
    }

    public function archive(Request $request, UserDeductionSetting $deduction): JsonResponse
    {
        abort_unless($deduction->user_id === $request->user()->id, 404);
        $deduction->update(['is_active' => false, 'archived_at' => now()]);
        return response()->json(['data' => $deduction->fresh()]);
    }

    public function destroy(Request $request, UserDeductionSetting $deduction): JsonResponse
    {
        abort_unless($deduction->user_id === $request->user()->id, 404);
        $used = PayrollCalculation::where('user_id', $request->user()->id)
            ->whereHas('items', fn($q)=>$q->where('user_deduction_setting_id', $deduction->id))->exists();
        if ($used) {
            return response()->json(['message' => 'Este descuento ya tiene historial y no puede eliminarse. Puedes desactivarlo o archivarlo.'], 422);
        }
        $deduction->delete();
        return response()->json(['message' => 'Descuento eliminado.']);
    }

    public function calculate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'gross_amount' => ['required','numeric','gt:0'],
            'currency_code' => ['nullable','string','size:3'],
            'period_type' => ['nullable','string','max:30'],
            'period_reference' => ['nullable','string','max:30'],
            'save' => ['nullable','boolean'],
        ]);

        $user = $request->user();
        $gross = (float) $data['gross_amount'];
        $settings = UserDeductionSetting::where('user_id', $user->id)
            ->where('is_active', true)->whereNull('archived_at')->get();

        $lines = [];
        $total = 0.0;
        $allOfficial = $settings->count() > 0;

        foreach ($settings as $s) {
            $amount = 0.0;
            $baseAmount = $gross;
            if ($s->calculation_type === 'fixed') {
                $amount = (float) $s->amount;
            } elseif ($s->calculation_type === 'percentage') {
                $baseAmount = $s->base_type === 'manual_base_amount' ? (float) $s->manual_base_amount : $gross;
                $amount = round($baseAmount * ((float)$s->percentage / 100), 2);
            } else {
                // rule-based official placeholder: requires verified rule engine by country
                $amount = (float) ($s->amount ?? 0);
                $allOfficial = false;
            }

            if ($s->source_type !== 'official') $allOfficial = false;

            $lines[] = [
                'user_deduction_setting_id' => $s->id,
                'concept_name' => $s->name,
                'source_type' => $s->source_type,
                'calculation_type' => $s->calculation_type,
                'base_type' => $s->base_type,
                'base_amount' => round($baseAmount,2),
                'input_rate' => $s->percentage,
                'input_amount' => $s->amount,
                'calculated_amount' => round($amount,2),
                'currency_code' => $data['currency_code'] ?? $s->currency_code ?? 'USD',
                'frequency' => $s->frequency,
            ];
            $total += $amount;
        }

        $resultType = $allOfficial ? 'official_calculated' : 'estimated';
        $payload = [
            'gross_amount' => round($gross,2),
            'total_deductions' => round($total,2),
            'net_amount' => round($gross - $total,2),
            'result_type' => $resultType,
            'currency_code' => $data['currency_code'] ?? ($user->profile?->base_currency_code ?? 'USD'),
            'items' => $lines,
        ];

        if (!empty($data['save'])) {
            $calc = DB::transaction(function () use ($user, $payload, $data) {
                $calc = PayrollCalculation::create([
                    'user_id' => $user->id,
                    'country_code' => $user->profile?->residence_country_code,
                    'currency_code' => $payload['currency_code'],
                    'gross_amount' => $payload['gross_amount'],
                    'total_deductions' => $payload['total_deductions'],
                    'net_amount' => $payload['net_amount'],
                    'result_type' => $payload['result_type'],
                    'period_type' => $data['period_type'] ?? null,
                    'period_reference' => $data['period_reference'] ?? null,
                    'calculated_at' => now(),
                ]);
                foreach ($payload['items'] as $line) { $calc->items()->create($line); }
                return $calc->load('items');
            });
            $payload['calculation'] = $calc;
        }

        return response()->json(['data' => $payload]);
    }

    public function history(Request $request): JsonResponse
    {
        $items = PayrollCalculation::with('items')->where('user_id',$request->user()->id)
            ->orderByDesc('calculated_at')->limit(50)->get();
        return response()->json(['data' => $items]);
    }

    private function validateData(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';
        return $request->validate([
            'name' => [$required,'string','max:120'],
            'source_type' => ['nullable','in:official,personalized,estimated'],
            'calculation_type' => [$required,'in:fixed,percentage,rule'],
            'amount' => ['nullable','numeric','min:0'],
            'percentage' => ['nullable','numeric','gt:0','lte:100'],
            'base_type' => ['nullable','in:gross_salary,manual_base_amount'],
            'manual_base_amount' => ['nullable','numeric','min:0'],
            'currency_code' => ['nullable','string','size:3'],
            'frequency' => ['nullable','in:weekly,biweekly,monthly,annual,per_payment_eventual'],
            'starts_on' => ['nullable','date'],
            'ends_on' => ['nullable','date','after_or_equal:starts_on'],
            'is_active' => ['nullable','boolean'],
            'notes' => ['nullable','string'],
        ]);
    }
}
