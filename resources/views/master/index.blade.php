@extends('layouts.app')

@section('title', 'Master ' . $meta['title'])
@section('breadcrumb', 'Master Data / ' . $meta['title'])

@section('content')
    <div class="flex items-center justify-between mb-5">
        <div>
            <h1 class="text-xl font-bold text-[#0f2422]">Master {{ $meta['title'] }}</h1>
            <p class="text-sm text-[#58706d]">Kelola data referensi {{ strtolower($meta['title']) }} untuk ERP Hasanah Tours.</p>
        </div>
        <button type="button" onclick="document.getElementById('addModal').classList.remove('hidden')"
                class="px-4 py-2 rounded-lg bg-[#033835] text-white text-sm font-medium hover:bg-[#054e4a]">
            + Tambah {{ $meta['title'] }}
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
                    <th class="px-4 py-3 w-14">#</th>
                    @foreach ($meta['labels'] as $label)
                        <th class="px-4 py-3">{{ $label }}</th>
                    @endforeach
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#eaf1ef]">
                @forelse ($rows as $row)
                    <tr class="hover:bg-[#f9fcfb]">
                        <td class="px-4 py-3 text-[#6a827f]">{{ $rows->firstItem() + $loop->index }}</td>
                        @foreach ($meta['columns'] as $col)
                            <td class="px-4 py-3">
                                @if ($col === 'is_active')
                                    <form method="POST" action="{{ route('master.toggle', [$type, $row->id]) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                title="Klik untuk ubah status"
                                                class="px-2.5 py-0.5 rounded-full text-xs font-medium cursor-pointer transition {{ $row->$col ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                            {{ $row->$col ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                @elseif ($col === 'star')
                                    {{ $row->$col ? $row->$col . '★' : '-' }}
                                @else
                                    {{ $row->$col ?? '-' }}
                                @endif
                            </td>
                        @endforeach
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                            <button type="button"
                                    data-row='@json($row)'
                                    onclick="openEditModal(this)"
                                    class="text-xs font-medium text-[#033835] hover:underline">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('master.destroy', [$type, $row->id]) }}" class="inline" onsubmit="return confirm('Hapus data ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-xs text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($meta['columns']) + 2 }}" class="px-4 py-8 text-center text-[#6a827f]">
                            Belum ada data {{ strtolower($meta['title']) }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $rows->links() }}</div>

    <!-- Modal Tambah -->
    <div id="addModal" class="{{ $errors->any() && !old('_edit_id') ? '' : 'hidden' }} fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl border border-[#dce8e5] w-full max-w-md p-6">
            <h2 class="text-lg font-bold text-[#0f2422] mb-4">Tambah {{ $meta['title'] }}</h2>
            <form method="POST" action="{{ route('master.store', $type) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-[#4d6b68] mb-1">Nama</label>
                    <input name="name" value="{{ old('_edit_id') ? '' : old('name') }}" required class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                </div>

                @if ($type === 'hotels')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-[#4d6b68] mb-1">Jarak</label>
                            <input name="distance" value="{{ old('_edit_id') ? '' : old('distance') }}" placeholder="100 Meter" class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#4d6b68] mb-1">Bintang</label>
                            <input name="star" type="number" min="1" max="5" value="{{ old('_edit_id') ? '' : old('star') }}" placeholder="3" class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-[#4d6b68] mb-1">Latitude</label>
                            <input name="latitude" type="number" step="any" value="{{ old('_edit_id') ? '' : old('latitude') }}" placeholder="21.4225100" class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#4d6b68] mb-1">Longitude</label>
                            <input name="longitude" type="number" step="any" value="{{ old('_edit_id') ? '' : old('longitude') }}" placeholder="39.8261680" class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#4d6b68] mb-1">Alamat</label>
                        <textarea name="address" rows="2" placeholder="Alamat hotel" class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">{{ old('_edit_id') ? '' : old('address') }}</textarea>
                    </div>
                @elseif ($type === 'package-types')
                    <div>
                        <label class="block text-xs font-medium text-[#4d6b68] mb-1">Kategori Paket</label>
                        <select name="type" required class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm bg-white">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach (['Umroh', 'Haji', 'Wisata'] as $cat)
                                <option value="{{ $cat }}" @selected(!old('_edit_id') && old('type') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <label class="inline-flex items-center gap-2 text-xs text-[#4d6b68] pt-1">
                    <input type="checkbox" name="is_active" value="1" {{ (!old('_edit_id') && old('is_active', '1')) ? 'checked' : '' }} class="rounded border-[#cadbd7]">
                    Aktif
                </label>

                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" onclick="document.getElementById('addModal').classList.add('hidden')" class="px-4 py-2 rounded-lg border text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#033835] text-white text-sm font-medium">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div id="editModal" class="{{ $errors->any() && old('_edit_id') ? '' : 'hidden' }} fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl border border-[#dce8e5] w-full max-w-md p-6">
            <h2 class="text-lg font-bold text-[#0f2422] mb-4">Edit {{ $meta['title'] }}</h2>
            <form id="editForm" method="POST" action="{{ old('_edit_id') ? route('master.update', [$type, old('_edit_id')]) : '#' }}" class="space-y-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="_edit_id" id="edit_id" value="{{ old('_edit_id') }}">

                <div>
                    <label class="block text-xs font-medium text-[#4d6b68] mb-1">Nama</label>
                    <input id="edit_name" name="name" value="{{ old('_edit_id') ? old('name') : '' }}" required class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                </div>

                @if ($type === 'hotels')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-[#4d6b68] mb-1">Jarak</label>
                            <input id="edit_distance" name="distance" value="{{ old('_edit_id') ? old('distance') : '' }}" class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#4d6b68] mb-1">Bintang</label>
                            <input id="edit_star" name="star" type="number" min="1" max="5" value="{{ old('_edit_id') ? old('star') : '' }}" class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-[#4d6b68] mb-1">Latitude</label>
                            <input id="edit_latitude" name="latitude" type="number" step="any" value="{{ old('_edit_id') ? old('latitude') : '' }}" class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#4d6b68] mb-1">Longitude</label>
                            <input id="edit_longitude" name="longitude" type="number" step="any" value="{{ old('_edit_id') ? old('longitude') : '' }}" class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#4d6b68] mb-1">Alamat</label>
                        <textarea id="edit_address" name="address" rows="2" class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm">{{ old('_edit_id') ? old('address') : '' }}</textarea>
                    </div>
                @elseif ($type === 'package-types')
                    <div>
                        <label class="block text-xs font-medium text-[#4d6b68] mb-1">Kategori Paket</label>
                        <select id="edit_type" name="type" required class="w-full rounded-lg border border-[#cadbd7] px-3 py-2 text-sm bg-white">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach (['Umroh', 'Haji', 'Wisata'] as $cat)
                                <option value="{{ $cat }}" @selected(old('_edit_id') && old('type') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <label class="inline-flex items-center gap-2 text-xs text-[#4d6b68] pt-1">
                    <input id="edit_is_active" type="checkbox" name="is_active" value="1" {{ (old('_edit_id') && old('is_active')) ? 'checked' : '' }} class="rounded border-[#cadbd7]">
                    Aktif
                </label>

                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" onclick="document.getElementById('editModal').classList.add('hidden')" class="px-4 py-2 rounded-lg border text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#033835] text-white text-sm font-medium">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const updateUrlTemplate = "{{ route('master.update', [$type, '__ID__']) }}";

        function openEditModal(btn) {
            const row = JSON.parse(btn.dataset.row);
            const form = document.getElementById('editForm');
            form.action = updateUrlTemplate.replace('__ID__', row.id);

            document.getElementById('edit_id').value = row.id ?? '';
            document.getElementById('edit_name').value = row.name ?? '';
            document.getElementById('edit_is_active').checked = Boolean(Number(row.is_active));

            if (document.getElementById('edit_distance')) {
                document.getElementById('edit_distance').value = row.distance ?? '';
                document.getElementById('edit_star').value = row.star ?? '';
                document.getElementById('edit_latitude').value = row.latitude ?? '';
                document.getElementById('edit_longitude').value = row.longitude ?? '';
                document.getElementById('edit_address').value = row.address ?? '';
            }

            if (document.getElementById('edit_type')) {
                document.getElementById('edit_type').value = row.type ?? '';
            }

            document.getElementById('editModal').classList.remove('hidden');
        }
    </script>
@endsection
