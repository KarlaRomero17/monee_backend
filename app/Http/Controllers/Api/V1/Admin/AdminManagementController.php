<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Country;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class AdminManagementController extends Controller
{
    public function users(Request $request): JsonResponse
    {
        $this->ensureAdmin($request);
        $users = User::query()
            ->with('roles:id,name')
            ->select(['id', 'name', 'email', 'status', 'created_at', 'last_login_at'])
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'status' => $u->status,
                'created_at' => $u->created_at,
                'last_login_at' => $u->last_login_at,
                'roles' => $u->roles->pluck('name')->values(),
            ]);

        return response()->json(['data' => $users]);
    }

    public function updateUserStatus(Request $request, User $user): JsonResponse
    {
        $this->ensureAdmin($request);
        $data = $request->validate(['status' => ['required', 'in:active,blocked,pending']]);
        $old = $user->status;
        $user->update(['status' => $data['status']]);

        AuditLog::create([
            'actor_user_id' => $request->user()->id,
            'action' => 'user.status_updated',
            'entity_type' => 'user',
            'entity_id' => (string) $user->id,
            'metadata' => ['from' => $old, 'to' => $data['status']],
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['data' => ['id' => $user->id, 'status' => $user->status]]);
    }

    public function assignRole(Request $request, User $user): JsonResponse
    {
        $this->ensureAdmin($request);
        $data = $request->validate(['role' => ['required', 'string']]);
        $role = Role::where('name', $data['role'])->firstOrFail();
        $user->syncRoles([$role->name]);

        AuditLog::create([
            'actor_user_id' => $request->user()->id,
            'action' => 'user.role_assigned',
            'entity_type' => 'user',
            'entity_id' => (string) $user->id,
            'metadata' => ['role' => $role->name],
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['data' => ['id' => $user->id, 'roles' => $user->getRoleNames()]]);
    }

    public function roles(Request $request): JsonResponse
    {
        $this->ensureAdmin($request);
        $roles = Role::query()->withCount('users')->orderBy('name')->get(['id', 'name']);
        return response()->json(['data' => $roles]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $this->ensureAdmin($request);
        $logs = AuditLog::query()
            ->with('actor:id,name,email')
            ->orderByDesc('id')
            ->limit(100)
            ->get();
        return response()->json(['data' => $logs]);
    }

    public function countries(Request $request): JsonResponse
    {
        $this->ensureAdmin($request);
        $countries = Country::orderBy('name')->get(['code', 'name', 'currency_code', 'status']);
        return response()->json(['data' => $countries]);
    }

    public function updateCountryStatus(Request $request, Country $country): JsonResponse
    {
        $this->ensureAdmin($request);
        $data = $request->validate(['status' => ['required', 'in:active,inactive']]);
        $old = $country->status;
        $country->update(['status' => $data['status']]);

        AuditLog::create([
            'actor_user_id' => $request->user()->id,
            'action' => 'country.status_updated',
            'entity_type' => 'country',
            'entity_id' => $country->code,
            'metadata' => ['from' => $old, 'to' => $data['status']],
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['data' => $country->only(['code', 'name', 'currency_code', 'status'])]);
    }

    private function ensureAdmin(Request $request): void
    {
        $user = $request->user();
        if (! $user || ! $user->tokenCan('admin:access') || ! $user->hasAnyRole(['super_admin', 'admin', 'support', 'legal_editor'])) {
            abort(response()->json(['message' => 'No autorizado.'], 403));
        }
    }
}
