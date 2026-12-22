<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Transaction::with(['category','account'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('occurred_on')->orderByDesc('id');

        if ($request->filled('account_id')) $query->where('account_id', $request->integer('account_id'));
        if ($request->filled('type')) $query->where('type', $request->string('type'));

        return response()->json(['data' => $query->limit(100)->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'account_id' => ['required','integer'],
            'to_account_id' => ['nullable','integer','different:account_id'],
            'category_id' => ['nullable','integer'],
            'card_id' => ['nullable','integer'],
            'type' => ['required','in:income,expense,transfer,adjustment'],
            'amount' => ['required','numeric','gt:0'],
            'occurred_on' => ['required','date'],
            'description' => ['nullable','string','max:255'],
            'notes' => ['nullable','string','max:500'],
        ]);

        $userId = $request->user()->id;
        $account = Account::where('id', $data['account_id'])->where('user_id', $userId)->firstOrFail();

        if (!empty($data['category_id'])) {
            $ok = TransactionCategory::where('id', $data['category_id'])
                ->where(function ($q) use ($userId) { $q->whereNull('user_id')->orWhere('user_id', $userId); })
                ->exists();
            if (!$ok) throw ValidationException::withMessages(['category_id' => ['Categoría inválida.']]);
        }

        $result = DB::transaction(function () use ($data, $userId, $account) {
            $amount = number_format((float)$data['amount'], 2, '.', '');

            if ($data['type'] === 'transfer') {
                $to = Account::where('id', $data['to_account_id'] ?? 0)->where('user_id', $userId)->first();
                if (!$to) throw ValidationException::withMessages(['to_account_id' => ['Cuenta destino inválida.']]);

                $out = Transaction::create([
                    'user_id'=>$userId,'account_id'=>$account->id,'category_id'=>$data['category_id'] ?? null,
                    'type'=>'transfer_out','amount'=>$amount,'currency_code'=>$account->currency_code,
                    'occurred_on'=>$data['occurred_on'],'description'=>$data['description'] ?? 'Transferencia',
                    'notes'=>$data['notes'] ?? null,
                ]);
                $in = Transaction::create([
                    'user_id'=>$userId,'account_id'=>$to->id,'category_id'=>$data['category_id'] ?? null,
                    'transfer_id'=>$out->id,'type'=>'transfer_in','amount'=>$amount,'currency_code'=>$to->currency_code,
                    'occurred_on'=>$data['occurred_on'],'description'=>$data['description'] ?? 'Transferencia',
                    'notes'=>$data['notes'] ?? null,
                ]);
                $out->update(['transfer_id'=>$in->id]);

                $account->decrement('current_balance', $amount);
                $to->increment('current_balance', $amount);

                return $out->load('account','category');
            }

            $tx = Transaction::create([
                'user_id'=>$userId,'account_id'=>$account->id,'category_id'=>$data['category_id'] ?? null,
                'type'=>$data['type'],'amount'=>$amount,'currency_code'=>$account->currency_code,
                'occurred_on'=>$data['occurred_on'],'description'=>$data['description'] ?? null,'notes'=>$data['notes'] ?? null,
            ]);

            if ($data['type'] === 'income') $account->increment('current_balance', $amount);
            if ($data['type'] === 'expense') $account->decrement('current_balance', $amount);
            if ($data['type'] === 'adjustment') $account->increment('current_balance', $amount); // ajuste positivo; v2 manejar signo

            return $tx->load('account','category');
        });

        return response()->json(['data' => $result], 201);
    }
}
