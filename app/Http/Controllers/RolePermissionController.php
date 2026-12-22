<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionController extends Controller
{
    private string $guard = 'web';

    public function index()
    {
        $roles = DB::table('roles')
            ->where('guard_name', $this->guard)
            ->orderBy('id')
            ->get();

        $permissions = DB::table('permissions')
            ->where('guard_name', $this->guard)
            ->orderBy('name')
            ->get()
            ->groupBy(fn ($p) => explode('.', $p->name)[0] ?? 'umum');

        $rolePermissions = DB::table('role_has_permissions')
            ->get()
            ->groupBy('role_id')
            ->map(fn ($rows) => $rows->pluck('permission_id')->map(fn ($id) => (int) $id)->all());

        return view('access.roles', compact('roles', 'permissions', 'rolePermissions'));
    }

    public function storeRole(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
        ]);

        DB::table('roles')->insert([
            'name' => strtolower(trim($data['name'])),
            'guard_name' => $this->guard,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', 'Role berhasil ditambahkan.');
    }

    public function updateRole(Request $request, int $role)
    {
        abort_unless(DB::table('roles')->where('id', $role)->exists(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role)],
        ]);

        DB::table('roles')->where('id', $role)->update([
            'name' => strtolower(trim($data['name'])),
            'updated_at' => now(),
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', 'Role berhasil diperbarui.');
    }

    public function destroyRole(int $role)
    {
        $row = DB::table('roles')->where('id', $role)->first();
        abort_unless($row, 404);

        if ($row->name === 'direktur') {
            return back()->withErrors(['role' => 'Role direktur tidak boleh dihapus.']);
        }

        DB::transaction(function () use ($role) {
            DB::table('role_has_permissions')->where('role_id', $role)->delete();
            DB::table('model_has_roles')->where('role_id', $role)->delete();
            DB::table('roles')->where('id', $role)->delete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', 'Role berhasil dihapus.');
    }

    public function syncPermissions(Request $request, int $role)
    {
        abort_unless(DB::table('roles')->where('id', $role)->exists(), 404);

        $validIds = DB::table('permissions')
            ->where('guard_name', $this->guard)
            ->whereIn('id', $request->input('permissions', []))
            ->pluck('id');

        DB::transaction(function () use ($role, $validIds) {
            DB::table('role_has_permissions')->where('role_id', $role)->delete();

            if ($validIds->isNotEmpty()) {
                DB::table('role_has_permissions')->insert(
                    $validIds->map(fn ($pid) => [
                        'permission_id' => $pid,
                        'role_id' => $role,
                    ])->all()
                );
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', 'Hak akses role berhasil disimpan.');
    }

    public function storePermission(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:permissions,name'],
        ]);

        DB::table('permissions')->insert([
            'name' => strtolower(trim($data['name'])),
            'guard_name' => $this->guard,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', 'Permission berhasil ditambahkan.');
    }

    public function destroyPermission(int $permission)
    {
        abort_unless(DB::table('permissions')->where('id', $permission)->exists(), 404);

        DB::transaction(function () use ($permission) {
            DB::table('role_has_permissions')->where('permission_id', $permission)->delete();
            DB::table('model_has_permissions')->where('permission_id', $permission)->delete();
            DB::table('permissions')->where('id', $permission)->delete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', 'Permission berhasil dihapus.');
    }
}
