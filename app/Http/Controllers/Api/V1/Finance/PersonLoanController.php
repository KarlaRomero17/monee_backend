<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\PersonLoan;
use App\Models\PersonLoanPayment;
use App\Models\RelatedPerson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PersonLoanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = PersonLoan::with('person')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('occurred_on')->orderByDesc('id')->get();
        return response()->json(['data' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'related_person_id' => ['required','integer'],
            'direction' => ['required','in:received,given'],
            'principal_amount' => ['required','numeric','gt:0'],
            'currency_code' => ['nullable','string','size:3'],
            'occurred_on' => ['required','date'],
            'due_on' => ['nullable','date'],
            'notes' => ['nullable','string'],
        ]);
        $userId = $request->user()->id;
        $ok = RelatedPerson::where('id',$data['related_person_id'])->where('user_id',$userId)->exists();
        if (!$ok) return response()->json(['message'=>'Persona inválida.'], 422);

        $loan = PersonLoan::create([
            'user_id' => $userId,
            'related_person_id' => $data['related_person_id'],
            'direction' => $data['direction'],
            'principal_amount' => $data['principal_amount'],
            'outstanding_amount' => $data['principal_amount'],
            'currency_code' => strtoupper($data['currency_code'] ?? 'USD'),
            'occurred_on' => $data['occurred_on'],
            'due_on' => $data['due_on'] ?? null,
            'status' => 'pending',
            'notes' => $data['notes'] ?? null,
        ]);
        return response()->json(['data' => $loan->load('person')], 201);
    }

    public function addPayment(Request $request, PersonLoan $personLoan): JsonResponse
    {
        abort_unless($personLoan->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'amount' => ['required','numeric','gt:0'],
            'occurred_on' => ['required','date'],
            'notes' => ['nullable','string'],
        ]);

        $result = DB::transaction(function () use ($personLoan, $data, $request) {
            $amount = round((float)$data['amount'], 2);
            $outstanding = round((float)$personLoan->outstanding_amount, 2);
            if ($amount > $outstanding) {
                abort(response()->json(['message' => 'El abono no puede ser mayor al saldo pendiente.'], 422));
            }
            $payment = PersonLoanPayment::create([
                'person_loan_id' => $personLoan->id,
                'user_id' => $request->user()->id,
                'amount' => $amount,
                'occurred_on' => $data['occurred_on'],
                'notes' => $data['notes'] ?? null,
            ]);
            $newOutstanding = round($outstanding - $amount, 2);
            $personLoan->update([
                'outstanding_amount' => $newOutstanding,
                'status' => $newOutstanding <= 0 ? 'paid' : 'partially_paid',
            ]);
            return [$payment, $personLoan->fresh('person')];
        });

        return response()->json(['data' => ['payment' => $result[0], 'loan' => $result[1]]], 201);
    }
}
