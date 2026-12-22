<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\MovementLink;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MovementLinkController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = MovementLink::where('user_id', $request->user()->id)->orderByDesc('id')->limit(200)->get();
        return response()->json(['data' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'source_transaction_id' => ['required','integer','different:target_transaction_id'],
            'target_transaction_id' => ['required','integer'],
            'link_type' => ['required','in:reimbursement_of,shared_contribution_for,loan_disbursement,loan_payment,card_purchase_settlement,other'],
            'linked_amount' => ['required','numeric','gt:0'],
            'notes' => ['nullable','string'],
        ]);
        $userId = $request->user()->id;
        $source = Transaction::where('user_id',$userId)->findOrFail($data['source_transaction_id']);
        $target = Transaction::where('user_id',$userId)->findOrFail($data['target_transaction_id']);

        $link = DB::transaction(function () use ($data, $userId, $source, $target) {
            $link = MovementLink::create([
                'user_id' => $userId,
                'source_transaction_id' => $source->id,
                'target_transaction_id' => $target->id,
                'link_type' => $data['link_type'],
                'linked_amount' => $data['linked_amount'],
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ([$source, $target] as $tx) {
                $linked = (float) MovementLink::where('user_id',$userId)
                    ->where(function($q) use ($tx){ $q->where('source_transaction_id',$tx->id)->orWhere('target_transaction_id',$tx->id); })
                    ->sum('linked_amount');
                $status = $linked <= 0 ? 'none' : ($linked + 0.0001 >= (float)$tx->amount ? 'settled' : 'partial');
                $tx->update(['settlement_status' => $status]);
            }
            return $link;
        });

        return response()->json(['data' => $link], 201);
    }
}
