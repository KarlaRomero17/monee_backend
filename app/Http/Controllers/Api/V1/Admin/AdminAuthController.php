<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class AdminAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['Credenciales inválidas.']]);
        }

        if (($user->status ?? 'active') === 'blocked') {
            return response()->json(['message' => 'Tu usuario está bloqueado. Contacta a un administrador.'], 403);
        }

        if (! $user->hasAnyRole(['super_admin', 'admin', 'legal_editor', 'support'])) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        if (! $user->mfa_enabled_at) {
            $token = $user->createToken('admin-mfa-setup', ['admin:mfa:setup'])->plainTextToken;
            return response()->json([
                'mfa_setup_required' => true,
                'token' => $token,
            ]);
        }

        $token = $user->createToken('admin-mfa-verify', ['admin:mfa:verify'])->plainTextToken;
        return response()->json([
            'mfa_required' => true,
            'token' => $token,
        ]);
    }

    public function setupMfa(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->ensureAbility($request, 'admin:mfa:setup');

        $google2fa = new Google2FA();
        $secret = $google2fa->generateSecretKey();
        $user->forceFill(['mfa_secret' => $secret])->save();

        $otpUrl = $google2fa->getQRCodeUrl('Monee Admin', $user->email, $secret);

        return response()->json([
            'secret' => $secret,
            'otpauth_url' => $otpUrl,
        ]);
    }

    public function confirmMfa(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();
        $this->ensureAbility($request, 'admin:mfa:setup');

        $google2fa = new Google2FA();
        $valid = $google2fa->verifyKey($user->mfa_secret, $data['code']);
        if (! $valid) {
            return response()->json(['message' => 'Código MFA inválido.'], 422);
        }

        $recoveryCodes = collect(range(1, 8))->map(fn () => bin2hex(random_bytes(5)))->all();
        $user->forceFill([
            'mfa_enabled_at' => now(),
            'mfa_recovery_codes' => $recoveryCodes,
        ])->save();

        $request->user()->currentAccessToken()?->delete();
        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken('admin', ['admin:access'])->plainTextToken;

        return response()->json([
            'message' => 'MFA activado.',
            'recovery_codes' => $recoveryCodes,
            'token' => $token,
            'user' => ['id' => $user->id, 'email' => $user->email, 'roles' => $user->getRoleNames()],
        ]);
    }

    public function verifyMfa(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();
        $this->ensureAbility($request, 'admin:mfa:verify');

        $google2fa = new Google2FA();
        $valid = $google2fa->verifyKey($user->mfa_secret, $data['code']);

        if (! $valid) {
            $codes = $user->mfa_recovery_codes ?? [];
            if (in_array($data['code'], $codes, true)) {
                $user->forceFill([
                    'mfa_recovery_codes' => array_values(array_filter($codes, fn ($c) => $c !== $data['code'])),
                ])->save();
                $valid = true;
            }
        }

        if (! $valid) {
            return response()->json(['message' => 'Código MFA inválido.'], 422);
        }

        $request->user()->currentAccessToken()?->delete();
        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken('admin', ['admin:access'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => ['id' => $user->id, 'email' => $user->email, 'roles' => $user->getRoleNames()],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        return response()->json([
            'user' => ['id' => $user->id, 'email' => $user->email, 'roles' => $user->getRoleNames()],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Sesión cerrada.']);
    }

    private function ensureAbility(Request $request, string $ability): void
    {
        if (! $request->user()->tokenCan($ability)) {
            abort(403, 'Token no autorizado para esta acción.');
        }
    }
}
