<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\SavingsGoal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SavingsGoalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $goals = SavingsGoal::where('user_id', $request->user()->id)->orderByDesc('id')->get();
        return response()->json(['data' => $goals]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required','string','max:120'],
            'description' => ['nullable','string'],
            'target_amount' => ['required','numeric','gt:0'],
            'target_date' => ['nullable','date'],
        ]);
        $data['user_id'] = $request->user()->id;
        $data['current_amount'] = 0;
        $goal = SavingsGoal::create($data);
        return response()->json(['data' => $goal], 201);
    }

    public function contribute(Request $request, SavingsGoal $savingsGoal): JsonResponse
    {
        abort_unless($savingsGoal->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'amount' => ['required','numeric','gt:0'],
            'type' => ['nullable','in:contribution,withdrawal'],
            'occurred_on' => ['required','date'],
            'notes' => ['nullable','string','max:255'],
        ]);

        $goal = DB::transaction(function () use ($request, $savingsGoal, $data) {
            $type = $data['type'] ?? 'contribution';
            $amount = number_format((float)$data['amount'], 2, '.', '');
            $savingsGoal->contributions()->create([
                'user_id' => $request->user()->id,
                'amount' => $amount,
                'type' => $type,
                'occurred_on' => $data['occurred_on'],
                'notes' => $data['notes'] ?? null,
            ]);
            if ($type === 'withdrawal') $savingsGoal->decrement('current_amount', $amount);
            else $savingsGoal->increment('current_amount', $amount);
            return $savingsGoal->fresh();
        });

        return response()->json(['data' => $goal]);
    }
}
