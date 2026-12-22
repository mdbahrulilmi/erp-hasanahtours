@extends('layouts.app')

@section('title', 'Pengaturan Akses')
@section('breadcrumb', 'Settings & Sistem / Akses & Role')

@section('content')
    @php $totalPerms = $permissions->flatten()->count(); @endphp

    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
        <div>
            <h1 class="text-xl font-bold text-[#0f2422] tracking-tight">Role &amp; Permission</h1>
            <p class="text-sm text-[#58706d] mt-0.5">
                {{ $roles->count() }} role, {{ $totalPerms }} permission dalam {{ $permissions->count() }} modul.
            </p>
        </div>
        <button type="button" onclick="openModal('addRoleModal')"
                class="px-4 py-2 rounded-lg bg-[#033835] text-white text-sm font-medium hover:bg-[#054e4a]">
            + Tambah Role
        </button>
    </div>

    @if (session('success'))
        <div class="mb-3 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-3 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div>
        <nav class="flex gap-1 overflow-x-auto border-b border-[#dce8e5] mb-3" role="tablist" aria-label="Daftar role">
            @foreach ($roles as $role)
                <button type="button" role="tab" data-tab="{{ $role->id }}" onclick="showRole('{{ $role->id }}')"
                        class="role-tab shrink-0 px-4 py-2 -mb-px border-b-2 border-transparent text-sm font-medium text-[#6a827f] hover:text-[#033835] aria-selected:border-[#033835] aria-selected:text-[#033835]">
                    {{ Str::headline($role->name) }}
                </button>
            @endforeach
        </nav>

        <div>
            @forelse ($roles as $role)
                @php
                    $isAdmin = strtolower($role->name) === 'admin';
                    $assigned = $rolePermissions[$role->id] ?? [];
                @endphp
                <section data-panel="{{ $role->id }}" class="role-panel hidden bg-white rounded-xl border border-[#dce8e5]">
                    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5">
                        <h2 class="text-sm font-bold text-[#0f2422]">{{ Str::headline($role->name) }}</h2>
                        @unless ($isAdmin)
                            <div class="flex items-center gap-4 text-sm">
                                <button type="button" data-id="{{ $role->id }}" data-name="{{ $role->name }}"
                                        onclick="openEditRole(this)" class="text-[#033835] hover:underline">Ubah nama</button>
                                <form method="POST" action="{{ route('settings.access.roles.destroy', $role->id) }}"
                                      onsubmit="return confirm({{ Js::from('Hapus role ' . $role->name . '?') }})">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                </form>
                            </div>
                        @endunless
                    </div>

                    @if ($isAdmin)
                        <div class="mx-4 mb-4 rounded-lg bg-emerald-50 p-4 text-center">
                            <p class="text-base font-bold text-emerald-800">Full Access</p>
                            <p class="text-sm text-emerald-700 mt-1">Admin bisa membuka semua menu. Tidak perlu diatur.</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('settings.access.roles.permissions', $role->id) }}" oninput="refresh(this)">
                            @csrf
                            @method('PUT')
                            <div class="px-4 pb-2.5">
                                <input type="search" placeholder="Cari akses, misal: user" aria-label="Cari akses"
                                       oninput="event.stopPropagation(); search(this)"
                                       onkeydown="if (event.key === 'Enter') event.preventDefault()"
                                       class="w-full rounded-lg border border-[#dce8e5] bg-[#f7faf9] px-3 py-1.5 text-sm">
                            </div>

                            @foreach ($permissions as $group => $items)
                                <div class="module flex flex-col sm:flex-row sm:items-start gap-2 px-4 py-2 border-t border-[#eef4f2]">
                                    <label class="inline-flex shrink-0 sm:w-40 items-center gap-2 py-1 text-xs font-semibold text-[#0f2422] cursor-pointer">
                                        <input type="checkbox" onchange="toggleModule(this)" class="module-check w-4 h-4 accent-[#033835]">
                                        {{ Str::headline($group) }}
                                    </label>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($items as $perm)
                                            <label class="perm cursor-pointer" data-text="{{ Str::lower($group . ' ' . str_replace(['.', '-', '_'], ' ', $perm->name)) }}">
                                                <input type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                                                       @checked(in_array((int) $perm->id, $assigned, true))
                                                       class="perm-check sr-only peer">
                                                <span class="block rounded-full border border-[#dce8e5] px-2.5 py-1 text-xs text-[#58706d] peer-checked:bg-[#033835] peer-checked:border-[#033835] peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-amber-400">
                                                    {{ Str::headline(str_replace('.', ' ', $perm->name)) }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                            <div class="sticky bottom-0 flex items-center justify-between gap-3 px-4 py-2.5 bg-white border-t border-[#dce8e5] rounded-b-xl">
                                <p class="text-sm text-[#58706d]"><span class="count font-bold"></span> akses dipilih</p>
                                <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#033835] text-white text-sm font-medium hover:bg-[#054e4a]">Simpan Akses</button>
                            </div>
                        </form>
                    @endif
                </section>
            @empty
                <p class="p-10 text-center text-sm text-[#6a827f]">Belum ada role. Klik Tambah Role.</p>
            @endforelse
        </div>
    </div>

    <div id="addRoleModal" class="hidden fixed inset-0 z-50 bg-black/45 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl w-full max-w-md p-6 shadow-xl">
            <h2 class="text-lg font-bold text-[#0f2422] mb-4">Tambah Role</h2>
            <form method="POST" action="{{ route('settings.access.roles.store') }}" class="space-y-4">
                @csrf
                <input name="name" placeholder="Contoh: Supervisor, CS" aria-label="Nama Role" required
                       class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeModal('addRoleModal')" class="px-4 py-2 rounded-lg border border-[#cadbd7] text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#033835] text-white text-sm font-medium">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div id="editRoleModal" class="hidden fixed inset-0 z-50 bg-black/45 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl w-full max-w-md p-6 shadow-xl">
            <h2 class="text-lg font-bold text-[#0f2422] mb-4">Edit Nama Role</h2>
            <form id="editRoleForm" method="POST" action="#" class="space-y-4">
                @csrf
                @method('PUT')
                <input id="edit_role_name" name="name" aria-label="Nama Role" required
                       class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeModal('editRoleModal')" class="px-4 py-2 rounded-lg border border-[#cadbd7] text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#033835] text-white text-sm font-medium">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const updateRoleUrl = "{{ route('settings.access.roles.update', '__ID__') }}";

        function openModal(id) {
            document.getElementById(id).classList.remove('hidden');
        }

        function closeModal(id) {
            document.getElementById(id).classList.add('hidden');
        }

        function openEditRole(btn) {
            document.getElementById('editRoleForm').action = updateRoleUrl.replace('__ID__', btn.dataset.id);
            document.getElementById('edit_role_name').value = btn.dataset.name;
            openModal('editRoleModal');
        }

        function showRole(id) {
            document.querySelectorAll('.role-panel').forEach((p) => p.classList.toggle('hidden', p.dataset.panel !== id));
            document.querySelectorAll('.role-tab').forEach((t) => t.setAttribute('aria-selected', String(t.dataset.tab === id)));
            sessionStorage.setItem('role', id);
        }

        function refresh(form) {
            form.querySelectorAll('.module').forEach((m) => {
                const all = m.querySelectorAll('.perm-check');
                const on = m.querySelectorAll('.perm-check:checked').length;
                const master = m.querySelector('.module-check');
                master.checked = on === all.length;
                master.indeterminate = on > 0 && on < all.length;
            });
            form.querySelector('.count').textContent = form.querySelectorAll('.perm-check:checked').length;
        }

        function toggleModule(master) {
            master.closest('.module').querySelectorAll('.perm-check').forEach((cb) => cb.checked = master.checked);
        }

        function search(input) {
            const q = input.value.trim().toLowerCase();
            input.form.querySelectorAll('.module').forEach((m) => {
                let found = false;
                m.querySelectorAll('.perm').forEach((p) => {
                    const match = p.dataset.text.includes(q);
                    p.classList.toggle('hidden', !match);
                    found = found || match;
                });
                m.classList.toggle('hidden', !found);
            });
        }

        document.querySelectorAll('.role-panel form .count').forEach((c) => refresh(c.closest('form')));

        const tabs = [...document.querySelectorAll('.role-tab')].map((t) => t.dataset.tab);
        const saved = sessionStorage.getItem('role');
        if (tabs.length) showRole(tabs.includes(saved) ? saved : tabs[0]);
    </script>
@endsection
