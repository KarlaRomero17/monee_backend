<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\TransactionCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $categories = TransactionCategory::where(function ($q) use ($request) {
            $q->whereNull('user_id')->orWhere('user_id', $request->user()->id);
        })->orderBy('is_system', 'desc')->orderBy('name')->get();

        return response()->json(['data' => $categories]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required','string','max:80'],
            'type' => ['required','in:income,expense,both'],
            'color_key' => ['nullable','string','max:30'],
        ]);
        $data['user_id'] = $request->user()->id;
        $data['is_system'] = false;
        $category = TransactionCategory::create($data);
        return response()->json(['data' => $category], 201);
    }
}
