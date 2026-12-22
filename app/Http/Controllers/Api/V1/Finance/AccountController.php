<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $accounts = Account::where('user_id', $user->id)->orderBy('name')->get();
        if ($accounts->isEmpty()) {
            $currency = $user->profile?->base_currency_code ?? 'USD';
            Account::create(['user_id'=>$user->id,'name'=>'Yo','type'=>'cash','currency_code'=>$currency,'initial_balance'=>0,'current_balance'=>0,'status'=>'active']);
            $accounts = Account::where('user_id', $user->id)->orderBy('name')->get();
        }
        return response()->json(['data' => $accounts]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required','string','max:80'],
            'type' => ['required','in:cash,bank,savings,other'],
            'institution_name' => ['nullable','string','max:100'],
            'currency_code' => ['nullable','string','size:3'],
            'initial_balance' => ['nullable','numeric'],
        ]);

        $data['user_id'] = $request->user()->id;
        $data['currency_code'] = strtoupper($data['currency_code'] ?? $request->user()->profile?->base_currency_code ?? 'USD');
        $data['initial_balance'] = $data['initial_balance'] ?? 0;
        $data['current_balance'] = $data['initial_balance'];

        $account = Account::create($data);
        return response()->json(['data' => $account], 201);
    }

    public function show(Request $request, Account $account): JsonResponse
    {
        $this->authorizeOwner($request, $account);
        return response()->json(['data' => $account]);
    }

    public function update(Request $request, Account $account): JsonResponse
    {
        $this->authorizeOwner($request, $account);
        $data = $request->validate([
            'name' => ['sometimes','string','max:80'],
            'type' => ['sometimes','in:cash,bank,savings,other'],
            'institution_name' => ['nullable','string','max:100'],
            'status' => ['sometimes','in:active,inactive'],
        ]);
        $account->update($data);
        return response()->json(['data' => $account->fresh()]);
    }

    private function authorizeOwner(Request $request, Account $account): void
    {
        abort_unless($account->user_id === $request->user()->id, 404);
    }
}
