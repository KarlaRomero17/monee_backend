<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\RelatedPerson;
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
        $query = Transaction::with(['category','paymentMethod','relatedPerson','performedByPerson'])
            ->where('user_id', $request->user()->id);
        if ($request->filled('type')) $query->where('type', $request->string('type'));
        if ($request->filled('payment_method_id')) $query->where('payment_method_id', $request->integer('payment_method_id'));
        if ($request->filled('account_id')) $query->where('payment_method_id', $request->integer('account_id')); // legacy compat
        if ($request->filled('category_id')) $query->where('category_id', $request->integer('category_id'));
        if ($request->filled('month')) {
            $m = $request->string('month')->toString();
            if (preg_match('/^\d{4}-\d{2}$/', $m)) { $query->whereRaw("to_char(occurred_on,'YYYY-MM') = ?", [$m]); }
        }
        if ($request->filled('from')) $query->whereDate('occurred_on', '>=', $request->date('from'));
        if ($request->filled('to')) $query->whereDate('occurred_on', '<=', $request->date('to'));
        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function($w) use ($q){ $w->where('description','ilike',"%{$q}%")->orWhere('notes','ilike',"%{$q}%"); });
        }
        return response()->json(['data' => $query->orderByDesc('occurred_on')->orderByDesc('id')->limit(200)->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required','in:income,expense,transfer,adjustment'],
            'payment_method_id' => ['nullable','integer'],
            'account_id' => ['nullable','integer'], // legacy compat
            'to_payment_method_id' => ['nullable','integer'],
            'to_account_id' => ['nullable','integer'], // legacy compat
            'category_id' => ['nullable','integer'],
            'card_id' => ['nullable','integer'], // legacy compat (ignored)
            'related_person_id' => ['nullable','integer'],
            'performed_by_person_id' => ['nullable','integer'],
            'person_money_direction' => ['nullable','in:incoming,outgoing'],
            'person_money_type' => ['nullable','in:reimbursement,shared_contribution,loan_received,loan_given,shared_expense_delivery,third_party_payment,loan_repayment,family_support,other'],
            'is_shared' => ['nullable','boolean'],
            'amount' => ['required','numeric','gt:0'],
            'occurred_on' => ['required','date'],
            'description' => ['nullable','string','max:255'],
            'notes' => ['nullable','string'],
        ]);

        $userId = $request->user()->id;
        $pmId = $data['payment_method_id'] ?? $data['account_id'] ?? null;
        if (!$pmId) throw ValidationException::withMessages(['payment_method_id' => ['Selecciona un medio de pago.']]);
        $pm = PaymentMethod::where('user_id', $userId)->findOrFail($pmId);

        $toPmId = $data['to_payment_method_id'] ?? $data['to_account_id'] ?? null;

        if (!empty($data['category_id'])) {
            $ok = TransactionCategory::where('id', $data['category_id'])
                ->where(function ($q) use ($userId) { $q->whereNull('user_id')->orWhere('user_id', $userId); })
                ->exists();
            if (!$ok) throw ValidationException::withMessages(['category_id' => ['Categoría inválida.']]);
        }
        foreach (['related_person_id','performed_by_person_id'] as $field) {
            if (!empty($data[$field])) {
                $ok = RelatedPerson::where('id', $data[$field])->where('user_id', $userId)->exists();
                if (!$ok) throw ValidationException::withMessages([$field => ['Persona inválida.']]);
            }
        }

        $pType = $data['person_money_type'] ?? null;
        $data['is_personal_income'] = ($data['type'] === 'income' && !in_array($pType, ['reimbursement','shared_contribution','loan_received','other'], true));
        if ($pType === 'other' && ($data['type'] === 'income')) {
            $data['is_personal_income'] = false;
        }
        $data['is_shared'] = (bool)($data['is_shared'] ?? in_array($pType, ['shared_contribution','shared_expense_delivery'], true));
        $data['settlement_status'] = in_array($pType, ['reimbursement','shared_contribution','loan_received','loan_given','third_party_payment','loan_repayment'], true) ? 'pending' : 'none';

        $tx = DB::transaction(function () use ($data, $userId, $pm, $toPmId) {
            $amount = (string) $data['amount'];

            if ($data['type'] === 'transfer') {
                $to = PaymentMethod::where('user_id', $userId)->findOrFail($toPmId ?? 0);
                $transferId = (string) \Illuminate\Support\Str::uuid();
                $out = Transaction::create([
                    'user_id'=>$userId,'payment_method_id'=>$pm->id,'account_id'=>null,'card_id'=>null,
                    'related_person_id'=>$data['related_person_id'] ?? null,'performed_by_person_id'=>$data['performed_by_person_id'] ?? null,'category_id'=>$data['category_id'] ?? null,
                    'transfer_id'=>$transferId,'type'=>'transfer_out','amount'=>$amount,'currency_code'=>$pm->currency_code,
                    'occurred_on'=>$data['occurred_on'],'description'=>$data['description'] ?? null,'notes'=>$data['notes'] ?? null,
                    'person_money_direction'=>$data['person_money_direction'] ?? null,'person_money_type'=>$data['person_money_type'] ?? null,'is_personal_income'=>false,'is_shared'=>$data['is_shared'],'settlement_status'=>$data['settlement_status'],
                ]);
                Transaction::create([
                    'user_id'=>$userId,'payment_method_id'=>$to->id,'account_id'=>null,'card_id'=>null,
                    'related_person_id'=>$data['related_person_id'] ?? null,'performed_by_person_id'=>$data['performed_by_person_id'] ?? null,'category_id'=>$data['category_id'] ?? null,
                    'transfer_id'=>$transferId,'type'=>'transfer_in','amount'=>$amount,'currency_code'=>$to->currency_code,
                    'occurred_on'=>$data['occurred_on'],'description'=>$data['description'] ?? null,'notes'=>$data['notes'] ?? null,
                    'person_money_direction'=>$data['person_money_direction'] ?? null,'person_money_type'=>$data['person_money_type'] ?? null,'is_personal_income'=>false,'is_shared'=>$data['is_shared'],'settlement_status'=>$data['settlement_status'],
                ]);
                $this->applyBalance($pm, 'transfer_out', $amount);
                $this->applyBalance($to, 'transfer_in', $amount);
                return $out;
            }

            $tx = Transaction::create([
                'user_id'=>$userId,'payment_method_id'=>$pm->id,'account_id'=>null,'card_id'=>null,
                'related_person_id'=>$data['related_person_id'] ?? null,'performed_by_person_id'=>$data['performed_by_person_id'] ?? null,'category_id'=>$data['category_id'] ?? null,
                'type'=>$data['type'],'amount'=>$amount,'currency_code'=>$pm->currency_code,
                'occurred_on'=>$data['occurred_on'],'description'=>$data['description'] ?? null,'notes'=>$data['notes'] ?? null,
                'person_money_direction'=>$data['person_money_direction'] ?? null,'person_money_type'=>$data['person_money_type'] ?? null,'is_personal_income'=>$data['is_personal_income'],'is_shared'=>$data['is_shared'],'settlement_status'=>$data['settlement_status'],
            ]);

            $this->applyBalance($pm, $data['type'], $amount);

            return $tx;
        });

        return response()->json(['data' => $tx->load('paymentMethod','category','relatedPerson','performedByPerson')], 201);
    }

    public function update(Request $request, Transaction $transaction): JsonResponse
    {
        $userId = $request->user()->id;
        abort_unless($transaction->user_id === $userId, 404);
        $data = $request->validate([
            'type' => ['sometimes','required','in:income,expense,adjustment'],
            'payment_method_id' => ['sometimes','required','integer'],
            'category_id' => ['nullable','integer'],
            'related_person_id' => ['nullable','integer'],
            'performed_by_person_id' => ['nullable','integer'],
            'amount' => ['sometimes','required','numeric','gt:0'],
            'occurred_on' => ['sometimes','required','date'],
            'description' => ['nullable','string','max:255'],
            'notes' => ['nullable','string'],
        ]);
        if (!empty($data['category_id'])) {
            $ok = TransactionCategory::where('id', $data['category_id'])->where(function ($q) use ($userId) { $q->whereNull('user_id')->orWhere('user_id', $userId); })->exists();
            if (!$ok) throw ValidationException::withMessages(['category_id' => ['Categoría inválida.']]);
        }
        foreach (['related_person_id','performed_by_person_id'] as $field) {
            if (array_key_exists($field, $data) && !empty($data[$field])) {
                $ok = RelatedPerson::where('id', $data[$field])->where('user_id', $userId)->exists();
                if (!$ok) throw ValidationException::withMessages([$field => ['Persona inválida.']]);
            }
        }

        $tx = DB::transaction(function () use ($transaction, $data, $userId) {
            // reverse old
            $oldPm = $transaction->payment_method_id ? PaymentMethod::where('user_id',$userId)->find($transaction->payment_method_id) : null;
            if ($oldPm) $this->reverseBalance($oldPm, $transaction->type, (string)$transaction->amount);

            $newPmId = $data['payment_method_id'] ?? $transaction->payment_method_id;
            $newPm = PaymentMethod::where('user_id',$userId)->findOrFail($newPmId);
            $newType = $data['type'] ?? $transaction->type;
            $newAmount = (string)($data['amount'] ?? $transaction->amount);

            $transaction->fill([
                'payment_method_id' => $newPm->id,
                'type' => $newType,
                'amount' => $newAmount,
                'currency_code' => $newPm->currency_code,
                'occurred_on' => $data['occurred_on'] ?? $transaction->occurred_on,
                'description' => array_key_exists('description',$data) ? $data['description'] : $transaction->description,
                'notes' => array_key_exists('notes',$data) ? $data['notes'] : $transaction->notes,
                'category_id' => array_key_exists('category_id',$data) ? ($data['category_id'] ?: null) : $transaction->category_id,
                'related_person_id' => array_key_exists('related_person_id',$data) ? ($data['related_person_id'] ?: null) : $transaction->related_person_id,
                'performed_by_person_id' => array_key_exists('performed_by_person_id',$data) ? ($data['performed_by_person_id'] ?: null) : $transaction->performed_by_person_id,
            ]);
            $transaction->save();

            $this->applyBalance($newPm, $newType, $newAmount);
            return $transaction;
        });

        return response()->json(['data' => $tx->load('paymentMethod','category','relatedPerson','performedByPerson')]);
    }

    public function destroy(Request $request, Transaction $transaction): JsonResponse
    {
        $userId = $request->user()->id;
        abort_unless($transaction->user_id === $userId, 404);
        DB::transaction(function () use ($transaction, $userId) {
            $amount = (string) $transaction->amount;
            $pm = $transaction->payment_method_id
                ? PaymentMethod::where('user_id',$userId)->find($transaction->payment_method_id)
                : null;

            if ($pm) {
                $this->reverseBalance($pm, $transaction->type, $amount);
            }
            // Legacy fallback (shouldn't happen after migration)
            $transaction->delete();
        });
        return response()->json(['message' => 'Movimiento eliminado.']);
    }

    private function applyBalance(PaymentMethod $pm, string $type, string $amount): void
    {
        if ($pm->isCreditCard()) {
            if ($type === 'expense' || $type === 'transfer_out') $pm->increment('current_debt', $amount); // transfer_out unusual for CC but safe
            if ($type === 'income' || $type === 'transfer_in') $pm->decrement('current_debt', $amount); // payment to card
            if ($type === 'adjustment') $pm->increment('current_debt', $amount);
            return;
        }
        // cash/bank/savings/debit/other
        if ($type === 'income' || $type === 'transfer_in') $pm->increment('balance', $amount);
        if ($type === 'expense' || $type === 'transfer_out') $pm->decrement('balance', $amount);
        if ($type === 'adjustment') $pm->increment('balance', $amount);
    }

    private function reverseBalance(PaymentMethod $pm, string $type, string $amount): void
    {
        if ($pm->isCreditCard()) {
            if ($type === 'expense' || $type === 'transfer_out') $pm->decrement('current_debt', $amount);
            if ($type === 'income' || $type === 'transfer_in') $pm->increment('current_debt', $amount);
            if ($type === 'adjustment') $pm->decrement('current_debt', $amount);
            return;
        }
        if ($type === 'income' || $type === 'transfer_in') $pm->decrement('balance', $amount);
        if ($type === 'expense' || $type === 'transfer_out') $pm->increment('balance', $amount);
        if ($type === 'adjustment') $pm->decrement('balance', $amount);
    }
}
