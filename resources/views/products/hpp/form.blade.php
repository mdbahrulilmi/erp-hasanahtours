
@extends('layouts.app')

@section('content')
@php
    $isLockedForDirector = in_array($proposal->status, [
        'pending',
        'approved',
        'published',
    ], true);
@endphp

<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-800">
            {{ session('error') }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Integrated Management System</p>
            <h1 class="text-xl font-bold text-slate-900">HPP &amp; Pengajuan Produk</h1>
            <p class="text-xs text-slate-500">
                Paket:
                <span class="font-semibold text-slate-700">{{ $proposal->code ?? '-' }}</span>
                — {{ $proposal->title ?? '-' }}
                <span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-medium text-amber-800">
                    {{ $proposal->status }}
                </span>
            </p>
        </div>

        <a href="{{ route('products.hpp.index') }}"
            class="rounded-lg border border-slate-300 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
            Kembali ke Daftar
        </a>
    </div>

    <form id="hppForm" method="POST" action="{{ route('products.hpp.store', $proposal->id) }}" class="space-y-5">
        @csrf

        <section class="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
            <h2 class="text-sm font-semibold text-slate-800">Identitas Paket &amp; Parameter</h2>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-[11px] text-slate-500">Nama / Kode Paket</label>
                    <input type="text" name="title" value="{{ old('title', $proposal->title) }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" readonly>
                </div>

                <div>
                    <label class="mb-1 block text-[11px] text-slate-500">Target Jumlah Jamaah</label>
                    <input type="number" id="target_pax" name="target_pax"
                        value="{{ old('target_pax', $proposal->quota ?? 35) }}"
                        min="1"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-[11px] text-slate-500">Malam Madinah</label>
                    <input type="number" id="nights_madinah" name="nights_madinah"
                        value="{{ old('nights_madinah', $proposal->nights_madinah ?? 3) }}"
                        min="0"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-[11px] text-slate-500">Keberangkatan</label>
                    <input type="text" name="departure_city"
                        value="{{ old('departure_city', $proposal->departure_city) }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-[11px] text-slate-500">Kurs SAR → IDR</label>
                    <input type="number" step="0.01" id="kurs_sar" name="kurs_sar"
                        value="{{ old('kurs_sar', $proposal->kurs_sar ?? 4300) }}"
                        min="0"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-[11px] text-slate-500">Malam Makkah</label>
                    <input type="number" id="nights_makkah" name="nights_makkah"
                        value="{{ old('nights_makkah', $proposal->nights_makkah ?? 4) }}"
                        min="0"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-[11px] text-slate-500">Tanggal Keberangkatan</label>
                    <input type="date" name="departure_date"
                        value="{{ old('departure_date', optional($proposal->departure_date)->format('Y-m-d')) }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-[11px] text-slate-500">Kurs USD → IDR</label>
                    <input type="number" step="0.01" id="kurs_usd" name="kurs_usd"
                        value="{{ old('kurs_usd', $proposal->kurs_usd ?? 16000) }}"
                        min="0"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-[11px] text-slate-500">Durasi Hari</label>
                    <input type="number" name="duration_days"
                        value="{{ old('duration_days', $proposal->duration_days ?? 9) }}"
                        min="1"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-slate-800">Komponen Biaya Paket</h2>
                    <p class="text-[11px] text-slate-400">Data awal diambil dari produk dan master HPP.</p>
                </div>
                <span class="text-[11px] text-slate-400">{{ count($components) }} komponen tersedia</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500">
                            <th class="py-2 pr-2 w-16">Aktif</th>
                            <th class="py-2 px-2">Komponen</th>
                            <th class="py-2 px-2">Satuan</th>
                            <th class="py-2 px-2 w-28">Mata Uang</th>
                            <th class="py-2 pl-2 w-36 text-right">Tarif per Satuan</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($components as $idx => $comp)
                            @php
                                $isActive = old("components.{$idx}.active", $comp['active']);
                                $currency = old("components.{$idx}.currency", $comp['currency']);
                                $rate = old("components.{$idx}.rate", $comp['rate']);
                            @endphp

                            <tr class="hover:bg-slate-50">
                                <td class="py-3 pr-2">
                                    <input type="hidden" name="components[{{ $idx }}][key]" value="{{ $comp['key'] }}">
                                    <input type="hidden" name="components[{{ $idx }}][basis]" value="{{ $comp['basis'] }}">

                                    <label class="relative inline-flex cursor-pointer items-center">
                                        <input type="checkbox"
                                            name="components[{{ $idx }}][active]"
                                            value="1"
                                            @checked($isActive)
                                            class="peer sr-only">

                                        <span class="h-5 w-9 rounded-full bg-slate-300 transition peer-checked:bg-emerald-600"></span>
                                        <span class="absolute left-0.5 h-4 w-4 rounded-full bg-white shadow transition peer-checked:translate-x-4"></span>
                                    </label>
                                </td>

                                <td class="py-3 px-2">
                                    <div class="font-semibold text-slate-800">{{ $comp['label'] }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $comp['sub'] }}</div>

                                    @if (!empty($comp['description']))
                                        <div class="mt-1 flex items-start gap-1 text-[11px] font-medium text-emerald-700">
                                            <span>✓</span>
                                            <span>{{ $comp['description'] }}</span>
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3 px-2 text-slate-600">{{ $comp['basis'] }}</td>

                                <td class="py-3 px-2">
                                    <select name="components[{{ $idx }}][currency]"
                                        class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs">
                                        @foreach ($comp['currencies'] as $curr)
                                            <option value="{{ $curr }}" @selected($currency === $curr)>
                                                {{ $curr }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>

                                <td class="py-3 pl-2">
                                    <input type="number"
                                        step="0.01"
                                        min="0"
                                        name="components[{{ $idx }}][rate]"
                                        value="{{ $rate }}"
                                        class="hpp-rate w-full rounded border border-slate-300 px-2 py-1.5 text-right text-xs">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <section class="rounded-xl border border-slate-200 bg-white p-4 space-y-2">
                <h3 class="text-xs font-semibold text-slate-800">Tour Leader (TL)</h3>
                <input type="number" id="tl_count" name="tl_count"
                    value="{{ old('tl_count', $proposal->tl_count ?? 1) }}"
                    min="0" placeholder="Jumlah TL"
                    class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">

                <input type="number" id="tl_fee" name="tl_fee"
                    value="{{ old('tl_fee', $proposal->tl_fee ?? 0) }}"
                    min="0" placeholder="Biaya TL (Rp)"
                    class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-4 space-y-2">
                <h3 class="text-xs font-semibold text-slate-800">Pembimbing</h3>
                <input type="number" id="guide_count" name="guide_count"
                    value="{{ old('guide_count', $proposal->guide_count ?? 1) }}"
                    min="0" placeholder="Jumlah Pembimbing"
                    class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">

                <input type="number" id="guide_fee" name="guide_fee"
                    value="{{ old('guide_fee', $proposal->guide_fee ?? 0) }}"
                    min="0" placeholder="Biaya Pembimbing (Rp)"
                    class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-4 space-y-2">
                <h3 class="text-xs font-semibold text-slate-800">Pengaturan Harga Publish</h3>
                <input type="number" id="target_margin" name="target_margin"
                    value="{{ old('target_margin', $proposal->target_margin ?? 0) }}"
                    min="0" placeholder="Target Margin / Pax (Rp)"
                    class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">

                <input type="number" id="rounding_step" name="rounding_step"
                    value="{{ old('rounding_step', $proposal->rounding_step ?? 10000) }}"
                    min="1" placeholder="Pembulatan (Rp)"
                    class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
            </section>
        </div>

        <button type="button" id="btnHitungSemua"
            class="w-full rounded-lg bg-amber-500 py-3 text-xs font-bold uppercase tracking-wider text-white hover:bg-amber-600">
            Hitung HPP Semua Tipe Kamar
        </button>

        <section id="hppResultSection"
            class="hidden scroll-mt-6 rounded-xl border border-slate-200 bg-white p-5 space-y-4">
            <h2 class="text-sm font-semibold text-slate-800">Ringkasan HPP &amp; Harga Publish</h2>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500">
                            <th class="py-2">Tipe Kamar</th>
                            <th class="py-2">Occupancy</th>
                            <th class="py-2 text-right">HPP / Pax</th>
                            <th class="py-2 text-right">Laba Kotor / Pax</th>
                            <th class="py-2 text-right">Harga Publish</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($roomTypes as $rt)
                            <tr data-room="{{ $rt['code'] }}">
                                <td class="py-2.5 font-semibold text-slate-800">{{ $rt['code'] }}</td>
                                <td class="py-2.5 text-slate-500">{{ $rt['occupancy'] }} pax</td>
                                <td class="py-2.5 text-right room-hpp">-</td>
                                <td class="py-2.5 text-right room-margin">-</td>
                                <td class="py-2.5 text-right font-semibold room-publish">-</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <button type="submit" name="action" value="save_hpp"
                    class="rounded-lg border border-[#033835] px-4 py-2.5 text-xs font-semibold text-[#033835] hover:bg-slate-50">
                    Simpan Perhitungan HPP
                </button>

                <button type="submit" name="action" value="submit_director"
                    @disabled($isLockedForDirector)
                    onclick="return confirm('Kirim perhitungan HPP ini ke Direktur untuk persetujuan?')"
                    class="rounded-lg bg-[#033835] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#054e4a] disabled:cursor-not-allowed disabled:opacity-50">
                    Kirim ke Persetujuan Direktur
                </button>
            </div>
        </section>
    </form>
</div>

<script>
document.getElementById('btnHitungSemua')?.addEventListener('click', () => {
    const pax = Math.max(1, Number(document.getElementById('target_pax')?.value || 1));
    const sar = Number(document.getElementById('kurs_sar')?.value || 4300);
    const usd = Number(document.getElementById('kurs_usd')?.value || 16000);
    const margin = Number(document.getElementById('target_margin')?.value || 0);
    const step = Math.max(1, Number(document.getElementById('rounding_step')?.value || 10000));

    let totalIdr = 0;

    document.querySelectorAll('#hppForm .hpp-rate').forEach((input) => {
        const row = input.closest('tr');
        const checkbox = row?.querySelector('input[type="checkbox"]');

        if (!checkbox || !checkbox.checked) return;

        const currency = row.querySelector('select')?.value || 'IDR';
        const rate = Number(input.value || 0);
        const exchangeRate = currency === 'SAR' ? sar : currency === 'USD' ? usd : 1;

        totalIdr += rate * exchangeRate;
    });

    const tlTotal =
        Number(document.getElementById('tl_count')?.value || 0) *
        Number(document.getElementById('tl_fee')?.value || 0);

    const guideTotal =
        Number(document.getElementById('guide_count')?.value || 0) *
        Number(document.getElementById('guide_fee')?.value || 0);

    const hppPerPax = Math.round((totalIdr + tlTotal + guideTotal) / pax);
    const publishPrice = Math.ceil((hppPerPax + margin) / step) * step;

    const formatRupiah = (value) => {
        return 'Rp ' + Math.round(value).toLocaleString('id-ID');
    };

    document.querySelectorAll('#hppResultSection tr[data-room]').forEach((row) => {
        row.querySelector('.room-hpp').textContent = formatRupiah(hppPerPax);
        row.querySelector('.room-margin').textContent = formatRupiah(margin);
        row.querySelector('.room-publish').textContent = formatRupiah(publishPrice);
    });

    const resultSection = document.getElementById('hppResultSection');

    resultSection.classList.remove('hidden');

    requestAnimationFrame(() => {
        resultSection.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    });
});
</script>
@endsection
