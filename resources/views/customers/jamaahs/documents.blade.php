@extends('layouts.app')

@section('title', 'Edit Dokumen Jamaah')
@section('breadcrumb', 'Penjualan & Jamaah / Data Jamaah / Edit Dokumen')

@section('content')
@php
    $data = $jamaah->jamaah;
    $hasKtp = filled($data?->picture_ktp);
    $showDetail = $hasKtp || $errors->any();

    $birthDate = '';
    if ($data?->birth_date) {
        try {
            $birthDate = \Illuminate\Support\Carbon::parse($data->birth_date)->format('Y-m-d');
        } catch (\Throwable $e) {
            $birthDate = '';
        }
    }

    $gender = old('gender', $data?->gender);

    $card = 'rounded-xl border border-[#dce8e5] bg-white shadow-sm';
    $head = 'border-b border-[#e8efed] px-5 py-4';
    $label = 'mb-2 block text-sm font-semibold text-[#263d39]';
    $input = 'w-full rounded-lg border border-[#dce8e5] bg-white px-3 py-2.5 text-sm focus:border-[#08766d] focus:outline-none focus:ring-2 focus:ring-[#08766d]/10';
    $wide = 'sm:col-span-2 xl:col-span-3';

    // Kolom yang dikirim ke server: [name, label, type, nilai]
    $saved = [
        ['name', 'Nama Lengkap', 'text', $data?->name],
        ['nik', 'NIK', 'text', $data?->nik],
        ['birth_place', 'Tempat Lahir', 'text', $data?->birth_place],
        ['birth_date', 'Tanggal Lahir', 'date', $birthDate],
        ['phone', 'Nomor Telepon', 'text', $data?->phone],
        ['email', 'Email', 'email', $data?->email],
        ['job', 'Pekerjaan', 'text', $data?->job],
        ['passport_number', 'Nomor Paspor', 'text', $data?->passport_number],
    ];

    // Kolom tambahan dari KTP
    $sections = [
        'Data Tambahan KTP' => [
            'blood_type' => 'Golongan Darah', 'religion' => 'Agama',
            'marital_status' => 'Status Perkawinan', 'nationality' => 'Kewarganegaraan',
            'valid_until' => 'Berlaku Hingga',
        ],
        'Alamat Sesuai KTP' => [
            'address' => 'Alamat', 'rt_rw' => 'RT/RW', 'village' => 'Kelurahan / Desa',
            'district' => 'Kecamatan', 'city' => 'Kabupaten / Kota', 'province' => 'Provinsi',
        ],
        'Informasi Penerbitan KTP' => [
            'issued_city' => 'Kota Terbit', 'issued_date' => 'Tanggal Terbit',
            'region_code' => 'Kode Wilayah',
        ],
    ];
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#0f2422]">Edit Dokumen Jamaah</h1>
            <p class="mt-1 text-sm text-[#6a827f]">Scan KTP untuk mengisi data identitas otomatis, lalu periksa dan simpan.</p>
        </div>
        <a href="{{ route('customers.jamaahs.show', $jamaah->id) }}"
            class="rounded-lg border border-[#dce8e5] bg-white px-4 py-2.5 text-sm font-semibold text-[#46615d]">Kembali</a>
    </div>

    <div class="{{ $card }} flex items-center gap-4 p-5">
        <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-full bg-[#edf5f3] text-xl font-bold text-[#033835]">
            @if($data?->picture_profile)
                <img src="{{ asset('storage/'.$data->picture_profile) }}" class="h-full w-full object-cover" alt="Foto Profil">
            @else
                {{ strtoupper(substr($data?->name ?? 'J', 0, 1)) }}
            @endif
        </div>
        <div class="min-w-0">
            <h2 class="font-bold text-[#0f2422]">{{ $data?->name ?? 'Nama belum diisi' }}</h2>
            <p class="mt-1 text-sm text-[#80938f]">{{ $data?->code ?? '-' }} · Booking {{ $jamaah->booking?->code ?? '-' }}</p>
        </div>
    </div>

    <form action="{{ route('customers.jamaahs.documents.update', $jamaah->id) }}"
        method="POST" enctype="multipart/form-data" id="documentForm">
        @csrf
        @method('PUT')

        <input type="file" name="picture_ktp" id="picture_ktp" accept="image/jpeg,image/png" class="hidden">

        <div id="scanCard" class="{{ $card }} flex w-full flex-col {{ $hasKtp ? 'hidden' : '' }}">
            <div class="{{ $head }}">
                <h2 class="font-bold text-[#0f2422]">Scan Dokumen KTP</h2>
                <p class="mt-1 text-xs text-[#80938f]">Gunakan kamera atau upload foto KTP.</p>
            </div>

            <div class="flex min-h-0 flex-1 flex-col gap-4 p-5">
                <div id="ocrLoading" class="hidden rounded-lg border border-[#dce8e5] bg-[#f8fbfa] p-4" role="status">
                    <div class="mb-2 flex justify-between text-sm font-semibold text-[#263d39]">
                        <span>Sedang membaca KTP...</span>
                        <span id="ocrPercent">0%</span>
                    </div>
                    <div class="h-2.5 overflow-hidden rounded-full bg-[#e8efed]">
                        <div id="ocrBar" class="h-full rounded-full bg-[#033835] transition-all duration-300" style="width:0%"></div>
                    </div>
                    <p class="mt-2 text-xs text-[#80938f]">Mohon tunggu, jangan tutup halaman ini.</p>
                </div>

                <div class="min-h-0 flex-1 overflow-auto rounded-xl border border-[#dce8e5] bg-[#f8fbfa] p-3">
                    <ktp-capture id="ktpCapture" base="/ktp-kit/" lang="id" min-ktp-score="0"
                        style="display:block;width:100%;--ktp-accent:#033835;--ktp-ok:#059669;--ktp-warn:#d97706;--ktp-bg:#f8fbfa;--ktp-surface:#fff;--ktp-fg:#183b36;--ktp-panel:#fff;--ktp-muted:#80938f;--ktp-font:inherit;">
                    </ktp-capture>
                </div>

                @if($hasKtp)
                    <button type="button" id="cancelKtp" class="w-full text-sm font-semibold text-[#46615d] underline">Batal ganti KTP</button>
                @endif
            </div>
        </div>

        <div id="statusMessage" class="hidden"></div>

        <div id="reviewWarnings" class="mt-3 hidden rounded-lg border border-amber-200 bg-amber-50 p-3">
            <p class="text-sm font-semibold text-amber-800">Perlu diperiksa</p>
            <ul id="reviewWarningsList" class="mt-2 list-disc pl-5 text-xs text-amber-800"></ul>
        </div>

        {{-- Tersembunyi sampai KTP diupload --}}
        <div id="detailSection" class="{{ $showDetail ? '' : 'hidden' }}">
            <div class="{{ $card }} mt-5">
                <div class="{{ $head }}">
                    <h2 class="font-bold text-[#0f2422]">Data Identitas Jamaah</h2>
                    <p class="mt-1 text-xs text-[#80938f]">Periksa hasil OCR. Semua data bisa diedit manual.</p>
                </div>

                <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach($saved as [$field, $title, $type, $value])
                        <div>
                            <label for="{{ $field }}" class="{{ $label }}">{{ $title }}</label>
                            <input type="{{ $type }}" name="{{ $field }}" id="{{ $field }}"
                                value="{{ old($field, $value) }}" class="{{ $input }}"
                                @if($field === 'name') required @endif
                                @if($field === 'nik') maxlength="16" inputmode="numeric" @endif>
                            @error($field) <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    @endforeach

                    <div>
                        <label for="gender" class="{{ $label }}">Jenis Kelamin</label>
                        <select name="gender" id="gender" class="{{ $input }}">
                            <option value="">Pilih Jenis Kelamin</option>
                            <option value="L" @selected($gender === 'L')>Laki-laki</option>
                            <option value="P" @selected($gender === 'P')>Perempuan</option>
                        </select>
                    </div>

                    @foreach($sections as $heading => $fields)
                        <h3 class="{{ $wide }} border-t border-[#e8efed] pt-5 font-semibold text-[#263d39]">{{ $heading }}</h3>
                        @foreach($fields as $field => $title)
                            <div class="{{ $field === 'address' ? $wide : '' }}">
                                <label for="{{ $field }}" class="{{ $label }}">{{ $title }}</label>
                                <input type="text" name="{{ $field }}" id="{{ $field }}"
                                    value="{{ old($field, $data?->{$field}) }}" class="{{ $input }}">
                            </div>
                        @endforeach
                    @endforeach

                    <div class="{{ $wide }}">
                        <label for="desc" class="{{ $label }}">Deskripsi / Catatan</label>
                        <textarea name="desc" id="desc" rows="3" class="{{ $input }}">{{ old('desc', $data?->desc ?? $data?->description) }}</textarea>
                    </div>
                </div>
            </div>

            @php
                $thumb = 'flex h-28 w-40 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-dashed border-[#dce8e5] bg-[#f8fbfa] text-center text-xs text-[#80938f]';
                $button = 'mt-2 cursor-pointer rounded-lg bg-[#edf5f3] px-4 py-2 text-sm font-semibold text-[#033835]';
            @endphp
            <div class="{{ $card }} mt-5">
                <div class="{{ $head }}"><h2 class="font-bold text-[#0f2422]">Dokumen Jamaah</h2></div>
                <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="{{ $thumb }}">
                            <img id="ktpPreview" src="{{ $hasKtp ? asset('storage/'.$data->picture_ktp) : '' }}"
                                class="{{ $hasKtp ? '' : 'hidden' }} h-full w-full object-contain" alt="Foto KTP">
                            <span id="ktpPlaceholder" class="{{ $hasKtp ? 'hidden' : '' }}">Belum ada KTP</span>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-[#263d39]">Foto KTP</p>
                            <button type="button" id="changeKtp" class="{{ $button }}">Ganti KTP</button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4">
                        <div class="{{ $thumb }}">
                            <img id="profilePreview" src="{{ $data?->picture_profile ? asset('storage/'.$data->picture_profile) : '' }}"
                                class="{{ $data?->picture_profile ? '' : 'hidden' }} h-full w-full object-contain" alt="Foto profil">
                            <span id="profilePlaceholder" class="{{ $data?->picture_profile ? 'hidden' : '' }}">Belum ada foto</span>
                        </div>
                        <div>
                            <p class="mb-2 text-sm font-semibold text-[#263d39]">Foto Profil</p>
                            <label for="picture_profile" class="{{ $button }} inline-block">Ganti Foto</label>
                            <input type="file" name="picture_profile" id="picture_profile" accept="image/jpeg,image/png" class="sr-only">
                            <p class="mt-2 text-xs text-[#80938f]">JPG/PNG, maks. 5 MB</p>
                            @error('picture_profile') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="sticky bottom-0 z-10 mt-5 flex justify-end gap-2 rounded-xl border border-[#dce8e5] bg-white p-4 shadow-lg">
                <a href="{{ route('customers.jamaahs.show', $jamaah->id) }}"
                    class="rounded-lg border border-[#dce8e5] px-4 py-2.5 text-sm font-semibold text-[#46615d]">Batal</a>
                <button type="submit" id="submitBtn"
                    class="rounded-lg bg-[#033835] px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-50">Simpan Perubahan</button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const $ = (id) => document.getElementById(id);
    let capture = $('ktpCapture');
    const ktpInput = $('picture_ktp');
    const profileInput = $('picture_profile');
    const MAX_SIZE = 5 * 1024 * 1024;
    let loadingTimer, loadingTimeout, ktpUrl, profileUrl;
    let progress = 0, done = false;

    function showMessage(message, type) {
        const styles = {
            success: 'bg-emerald-50 text-emerald-700',
            error: 'bg-red-50 text-red-700',
            warning: 'bg-amber-50 text-amber-800'
        };
        $('statusMessage').className = `rounded-lg p-3 text-sm ${styles[type]}`;
        $('statusMessage').textContent = message;
    }

    function setProgress(value) {
        $('ocrBar').style.width = `${value}%`;
        $('ocrPercent').textContent = `${Math.round(value)}%`;
    }

    function stopLoading() {
        clearInterval(loadingTimer);
        clearTimeout(loadingTimeout);
        $('ocrLoading').classList.add('hidden');
    }

    // Persentase hanya simulasi, berhenti mendekati 90% sampai hasil datang
    function resetProgress() {
        progress = 0;
        done = false;
        setProgress(0);
    }

    function startLoading() {
        stopLoading();
        $('statusMessage').className = 'hidden';
        $('ocrLoading').classList.remove('hidden');
        capture.setAttribute('data-reading', '');
        // Naik cepat (sekitar 10 detik), lalu berhenti di 95% sampai hasil masuk
        loadingTimer = setInterval(() => {
            progress = Math.min(95, progress + 3);
            setProgress(progress);
        }, 300);
        loadingTimeout = setTimeout(() => {
            stopLoading();
            showMessage('KTP belum berhasil dibaca. Silakan coba foto ulang.', 'error');
        }, 180000);
    }

    function finishLoading() {
        done = true;
        clearInterval(loadingTimer);
        clearTimeout(loadingTimeout);
        setProgress(100);
        loadingTimeout = setTimeout(stopLoading, 600);
    }

    function normalizeDate(value) {
        const match = String(value || '').trim().match(/^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})$/);
        if (!match) return '';
        const [, d, m, y] = match.map(Number);
        const date = new Date(y, m - 1, d);
        if (date.getMonth() !== m - 1 || date.getDate() !== d) return '';
        return `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
    }

    function normalizeGender(value) {
        const g = String(value || '').toUpperCase();
        if (g.includes('PEREMPUAN') || g.includes('WANITA')) return 'P';
        if (g.includes('LAKI') || g.includes('PRIA')) return 'L';
        return '';
    }

    function fillOcrData(data) {
        const fields = {
            name: data.nama,
            nik: data.nik,
            birth_place: data.tempat_lahir,
            birth_date: normalizeDate(data.tanggal_lahir),
            gender: normalizeGender(data.jenis_kelamin),
            job: data.pekerjaan
        };
        // Kiri: kolom database, kanan: nama data dari OCR
        Object.assign(fields, {
            blood_type: data.golongan_darah,
            religion: data.agama,
            marital_status: data.status_perkawinan,
            nationality: data.kewarganegaraan,
            valid_until: data.berlaku_hingga,
            address: data.alamat,
            village: data.kelurahan_desa,
            district: data.kecamatan,
            city: data.kabupaten_kota,
            province: data.provinsi,
            issued_city: data.kota_terbit,
            issued_date: data.tanggal_terbit,
            region_code: data.kode_wilayah,
            rt_rw: data.rt_rw
        });

        Object.entries(fields).forEach(([id, value]) => {
            if (value && $(id)) $(id).value = String(value).trim();
        });
    }

    function setKtpFile(blob) {
        if (!(blob instanceof Blob) || !blob.size) return false;
        const file = new File([blob], `ktp-${Date.now()}.jpg`, { type: blob.type || 'image/jpeg' });
        const transfer = new DataTransfer();
        transfer.items.add(file);
        ktpInput.files = transfer.files;

        if (ktpUrl) URL.revokeObjectURL(ktpUrl);
        ktpUrl = URL.createObjectURL(file);
        $('ktpPreview').src = ktpUrl;
        $('ktpPreview').classList.remove('hidden');
        $('ktpPlaceholder').classList.add('hidden');
        return true;
    }

    function showWarnings(perluDicek) {
        const messages = {
            nik_mismatch: 'Data pada KTP tidak cocok dengan NIK.',
            from_nik: 'Tanggal lahir diambil dari NIK, bukan terbaca langsung dari KTP.',
            low_confidence: 'Sebagian huruf pada nama atau alamat kurang jelas.',
            unstable: 'Hasil pembacaan nama atau alamat tidak konsisten.',
            not_read: 'NIK atau nama belum berhasil dibaca.',
            region_mismatch: 'Kode wilayah pada NIK perlu diperiksa.',
            region_unknown: 'Kode wilayah pada NIK tidak dikenali.'
        };
        const reasons = Object.values(perluDicek || {}).filter(Array.isArray).flat();
        const list = [...new Set(reasons.map(r => messages[r]).filter(Boolean))];

        $('reviewWarningsList').replaceChildren(...list.map(text => {
            const li = document.createElement('li');
            li.textContent = text;
            return li;
        }));
        $('reviewWarnings').classList.toggle('hidden', !list.length);
    }

    // Gaya untuk bagian dalam komponen: gambar dikecilkan agar tidak perlu scroll
    // Kamera selebar container; gambar hanya dikecilkan saat/sesudah dibaca
    const INNER_CSS = `
        video { width: 100% !important; height: auto !important; }
        :host([data-reading]) img, :host([data-reading]) canvas {
            width: auto !important; height: auto !important; max-width: 100% !important;
            max-height: max(180px, calc(100dvh - 24rem)) !important; margin-inline: auto;
        }`;

    // Sembunyikan teks status bawaan, lalu pakai isinya untuk loading bar
    function readStatus(root) {
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
        while (walker.nextNode()) {
            const node = walker.currentNode;
            const text = node.textContent;
            if (!/Membaca baris|Dibaca di perangkat|NIK terbaca/i.test(text)) continue;
            node.parentElement.style.fontSize = '0';

            const line = text.match(/Membaca baris (\d+)\/(\d+)/i);
            if (line) {
                if (!done && $('ocrLoading').classList.contains('hidden')) startLoading();
            } else if (/tidak valid/i.test(text)) {
                stopLoading();
                showMessage('NIK terbaca tetapi tidak valid. Periksa KTP lalu ambil ulang.', 'warning');
            }
        }
    }

    function bindScanner(el) {
        const onPick = (e) => {
            const target = e.composedPath()[0];
            if (target.type === 'file' && target.files.length) {
                resetProgress();
                startLoading();
            }
        };
        el.addEventListener('change', onPick, true);
        el.addEventListener('ktp-result', onResult);

        customElements.whenDefined('ktp-capture').then(() => {
            const root = el.shadowRoot || el;
            if (el.shadowRoot) {
                root.addEventListener('change', onPick, true);
                const style = document.createElement('style');
                style.textContent = INNER_CSS;
                root.appendChild(style);
            }
            new MutationObserver(() => {
                if (el === capture) readStatus(root);
            }).observe(root, { childList: true, characterData: true, subtree: true });
        });
    }

    // Ganti komponen dengan yang baru, sama seperti menekan tombol reload
    function resetScanner() {
        stopLoading();
        resetProgress();
        $('statusMessage').className = 'hidden';
        $('reviewWarnings').classList.add('hidden');
        const fresh = capture.cloneNode(false);
        fresh.removeAttribute('data-reading');
        capture.replaceWith(fresh);
        capture = fresh;
        bindScanner(fresh);
    }

    function onResult(event) {
        if (event.currentTarget !== capture) return;
        const data = event.detail || {};
        finishLoading();
        $('detailSection').classList.remove('hidden');
        fillOcrData(data);
        showWarnings(data.perlu_dicek);

        if (setKtpFile(data.card)) {
            setTimeout(() => $('scanCard').classList.add('hidden'), 600);
            showMessage('KTP berhasil dibaca. Silakan periksa data sebelum menyimpan.', 'success');
        } else {
            showMessage('Data terbaca, tetapi gambar KTP tidak tersedia. Silakan scan ulang.', 'warning');
        }

        $('detailSection').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    bindScanner(capture);

    function toggleScan(show) {
        $('scanCard').classList.toggle('hidden', !show);
        if (show) $('scanCard').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    $('changeKtp').addEventListener('click', () => {
        resetScanner();
        toggleScan(true);
    });
    $('cancelKtp')?.addEventListener('click', () => {
        resetScanner();
        toggleScan(false);
    });

    profileInput.addEventListener('change', () => {
        const file = profileInput.files[0];
        if (!file) return;
        if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > MAX_SIZE) {
            alert('Foto profil harus JPG atau PNG, maksimal 5 MB.');
            profileInput.value = '';
            return;
        }
        if (profileUrl) URL.revokeObjectURL(profileUrl);
        profileUrl = URL.createObjectURL(file);
        $('profilePreview').src = profileUrl;
        $('profilePreview').classList.remove('hidden');
        $('profilePlaceholder').classList.add('hidden');
    });

    $('documentForm').addEventListener('submit', (event) => {
        const ktpFile = ktpInput.files[0];
        const error = ktpFile && ktpFile.size > MAX_SIZE ? 'Ukuran foto KTP maksimal 5 MB.'
            : !@json($hasKtp) && !ktpFile ? 'Silakan scan KTP sebelum menyimpan.'
            : '';

        if (error) {
            event.preventDefault();
            showMessage(error, 'error');
            toggleScan(true);
            return;
        }

        $('submitBtn').disabled = true;
        $('submitBtn').textContent = 'Menyimpan...';
    });
});
</script>
@endsection
