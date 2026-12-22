<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\Card;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $cards = Card::where('user_id', $request->user()->id)->orderByDesc('id')->get();
        return response()->json(['data' => $cards]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'alias' => ['required','string','max:80'],
            'primary_card_id' => ['nullable','integer'],
            'allowed_person_id' => ['nullable','integer'],
            'linked_account_id' => ['nullable','integer'],
            'bank_name' => ['required','string','max:80'],
            'card_type' => ['required','in:credit,debit'],
            'ownership_type' => ['nullable','in:own,third_party'],
            'cardholder_label' => ['nullable','string','max:100'],
            'last_four' => ['nullable','digits:4'],
            'currency_code' => ['nullable','string','size:3'],
            'credit_limit' => ['nullable','numeric','min:0'],
            'cut_day' => ['nullable','integer','min:1','max:31'],
            'due_day' => ['nullable','integer','min:1','max:31'],
        ]);
        $userId = $request->user()->id;
        if(!empty($data['primary_card_id'])){ $ok = Card::where('id',$data['primary_card_id'])->where('user_id',$userId)->exists(); if(!$ok) return response()->json(['message'=>'Tarjeta principal inválida.'],422); }
        if(!empty($data['allowed_person_id'])){ $ok = \App\Models\RelatedPerson::where('id',$data['allowed_person_id'])->where('user_id',$userId)->exists(); if(!$ok) return response()->json(['message'=>'Persona inválida.'],422); }
        if(!empty($data['linked_account_id'])){ $ok = \App\Models\Account::where('id',$data['linked_account_id'])->where('user_id',$userId)->exists(); if(!$ok) return response()->json(['message'=>'Cuenta asociada inválida.'],422); }
        $data['user_id'] = $userId;
        $data['ownership_type'] = $data['ownership_type'] ?? 'own';
        $data['currency_code'] = strtoupper($data['currency_code'] ?? 'USD');
        $card = Card::create($data);
        return response()->json(['data' => $card], 201);
    }
}
