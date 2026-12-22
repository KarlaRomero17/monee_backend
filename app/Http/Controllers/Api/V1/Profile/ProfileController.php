<?php

namespace App\Http\Controllers\Api\V1\Profile;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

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

        return response()->json(['profile' => $profile->fresh()]);
    }

    public function account(Request $request): JsonResponse
    {
        $u = $request->user();
        return response()->json(['data' => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
        ]]);
    }

    public function updateAccount(Request $request): JsonResponse
    {
        $u = $request->user();
        $data = $request->validate([
            'name' => ['sometimes','required','string','max:120'],
            'email' => ['sometimes','required','email','max:190','unique:users,email,'.$u->id],
        ]);
        $u->fill($data);
        $u->save();
        return response()->json(['data' => ['id'=>$u->id,'name'=>$u->name,'email'=>$u->email]]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $u = $request->user();
        $data = $request->validate([
            'current_password' => ['required','string'],
            'password' => ['required','string','min:8','confirmed'],
        ]);
        if (!Hash::check($data['current_password'], $u->password)) {
            throw ValidationException::withMessages(['current_password' => ['La contraseña actual no es correcta.']]);
        }
        $u->password = Hash::make($data['password']);
        $u->save();
        return response()->json(['message' => 'Contraseña actualizada.']);
    }
}
