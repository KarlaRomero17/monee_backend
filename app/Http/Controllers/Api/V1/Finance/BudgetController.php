<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\BudgetItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BudgetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $budgets = Budget::with('items')->where('user_id', $request->user()->id)
            ->orderByDesc('year')->orderByDesc('month')->get();
        return response()->json(['data' => $budgets]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required','string','max:100'],
            'month' => ['required','integer','min:1','max:12'],
            'year' => ['required','integer','min:2000','max:2100'],
            'currency_code' => ['nullable','string','size:3'],
            'items' => ['nullable','array'],
            'items.*.name' => ['required_with:items','string','max:100'],
            'items.*.limit_amount' => ['required_with:items','numeric','min:0'],
            'items.*.category_id' => ['nullable','integer'],
        ]);

        $budget = DB::transaction(function () use ($request, $data) {
            $budget = Budget::create([
                'user_id' => $request->user()->id,
                'name' => $data['name'],
                'month' => $data['month'],
                'year' => $data['year'],
                'currency_code' => strtoupper($data['currency_code'] ?? 'USD'),
            ]);
            foreach (($data['items'] ?? []) as $item) {
                $budget->items()->create($item);
            }
            return $budget->load('items');
        });

        return response()->json(['data' => $budget], 201);
    }
}
