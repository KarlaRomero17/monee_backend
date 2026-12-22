<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Models\RelatedPerson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RelatedPersonController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = RelatedPerson::where('user_id', $request->user()->id)
            ->orderBy('name')->get();
        return response()->json(['data' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required','string','max:100'],
            'relationship_type' => ['nullable','in:family,partner,friend,other'],
            'notes' => ['nullable','string'],
        ]);
        $data['user_id'] = $request->user()->id;
        $data['status'] = 'active';
        $item = RelatedPerson::create($data);
        return response()->json(['data' => $item], 201);
    }

    public function update(Request $request, RelatedPerson $relatedPerson): JsonResponse
    {
        abort_unless($relatedPerson->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'name' => ['sometimes','required','string','max:100'],
            'relationship_type' => ['nullable','in:family,partner,friend,other'],
            'notes' => ['nullable','string'],
            'status' => ['nullable','in:active,archived'],
        ]);
        $relatedPerson->update($data);
        return response()->json(['data' => $relatedPerson->fresh()]);
    }
}
