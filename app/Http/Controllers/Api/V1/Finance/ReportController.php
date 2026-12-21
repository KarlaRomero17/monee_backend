<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function monthlySummary(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $month = $request->string('month')->toString() ?: now()->format('Y-m');
        $start = $month.'-01';
        $end = date('Y-m-t', strtotime($start));

        $income = (float) Transaction::where('user_id',$userId)->where('type','income')->whereBetween('occurred_on',[$start,$end])->sum('amount');
        $expense = (float) Transaction::where('user_id',$userId)->where('type','expense')->whereBetween('occurred_on',[$start,$end])->sum('amount');
        $balance = (float) Account::where('user_id',$userId)->sum('current_balance');
        $savings = (float) SavingsGoal::where('user_id',$userId)->sum('current_amount');

        return response()->json(['data'=>[
            'month'=>$month,'income'=>$income,'expense'=>$expense,'net'=>$income-$expense,'balance'=>$balance,'savings'=>$savings
        ]]);
    }
}
