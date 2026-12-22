@extends('layouts.app')

@section('title', 'Settings & Users')
@section('breadcrumb', 'Settings & Sistem / Users')

@section('content')
    <div class="flex items-center justify-between mb-5">
        <div>
            <h1 class="text-xl font-bold text-[#0f2422]">Manajemen User Internal</h1>
            <p class="text-sm text-[#58706d]">Atur akun staf dan role jabatan ERP Hasanah Tours.</p>
        </div>
        <button type="button" onclick="document.getElementById('addUserModal').classList.remove('hidden')"
                class="px-4 py-2 rounded-lg bg-[#033835] text-white text-sm font-medium hover:bg-[#054e4a]">
            + Tambah User
        </button>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-2.5 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-4 py-2.5 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bg-white rounded-xl border border-[#dce8e5] overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#f3f7f6] text-[#4d6b68] text-xs uppercase border-b border-[#dce8e5]">
                <tr>
                    <th class="px-4 py-3 w-12">#</th>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#eaf1ef]">
                @forelse ($users as $user)
                    @php
                        $userId = is_object($user) ? $user->id : $user['id'];
                        $roleName = data_get($user, 'role_name')
                            ?: (method_exists($user, 'getRoleNames') ? $user->getRoleNames()->first() : '')
                            ?: (data_get($user, 'roles.0.name') ?? '');
                    @endphp
                    <tr class="hover:bg-[#f9fcfb]">
                        <td class="px-4 py-3 text-[#6a827f]">{{ $users->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-medium text-[#0f2422]">{{ $user->name }}</td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3">
                            @if ($roleName)
                                <span class="px-2.5 py-0.5 rounded-md bg-[#e4f0ed] text-[#033835] text-xs font-medium">{{ $roleName }}</span>
                            @else
                                <span class="text-xs text-[#6a827f]">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            @if (strtolower($roleName) !== 'admin')
                                <button type="button"
                                        data-id="{{ $userId }}"
                                        data-name="{{ $user->name }}"
                                        data-email="{{ $user->email }}"
                                        data-role="{{ $roleName }}"
                                        onclick="openEditUser(this)"
                                        class="text-xs font-medium text-[#033835] hover:underline">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('settings.users.destroy', $userId) }}" class="inline" onsubmit="return confirm('Hapus user ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-red-600 hover:underline">Hapus</button>
                                </form>
                            @else
                                <span class="text-xs text-[#6a827f] italic">Superadmin</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-[#6a827f]">Belum ada user.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>

    <!-- Modal Tambah -->
    <div id="addUserModal" class="{{ $errors->any() && !old('_edit_id') ? '' : 'hidden' }} fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl border border-[#dce8e5] w-full max-w-md p-6">
            <h2 class="text-lg font-bold text-[#0f2422] mb-4">Tambah User</h2>
            <form method="POST" action="{{ route('settings.users.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-[#4d6b68] mb-1">Nama</label>
                    <input name="name" value="{{ old('_edit_id') ? '' : old('name') }}" placeholder="Nama lengkap" required class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#4d6b68] mb-1">Email</label>
                    <input name="email" type="email" value="{{ old('_edit_id') ? '' : old('email') }}" placeholder="Email internal" required class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#4d6b68] mb-1">Password</label>
                    <input name="password" type="password" placeholder="Min 8 karakter" required class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#4d6b68] mb-1">Role</label>
                    <select name="role" class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm bg-white">
                        <option value="">-- Pilih Role --</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->name }}" @selected(!old('_edit_id') && old('role') === $role->name)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" onclick="document.getElementById('addUserModal').classList.add('hidden')" class="px-4 py-2 rounded-lg border text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#033835] text-white text-sm font-medium">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div id="editUserModal" class="{{ $errors->any() && old('_edit_id') ? '' : 'hidden' }} fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl border border-[#dce8e5] w-full max-w-md p-6">
            <h2 class="text-lg font-bold text-[#0f2422] mb-4">Edit User</h2>
            <form id="editUserForm" method="POST" action="{{ old('_edit_id') ? route('settings.users.update', old('_edit_id')) : '#' }}" class="space-y-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="_edit_id" id="edit_id" value="{{ old('_edit_id') }}">
                <div>
                    <label class="block text-xs font-medium text-[#4d6b68] mb-1">Nama</label>
                    <input id="edit_name" name="name" value="{{ old('_edit_id') ? old('name') : '' }}" required class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#4d6b68] mb-1">Email</label>
                    <input id="edit_email" name="email" type="email" value="{{ old('_edit_id') ? old('email') : '' }}" required class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#4d6b68] mb-1">Password Baru</label>
                    <input name="password" type="password" placeholder="Kosongkan jika tidak ganti" class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#4d6b68] mb-1">Role</label>
                    <select id="edit_role" name="role" class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm bg-white">
                        <option value="">-- Pilih Role --</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->name }}" @selected(old('_edit_id') && old('role') === $role->name)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" onclick="document.getElementById('editUserModal').classList.add('hidden')" class="px-4 py-2 rounded-lg border text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#033835] text-white text-sm font-medium">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const updateUserUrl = "{{ route('settings.users.update', '__ID__') }}";

        function openEditUser(btn) {
            const form = document.getElementById('editUserForm');
            form.action = updateUserUrl.replace('__ID__', btn.dataset.id);
            document.getElementById('edit_id').value = btn.dataset.id;
            document.getElementById('edit_name').value = btn.dataset.name;
            document.getElementById('edit_email').value = btn.dataset.email;
            document.getElementById('edit_role').value = btn.dataset.role;
            document.getElementById('editUserModal').classList.remove('hidden');
        }
    </script>
@endsection
