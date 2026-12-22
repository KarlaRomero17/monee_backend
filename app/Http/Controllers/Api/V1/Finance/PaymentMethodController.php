<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentMethodController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = PaymentMethod::where('user_id', $request->user()->id)
            ->orderByRaw("CASE kind WHEN 'cash' THEN 1 WHEN 'bank' THEN 2 WHEN 'savings' THEN 3 WHEN 'debit_card' THEN 4 WHEN 'credit_card' THEN 5 ELSE 6 END")
            ->orderBy('name')
            ->get();
        return response()->json(['data' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required','string','max:100'],
            'kind' => ['required','in:cash,bank,savings,debit_card,credit_card,other'],
            'bank_name' => ['nullable','string','max:80'],
            'linked_payment_method_id' => ['nullable','integer'],
            'currency_code' => ['nullable','string','size:3'],
            'balance' => ['nullable','numeric'],
            'credit_limit' => ['nullable','numeric','min:0'],
            'current_debt' => ['nullable','numeric','min:0'],
            'cut_day' => ['nullable','integer','min:1','max:31'],
            'due_day' => ['nullable','integer','min:1','max:31'],
            'ownership_type' => ['nullable','in:own,third_party'],
            'cardholder_label' => ['nullable','string','max:100'],
            'related_person_id' => ['nullable','integer'],
        ]);
        $userId = $request->user()->id;
        if (!empty($data['linked_payment_method_id'])) {
            $ok = PaymentMethod::where('id',$data['linked_payment_method_id'])->where('user_id',$userId)->exists();
            if (!$ok) return response()->json(['message'=>'Cuenta asociada inválida.'], 422);
        }
        if (!empty($data['related_person_id'])) {
            $ok = \App\Models\RelatedPerson::where('id',$data['related_person_id'])->where('user_id',$userId)->exists();
            if (!$ok) return response()->json(['message'=>'Persona inválida.'], 422);
        }
        $data['user_id'] = $userId;
        $data['currency_code'] = strtoupper($data['currency_code'] ?? 'USD');
        $data['balance'] = $data['balance'] ?? 0;
        $data['current_debt'] = $data['current_debt'] ?? 0;
        $item = PaymentMethod::create($data);
        return response()->json(['data'=>$item], 201);
    }

    public function update(Request $request, PaymentMethod $paymentMethod): JsonResponse
    {
        abort_unless($paymentMethod->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'name' => ['sometimes','required','string','max:100'],
            'kind' => ['sometimes','required','in:cash,bank,savings,debit_card,credit_card,other'],
            'bank_name' => ['nullable','string','max:80'],
            'linked_payment_method_id' => ['nullable','integer'],
            'currency_code' => ['nullable','string','size:3'],
            'balance' => ['nullable','numeric'],
            'credit_limit' => ['nullable','numeric','min:0'],
            'current_debt' => ['nullable','numeric','min:0'],
            'cut_day' => ['nullable','integer','min:1','max:31'],
            'due_day' => ['nullable','integer','min:1','max:31'],
            'ownership_type' => ['nullable','in:own,third_party'],
            'cardholder_label' => ['nullable','string','max:100'],
            'related_person_id' => ['nullable','integer'],
            'status' => ['nullable','in:active,inactive'],
        ]);
        $paymentMethod->update($data);
        return response()->json(['data'=>$paymentMethod]);
    }

    public function destroy(Request $request, PaymentMethod $paymentMethod): JsonResponse
    {
        abort_unless($paymentMethod->user_id === $request->user()->id, 404);
        $paymentMethod->delete();
        return response()->json(['message'=>'Eliminado.']);
    }
}
