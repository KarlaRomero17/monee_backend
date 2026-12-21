<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            UserProfile::create([
                'user_id' => $user->id,
                'residence_country_code' => strtoupper($data['country_code']),
                'base_currency_code' => strtoupper($data['base_currency_code'] ?? 'USD'),
                'locale' => $data['locale'] ?? 'es-SV',
                'timezone' => $data['timezone'] ?? 'America/El_Salvador',
            ]);

            return $user;
        });

        $token = $user->createToken('mobile')->plainTextToken;
        $user->load('profile');

        return response()->json([
            'user' => $this->userPayload($user),
            'token' => $token,
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales proporcionadas no son válidas.'],
            ]);
        }

        $deviceName = $data['device_name'] ?? 'mobile';
        $token = $user->createToken($deviceName)->plainTextToken;
        $user->load('profile');

        return response()->json([
            'user' => $this->userPayload($user),
            'token' => $token,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('profile');

        return response()->json([
            'user' => $this->userPayload($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames(),
            'profile' => $user->profile ? [
                'residence_country_code' => $user->profile->residence_country_code,
                'base_currency_code' => $user->profile->base_currency_code,
                'locale' => $user->profile->locale,
                'timezone' => $user->profile->timezone,
                'onboarding_completed_at' => $user->profile->onboarding_completed_at,
            ] : null,
        ];
    }
}
