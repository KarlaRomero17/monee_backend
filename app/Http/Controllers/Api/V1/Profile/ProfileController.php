<?php

namespace App\Http\Controllers\Api\V1\Profile;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $profile = $request->user()->profile;
        return response()->json(['profile' => $profile]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'residence_country_code' => ['sometimes', 'string', 'size:2', 'exists:countries,code'],
            'base_currency_code' => ['sometimes', 'string', 'size:3'],
            'locale' => ['sometimes', 'string', 'max:10'],
            'timezone' => ['sometimes', 'string', 'max:64'],
        ]);

        $profile = $request->user()->profile;
        if (! $profile) {
            return response()->json(['message' => 'Perfil no encontrado.'], 404);
        }

        $profile->fill($data);
        $profile->save();

        return response()->json(['profile' => $profile->fresh()]);
    }

    public function completeOnboarding(Request $request): JsonResponse
    {
        $profile = $request->user()->profile;
        if (! $profile) {
            return response()->json(['message' => 'Perfil no encontrado.'], 404);
        }

        $profile->forceFill(['onboarding_completed_at' => now()])->save();

        // Default account "Yo" (always present)
        Account::firstOrCreate(
            ['user_id' => $request->user()->id, 'name' => 'Yo'],
            ['type' => 'cash', 'currency_code' => $profile->base_currency_code ?? 'USD', 'initial_balance' => 0, 'current_balance' => 0, 'status' => 'active']
        );

        return response()->json(['profile' => $profile->fresh()]);
    }
}
