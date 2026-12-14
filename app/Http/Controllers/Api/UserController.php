<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => User::query()
                ->orderBy('name')
                ->get(['id', 'name', 'username', 'email', 'role', 'is_active', 'last_login_at']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12'],
            'role' => ['required', Rule::in(['super_admin', 'admin_gudang', 'bea_cukai'])],
        ]);

        $user = User::create($data + ['is_active' => true]);
        $this->audit($request, 'CREATE_USER', "Menambahkan pengguna {$user->username}");

        return response()->json([
            'data' => $user->only(['id', 'name', 'username', 'email', 'role', 'is_active']),
        ], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'username' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['sometimes', 'required', 'string', 'min:12'],
            'role' => ['sometimes', 'required', Rule::in(['super_admin', 'admin_gudang', 'bea_cukai'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($user->is(auth()->user()) && (
            ($data['is_active'] ?? true) === false
            || (isset($data['role']) && $data['role'] !== 'super_admin')
        )) {
            return response()->json(['message' => 'Anda tidak dapat menonaktifkan atau menurunkan role akun sendiri.'], 422);
        }

        $willRemainSuperAdmin = $user->role === 'super_admin'
            && $user->is_active
            && (($data['role'] ?? $user->role) !== 'super_admin' || ($data['is_active'] ?? true) === false);
        if ($willRemainSuperAdmin && User::where('role', 'super_admin')->where('is_active', true)->count() <= 1) {
            return response()->json(['message' => 'Sistem harus memiliki minimal satu Super Admin aktif.'], 422);
        }

        $user->update($data);
        $this->audit($request, 'UPDATE_USER', "Memperbarui pengguna {$user->username}");

        return response()->json([
            'data' => $user->fresh()->only(['id', 'name', 'username', 'email', 'role', 'is_active']),
        ]);
    }

    private function audit(Request $request, string $action, string $description): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'description' => $description,
            'ip_address' => $request->ip(),
        ]);
    }
}
