<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\PersonLoan;
use App\Models\RelatedPerson;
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

    public function personSummary(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $people = RelatedPerson::where('user_id',$userId)->orderBy('name')->get();
        $data = $people->map(function ($p) use ($userId) {
            $tx = Transaction::where('user_id',$userId)->where(function($q) use ($p){
                $q->where('related_person_id',$p->id)->orWhere('performed_by_person_id',$p->id);
            });
            $received = (float) (clone $tx)->where('person_money_direction','incoming')->sum('amount');
            $given = (float) (clone $tx)->where('person_money_direction','outgoing')->sum('amount');
            $purchases = (float) Transaction::where('user_id',$userId)->where('performed_by_person_id',$p->id)->whereIn('type',['expense','transfer_out'])->sum('amount');
            $loanReceivedPending = (float) PersonLoan::where('user_id',$userId)->where('related_person_id',$p->id)->where('direction','received')->whereIn('status',['pending','partially_paid'])->sum('outstanding_amount');
            $loanGivenPending = (float) PersonLoan::where('user_id',$userId)->where('related_person_id',$p->id)->where('direction','given')->whereIn('status',['pending','partially_paid'])->sum('outstanding_amount');
            return [
                'person_id'=>$p->id,'name'=>$p->name,'relationship_type'=>$p->relationship_type,
                'received_total'=>$received,'given_total'=>$given,'purchases_total'=>$purchases,
                'loan_received_pending'=>$loanReceivedPending,'loan_given_pending'=>$loanGivenPending,
            ];
        })->values();
        return response()->json(['data'=>$data]);
    }
}
