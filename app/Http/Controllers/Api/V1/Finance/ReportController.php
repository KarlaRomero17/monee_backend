<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\CardStatementCheck;
use App\Models\PaymentMethod;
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
        $balance = (float) PaymentMethod::where('user_id',$userId)->whereIn('kind',['cash','bank','savings','debit_card','other'])->sum('balance');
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

    public function cardStatements(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $month = $request->string('month')->toString() ?: now()->format('Y-m');
        [$year,$mon] = array_map('intval', explode('-', $month));
        $start = sprintf('%04d-%02d-01', $year, $mon);
        $end = date('Y-m-t', strtotime($start));

        $cards = PaymentMethod::where('user_id',$userId)->where('kind','credit_card')->orderBy('name')->get();
        $data = $cards->map(function($card) use ($userId,$year,$mon,$start,$end){
            $total = (float) Transaction::where('user_id',$userId)
                ->where('payment_method_id',$card->id)
                ->where('type','expense')
                ->whereBetween('occurred_on',[$start,$end])
                ->sum('amount');
            $check = CardStatementCheck::firstOrCreate(
                ['user_id'=>$userId,'payment_method_id'=>$card->id,'year'=>$year,'month'=>$mon],
                ['total_amount'=>$total,'is_paid'=>false,'card_id'=>null]
            );
            if ((float)$check->total_amount !== $total) { $check->total_amount = $total; $check->save(); }
            return [
                'card_id'=>$card->id,
                'payment_method_id'=>$card->id,
                'card_label'=>'TC - '.$card->name,
                'cut_day'=>$card->cut_day,
                'due_day'=>$card->due_day,
                'total_amount'=>(float)$check->total_amount,
                'is_paid'=>(bool)$check->is_paid,
                'paid_on'=>$check->paid_on,
                'month'=>sprintf('%04d-%02d',$year,$mon),
            ];
        })->values();

        return response()->json(['data'=>$data]);
    }

    public function markCardStatementPaid(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $data = $request->validate([
            'card_id' => ['nullable','integer'],
            'payment_method_id' => ['nullable','integer'],
            'month' => ['required','date_format:Y-m'],
            'is_paid' => ['required','boolean'],
        ]);
        $pmId = $data['payment_method_id'] ?? $data['card_id'] ?? null;
        $pm = PaymentMethod::where('user_id',$userId)->where('kind','credit_card')->findOrFail($pmId);
        [$year,$mon] = array_map('intval', explode('-', $data['month']));
        $check = CardStatementCheck::firstOrCreate(
            ['user_id'=>$userId,'payment_method_id'=>$pm->id,'year'=>$year,'month'=>$mon],
            ['total_amount'=>0,'is_paid'=>false,'card_id'=>null]
        );
        $check->is_paid = $data['is_paid'];
        $check->paid_on = $data['is_paid'] ? now()->toDateString() : null;
        $check->save();
        return response()->json(['data'=>$check]);
    }

    public function cardStatementDetail(Request $request, PaymentMethod $paymentMethod): JsonResponse
    {
        $userId = $request->user()->id;
        abort_unless($paymentMethod->user_id === $userId && $paymentMethod->kind === 'credit_card', 404);
        $month = $request->string('month')->toString() ?: now()->format('Y-m');
        [$year,$mon] = array_map('intval', explode('-', $month));
        $start = sprintf('%04d-%02d-01', $year, $mon);
        $end = date('Y-m-t', strtotime($start));

        $txs = Transaction::with(['category'])
            ->where('user_id',$userId)
            ->where('payment_method_id',$paymentMethod->id)
            ->whereBetween('occurred_on',[$start,$end])
            ->orderByDesc('occurred_on')->orderByDesc('id')
            ->get();

        $charges = (float) $txs->where('type','expense')->sum('amount');
        $payments = (float) $txs->whereIn('type',['income','transfer_in'])->sum('amount');

        return response()->json(['data'=>[
            'payment_method_id'=>$paymentMethod->id,
            'month'=>$month,
            'charges'=>$charges,
            'payments'=>$payments,
            'net'=>$charges-$payments,
            'transactions'=>$txs->values(),
        ]]);
    }
}
