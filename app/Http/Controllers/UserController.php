<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller
{
    private string $guard = 'web';

    public function index()
    {
        $users = DB::table('users')
            ->orderByDesc('id')
            ->paginate(15);

        $userIds = $users->getCollection()->pluck('id');
        $userModelType = \App\Models\User::class;

        $roleMap = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', $userModelType)
            ->whereIn('model_has_roles.model_id', $userIds)
            ->select('model_has_roles.model_id', 'roles.id as role_id', 'roles.name as role_name')
            ->get()
            ->groupBy('model_id');

        $users->getCollection()->transform(function ($u) use ($roleMap) {
            $roles = $roleMap->get($u->id, collect());
            $u->role_id = $roles->first()->role_id ?? null;
            $u->role_name = $roles->first()->role_name ?? '';
            return $u;
        });

        $roles = DB::table('roles')
            ->where('guard_name', $this->guard)
            ->orderBy('name')
            ->get();

        return view('access.users', compact('users', 'roles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['nullable', 'exists:roles,id'],
        ]);

        $userId = DB::table('users')->insertGetId([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->syncUserRole($userId, $data['role_id'] ?? null);

        return back()->with('success', 'User berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $exists = DB::table('users')->where('id', $id)->exists();
        abort_unless($exists, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role_id' => ['nullable', 'exists:roles,id'],
        ]);

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'updated_at' => now(),
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        DB::table('users')->where('id', $id)->update($payload);
        $this->syncUserRole($id, $data['role_id'] ?? null);

        return back()->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id)
    {
        if ($request->user()?->id === $id) {
            return back()->withErrors(['user' => 'Tidak bisa menghapus akun sendiri.']);
        }

        $userModelType = \App\Models\User::class;

        DB::transaction(function () use ($id, $userModelType) {
            DB::table('model_has_roles')
                ->where('model_type', $userModelType)
                ->where('model_id', $id)
                ->delete();

            DB::table('users')->where('id', $id)->delete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', 'User berhasil dihapus.');
    }

    private function syncUserRole(int $userId, ?int $roleId): void
    {
        $userModelType = \App\Models\User::class;

        DB::transaction(function () use ($userId, $roleId, $userModelType) {
            DB::table('model_has_roles')
                ->where('model_type', $userModelType)
                ->where('model_id', $userId)
                ->delete();

            if ($roleId) {
                DB::table('model_has_roles')->insert([
                    'role_id' => $roleId,
                    'model_type' => $userModelType,
                    'model_id' => $userId,
                ]);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
