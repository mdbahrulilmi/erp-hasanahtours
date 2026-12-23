
@extends('layouts.app')

@section('title', 'Master ' . $meta['title'])
@section('breadcrumb', 'Master Data / ' . $meta['title'])

@section('content')
@php
    $isHpp = $type === 'hpps';
    $isHotel = $type === 'hotels';
    $isPackageType = $type === 'package-types';

    $categories = [
        'transportasi' => 'Transportasi',
        'akomodasi' => 'Akomodasi',
        'konsumsi' => 'Konsumsi',
        'visa' => 'Visa dan Dokumen',
        'perlengkapan' => 'Perlengkapan',
        'sdm' => 'SDM dan Petugas',
        'operasional' => 'Operasional',
        'lainnya' => 'Lainnya',
    ];

    $currencies = ['IDR', 'SAR', 'USD', 'EUR'];

    $oldEditId = old('_edit_id');
@endphp

<div class="flex items-center justify-between mb-5">
    <div>
        <h1 class="text-xl font-bold text-[#0f2422]">
            Master {{ $meta['title'] }}
        </h1>
        <p class="text-sm text-[#58706d]">
            Kelola data referensi {{ strtolower($meta['title']) }} untuk ERP Hasanah Tours.
        </p>
    </div>

    <button type="button" onclick="openAddModal()"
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
        <div class="font-semibold mb-1">Terjadi kesalahan:</div>
        <ul class="list-disc list-inside">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="bg-white rounded-xl border border-[#dce8e5] overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-[#f3f7f6] text-[#4d6b68] text-xs uppercase border-b border-[#dce8e5]">
            <tr>
                <th class="px-4 py-3 w-14">#</th>
                @foreach ($meta['columns'] as $col)
                    <th class="px-4 py-3 whitespace-nowrap">
                        {{ $meta['labels'][array_search($col, $meta['columns'])] ?? $col }}
                    </th>
                @endforeach
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>

        <tbody class="divide-y divide-[#eaf1ef]">
            @forelse ($rows as $row)
                <tr class="hover:bg-[#f9fcfb]">
                    <td class="px-4 py-3 text-[#6a827f]">
                        {{ $rows->firstItem() + $loop->index }}
                    </td>

                    @foreach ($meta['columns'] as $col)
                        <td class="px-4 py-3">
                            @if ($col === 'is_active')
                                <form method="POST"
                                    action="{{ route('master.toggle', [$type, $row->id]) }}"
                                    class="inline">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit"
                                        class="px-2.5 py-0.5 rounded-full text-xs font-medium cursor-pointer transition {{ $row->$col ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                        {{ $row->$col ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>

                            @elseif ($col === 'allowed_currencies')
                                <div class="flex flex-wrap gap-1">
                                    @foreach (json_decode($row->$col, true) ?? [] as $currency)
                                        <span class="px-2 py-1 rounded bg-slate-100 text-xs font-medium">
                                            {{ $currency }}
                                        </span>
                                    @endforeach
                                </div>

                            @elseif ($col === 'calculation_basis')
                                {{ [
                                    'pax' => 'Per Jamaah',
                                    'kamar' => 'Per Kamar',
                                    'group' => 'Per Group',
                                    'hari' => 'Per Hari',
                                ][$row->$col] ?? $row->$col }}

                            @elseif ($col === 'category')
                                {{ ucfirst($row->$col) }}

                            @elseif ($col === 'star')
                                {{ $row->$col ? $row->$col . ' ★' : '-' }}

                            @elseif ($col === 'description')
                                <span class="text-gray-500">
                                    {{ $row->$col ?: '-' }}
                                </span>

                            @else
                                {{ $row->$col ?? '-' }}
                            @endif
                        </td>
                    @endforeach

                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                        <button type="button"
                            data-row="{{ json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                            onclick="openEditModal(this)"
                            class="text-xs font-medium text-[#033835] hover:underline">
                            Edit
                        </button>

                        <form method="POST"
                            action="{{ route('master.destroy', [$type, $row->id]) }}"
                            class="inline"
                            onsubmit="return confirm('Hapus data ini?')">
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="text-xs text-red-600 hover:underline">
                                Hapus
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($meta['columns']) + 2 }}"
                        class="px-4 py-8 text-center text-[#6a827f]">
                        Belum ada data {{ strtolower($meta['title']) }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $rows->links() }}
</div>

{{-- MODAL TAMBAH DAN EDIT --}}
<div id="masterModal"
    class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4 overflow-y-auto">

    <div class="bg-white rounded-xl border border-[#dce8e5] w-full {{ $isHpp ? 'max-w-3xl' : 'max-w-md' }} p-6 my-auto">

        <div class="flex items-center justify-between mb-5">
            <div>
                <h2 id="modalTitle" class="text-lg font-bold text-[#0f2422]">
                    Tambah {{ $meta['title'] }}
                </h2>
                <p class="text-xs text-[#6a827f] mt-1">
                    Lengkapi informasi data master.
                </p>
            </div>

            <button type="button" onclick="closeMasterModal()"
                class="text-gray-400 hover:text-gray-700 text-xl">
                &times;
            </button>
        </div>

        <form id="masterForm" method="POST"
            action="{{ route('master.store', $type) }}"
            class="space-y-4">

            @csrf

            <input type="hidden" name="_method" id="formMethod" value="POST">
            <input type="hidden" name="_edit_id" id="edit_id">

            @if ($isHpp)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="field_name" class="master-label">Nama Komponen</label>
                        <input id="field_name" name="name" type="text" value="{{ old('name', '') }}" required maxlength="150" placeholder="Contoh: Hotel Makkah" class="master-field">
                    </div>
                    <div>
                        <label for="field_code" class="master-label">Kode Komponen <span class="text-emerald-600">(Otomatis)</span></label>
                        <input id="field_code" name="code" type="text" value="{{ old('code', '') }}" required readonly placeholder="Kode otomatis" class="master-field bg-gray-100 font-mono font-semibold text-emerald-700">
                    </div>
                    <div>
                        <label for="field_category" class="master-label">Kategori</label>
                        <select id="field_category" name="category" required class="master-field">
                            <option value="">Pilih Kategori</option>
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="field_unit" class="master-label">Satuan</label>
                        <input id="field_unit" name="unit" type="text" value="{{ old('unit', '') }}" required placeholder="Malam, Tiket, Orang" class="master-field">
                    </div>
                    <div>
                        <label class="master-label">Mata Uang</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            @foreach ($currencies as $currency)
                                <label class="flex items-center gap-2 rounded-lg border border-gray-200 p-3 hover:border-emerald-500 hover:bg-emerald-50 cursor-pointer transition">
                                    <input type="checkbox" name="allowed_currencies[]" value="{{ $currency }}" class="currency-field" @checked(in_array($currency, old('allowed_currencies', [])))>
                                    <span class="text-sm font-medium">{{ $currency }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label for="field_sort_order" class="master-label">Urutan</label>
                        <input id="field_sort_order" type="number" name="sort_order" min="0" value="{{ old('sort_order', 0) }}" class="master-field">
                    </div>
                </div>
            @else
                <div>
                    <label class="master-label">Nama</label>
                    <input id="field_name" name="name" value="{{ old('name', '') }}" required class="master-field">
                </div>
                @if ($isHotel)
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="master-label">Jarak</label>
                            <input id="field_distance" name="distance" value="{{ old('distance', '') }}" placeholder="100 Meter" class="master-field">
                        </div>
                        <div>
                            <label class="master-label">Bintang</label>
                            <input id="field_star" name="star" type="number" min="1" max="5" value="{{ old('star', '') }}" class="master-field">
                        </div>
                        <div>
                            <label class="master-label">Latitude</label>
                            <input id="field_latitude" name="latitude" type="number" step="any" value="{{ old('latitude', '') }}" class="master-field">
                        </div>
                        <div>
                            <label class="master-label">Longitude</label>
                            <input id="field_longitude" name="longitude" type="number" step="any" value="{{ old('longitude', '') }}" class="master-field">
                        </div>
                    </div>
                    <div>
                        <label class="master-label">Alamat</label>
                        <textarea id="field_address" name="address" rows="2" class="master-field">{{ old('address', '') }}</textarea>
                    </div>
                @elseif ($isPackageType)
                    <div>
                        <label class="master-label">Kategori Paket</label>
                        <select id="field_type" name="type" required class="master-field">
                            <option value="">Pilih Kategori</option>
                            @foreach (['Umroh', 'Haji', 'Wisata'] as $cat)
                                <option value="{{ $cat }}" @selected(old('type') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            @endif

            <label class="inline-flex items-center gap-2 text-xs text-[#4d6b68] pt-1">
                <input id="field_is_active" type="checkbox"
                    name="is_active" value="1"
                    {{ $oldEditId ? (old('is_active') ? 'checked' : '') : 'checked' }}
                    class="rounded border-[#cadbd7]">
                Aktif
            </label>

            <div class="flex justify-end gap-2 pt-4 border-t border-[#eaf1ef]">
                <button type="button" onclick="closeMasterModal()"
                    class="px-4 py-2 rounded-lg border border-[#cadbd7] text-sm hover:bg-gray-50">
                    Batal
                </button>

                <button id="submitButton" type="submit"
                    class="px-5 py-2 rounded-lg bg-[#033835] text-white text-sm font-medium hover:bg-[#054e4a]">
                    Simpan
                </button>
            </div>

        </form>
    </div>
</div>

<style>
    .master-label {
        display: block;
        font-size: 12px;
        font-weight: 500;
        color: #4d6b68;
        margin-bottom: 6px;
    }

    .master-field {
        width: 100%;
        border: 1px solid #cadbd7;
        border-radius: 8px;
        padding: 9px 12px;
        font-size: 13px;
        background: white;
        color: #0f2422;
        outline: none;
    }

    .master-field:focus {
        border-color: #033835;
        box-shadow: 0 0 0 2px rgba(3, 56, 53, .08);
    }
</style>

<script>
    const masterType = @json($type);
    const storeUrl = @json(route('master.store', $type));
    const updateUrlTemplate = @json(route('master.update', [$type, '__ID__']));

    const modal = document.getElementById('masterModal');
    const form = document.getElementById('masterForm');

    function setField(name, value) {
        const element = document.getElementById('field_' + name);

        if (element) {
            element.value = value ?? '';
        }
    }

    function resetMasterForm() {
        form.reset();

        document.getElementById('edit_id').value = '';
        document.getElementById('formMethod').value = 'POST';

        form.action = storeUrl;

        document.getElementById('field_is_active').checked = true;

        document.querySelectorAll('.currency-field').forEach(input => {
            input.checked = masterType === 'hpps' && input.value === 'IDR';
        });
    }

    function openAddModal() {
        resetMasterForm();

        document.getElementById('modalTitle').textContent = 'Tambah {{ $meta['title'] }}';
        document.getElementById('submitButton').textContent = 'Simpan';

        modal.classList.remove('hidden');
    }

    function openEditModal(button) {
        resetMasterForm();

        const row = JSON.parse(button.dataset.row);

        document.getElementById('modalTitle').textContent = 'Edit {{ $meta['title'] }}';
        document.getElementById('submitButton').textContent = 'Update';

        document.getElementById('edit_id').value = row.id;
        document.getElementById('formMethod').value = 'PUT';

        form.action = updateUrlTemplate.replace('__ID__', row.id);

        setField('name', row.name);
        document.getElementById('field_is_active').checked = Boolean(Number(row.is_active));

        if (masterType === 'hpps') {
            setField('code', row.code);
            setField('category', row.category);
            setField('unit', row.unit);
            setField('calculation_basis', row.calculation_basis);
            setField('sort_order', row.sort_order);
            setField('description', row.description);

            let currencies = [];

            try {
                currencies = typeof row.allowed_currencies === 'string'
                    ? JSON.parse(row.allowed_currencies)
                    : row.allowed_currencies ?? [];
            } catch (error) {
                currencies = [];
            }

            document.querySelectorAll('.currency-field').forEach(input => {
                input.checked = currencies.includes(input.value);
            });
        }

        if (masterType === 'hotels') {
            setField('distance', row.distance);
            setField('star', row.star);
            setField('latitude', row.latitude);
            setField('longitude', row.longitude);
            setField('address', row.address);
        }

        if (masterType === 'package-types') {
            setField('type', row.type);
        }

        modal.classList.remove('hidden');
    }

    function closeMasterModal() {
        modal.classList.add('hidden');
    }

    modal.addEventListener('click', function(event) {
        if (event.target === modal) {
            closeMasterModal();
        }
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeMasterModal();
        }
    });

    @if ($errors->any() && $oldEditId)
        document.getElementById('modalTitle').textContent = 'Edit {{ $meta['title'] }}';
        document.getElementById('submitButton').textContent = 'Update';
        document.getElementById('formMethod').value = 'PUT';
        form.action = updateUrlTemplate.replace('__ID__', @json($oldEditId));
    @elseif ($errors->any())
        document.getElementById('modalTitle').textContent = 'Tambah {{ $meta['title'] }}';
    @endif
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const nameField = document.getElementById('field_name');
    const codeField = document.getElementById('field_code');
    if (!nameField || !codeField) return;
    const generateCode = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
    nameField.addEventListener('input', () => codeField.value = generateCode(nameField.value));
    if (!codeField.value && nameField.value) codeField.value = generateCode(nameField.value);
});
</script>
@endsection
