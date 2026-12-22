@extends('layouts.app')

@section('content')
@php
    $rawStatus = $hpp->status ?? $product->approval_status ?? 'pending';
    $statusMap = [
        'pending'  => [
            'label' => 'Menunggu Direktur',
            'badge' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
            'dot'   => 'bg-amber-500',
        ],
        'approved' => [
            'label' => 'Disetujui',
            'badge' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
            'dot'   => 'bg-emerald-500',
        ],
        'revision' => [
            'label' => 'Perlu Revisi',
            'badge' => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
            'dot'   => 'bg-rose-500',
        ],
    ];
    $statusBadge = $statusMap[$rawStatus] ?? [
        'label' => ucfirst((string) $rawStatus),
        'badge' => 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-600/15',
        'dot'   => 'bg-slate-400',
    ];

    $nightsMadinah = (int) ($hpp->nights_madinah ?? 0);
    $nightsMakkah  = (int) ($hpp->nights_makkah ?? 0);
    $totalNights   = $nightsMadinah + $nightsMakkah;
    $hotelList     = is_array($hotels ?? null) ? $hotels : [];
    $roomList      = is_array($roomTypes ?? null) ? $roomTypes : [];
@endphp

<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    {{-- Top Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">
                Persetujuan Direktur
            </p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">
                Detail Pengajuan HPP
            </h1>
            <p class="mt-0.5 text-sm text-slate-500">
                Pemeriksaan perhitungan harga pokok produk.
            </p>
        </div>

        <a
            href="{{ route('products.approvals.index') }}"
            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs transition hover:bg-slate-50"
        >
            <i class="bi bi-arrow-left"></i>
            Kembali
        </a>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            <i class="bi bi-check-circle-fill text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
            <i class="bi bi-exclamation-triangle-fill text-rose-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Product Overview Card --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 bg-slate-50/60 px-6 py-5">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-base font-bold text-white shadow-xs">
                    {{ strtoupper(mb_substr($product->title ?? 'P', 0, 1)) }}
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-semibold text-slate-500">
                            {{ $product->code }}
                        </span>
                        @if($product->category)
                            <span class="rounded-full bg-slate-200/70 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                {{ $product->category }}
                            </span>
                        @endif
                    </div>
                    <h2 class="mt-1 text-lg font-bold text-slate-900">
                        {{ $product->title }}
                    </h2>
                </div>
            </div>

            <span class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold {{ $statusBadge['badge'] }}">
                <span class="h-1.5 w-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                {{ $statusBadge['label'] }}
            </span>
        </div>

        <div class="grid grid-cols-2 gap-4 p-6 sm:grid-cols-4">
            <div class="rounded-xl bg-slate-50/80 p-3.5">
                <p class="text-xs text-slate-500">Tanggal Keberangkatan</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $product->departure_date
                        ? \Carbon\Carbon::parse($product->departure_date)->translatedFormat('d F Y')
                        : '-' }}
                </p>
            </div>
            <div class="rounded-xl bg-slate-50/80 p-3.5">
                <p class="text-xs text-slate-500">Kota Keberangkatan</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $product->departure_city ?? '-' }}
                </p>
            </div>
            <div class="rounded-xl bg-slate-50/80 p-3.5">
                <p class="text-xs text-slate-500">Durasi</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $product->duration_days ?? 0 }} Hari
                </p>
            </div>
            <div class="rounded-xl bg-slate-50/80 p-3.5">
                <p class="text-xs text-slate-500">Target Jamaah</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    {{ number_format($hpp->target_pax ?? 0) }} Pax
                </p>
            </div>
            <div class="rounded-xl bg-slate-50/80 p-3.5">
                <p class="text-xs text-slate-500">Versi HPP</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    Versi {{ $hpp->version ?? '-' }}
                </p>
            </div>
            <div class="rounded-xl bg-slate-50/80 p-3.5">
                <p class="text-xs text-slate-500">Malam Madinah</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $nightsMadinah }} Malam
                </p>
            </div>
            <div class="rounded-xl bg-slate-50/80 p-3.5">
                <p class="text-xs text-slate-500">Malam Makkah</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $nightsMakkah }} Malam
                </p>
            </div>
            <div class="rounded-xl bg-slate-50/80 p-3.5">
                <p class="text-xs text-slate-500">Total Durasi Hotel</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $totalNights }} Malam
                </p>
            </div>
        </div>
    </div>

    {{-- KPI Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Total Biaya HPP</p>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                        Rp {{ number_format($hpp->hpp_total ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                    <i class="bi bi-wallet2"></i>
                </span>
            </div>
        </div>

        <div class="rounded-2xl border border-indigo-200/80 bg-gradient-to-br from-indigo-50/70 to-white p-5 shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-medium text-indigo-600">Estimasi HPP per Jamaah</p>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-indigo-700">
                        Rp {{ number_format($hpp->estimated_hpp ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 text-indigo-600">
                    <i class="bi bi-person-check"></i>
                </span>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Target Margin</p>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-700">
                        Rp {{ number_format($hpp->target_margin ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <i class="bi bi-graph-up-arrow"></i>
                </span>
            </div>
        </div>
    </div>

    {{-- Calculation Parameters --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
        <div class="flex items-center gap-2 border-b border-slate-100 px-6 py-4">
            <i class="bi bi-sliders text-indigo-600"></i>
            <h3 class="text-sm font-bold text-slate-900">Parameter Perhitungan</h3>
        </div>
        <div class="grid grid-cols-2 gap-4 p-6 sm:grid-cols-4">
            <div class="rounded-xl border border-slate-100 p-3.5">
                <p class="text-xs text-slate-500">Kurs SAR</p>
                <p class="mt-1 font-mono text-sm font-semibold text-slate-900">
                    Rp {{ number_format($hpp->kurs_sar ?? 0, 0, ',', '.') }}
                </p>
            </div>
            <div class="rounded-xl border border-slate-100 p-3.5">
                <p class="text-xs text-slate-500">Kurs USD</p>
                <p class="mt-1 font-mono text-sm font-semibold text-slate-900">
                    Rp {{ number_format($hpp->kurs_usd ?? 0, 0, ',', '.') }}
                </p>
            </div>
            <div class="rounded-xl border border-slate-100 p-3.5">
                <p class="text-xs text-slate-500">Jumlah TL</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    {{ number_format($hpp->tl_count ?? 0) }} Orang
                </p>
            </div>
            <div class="rounded-xl border border-slate-100 p-3.5">
                <p class="text-xs text-slate-500">Biaya TL</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    Rp {{ number_format($hpp->tl_fee ?? 0, 0, ',', '.') }}
                </p>
            </div>
            <div class="rounded-xl border border-slate-100 p-3.5">
                <p class="text-xs text-slate-500">Jumlah Guide</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    {{ number_format($hpp->guide_count ?? 0) }} Orang
                </p>
            </div>
            <div class="rounded-xl border border-slate-100 p-3.5">
                <p class="text-xs text-slate-500">Biaya Guide</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    Rp {{ number_format($hpp->guide_fee ?? 0, 0, ',', '.') }}
                </p>
            </div>
            <div class="rounded-xl border border-slate-100 p-3.5 sm:col-span-2">
                <p class="text-xs text-slate-500">Pembulatan Harga</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">
                    Rp {{ number_format($hpp->rounding_step ?? 0, 0, ',', '.') }}
                </p>
            </div>
        </div>
    </div>

    {{-- Components Table --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <div class="flex items-center gap-2">
                <i class="bi bi-list-check text-indigo-600"></i>
                <h3 class="text-sm font-bold text-slate-900">Rincian Komponen HPP</h3>
            </div>
            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                {{ count($components ?? []) }} Item
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th class="w-12 py-3 pr-2 pl-6">No</th>
                        <th class="px-3 py-3">Komponen</th>
                        <th class="px-3 py-3 text-center">Status</th>
                        <th class="px-3 py-3 text-right">Kuantitas</th>
                        <th class="px-3 py-3">Satuan</th>
                        <th class="px-3 py-3 text-right">Tarif</th>
                        <th class="px-3 py-3">Mata Uang</th>
                        <th class="px-3 py-3 text-right">Kurs</th>
                        <th class="py-3 pr-6 pl-3 text-right">Subtotal IDR</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($components as $component)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="py-3.5 pr-2 pl-6 text-xs text-slate-400">{{ $loop->iteration }}</td>
                            <td class="px-3 py-3.5 font-semibold text-slate-900">
                                {{ $component->component_name }}
                            </td>
                            <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                @if($component->active)
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 text-right font-mono text-xs text-slate-700 whitespace-nowrap">
                                {{ number_format($component->quantity, 2, ',', '.') }}
                            </td>
                            <td class="px-3 py-3.5 text-slate-600 whitespace-nowrap">
                                {{ $component->unit ?? '-' }}
                            </td>
                            <td class="px-3 py-3.5 text-right font-mono text-xs text-slate-700 whitespace-nowrap">
                                {{ number_format($component->rate, 2, ',', '.') }}
                            </td>
                            <td class="px-3 py-3.5 font-medium text-slate-700 whitespace-nowrap">
                                {{ $component->currency }}
                            </td>
                            <td class="px-3 py-3.5 text-right font-mono text-xs text-slate-700 whitespace-nowrap">
                                {{ number_format($component->exchange_rate, 2, ',', '.') }}
                            </td>
                            <td class="py-3.5 pr-6 pl-3 text-right font-semibold text-slate-900 whitespace-nowrap">
                                Rp {{ number_format($component->subtotal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-10 text-center text-sm text-slate-400">
                                Belum ada rincian komponen HPP.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="border-t border-slate-200 bg-slate-50">
                    <tr>
                        <th colspan="8" class="py-3.5 pr-3 pl-6 text-right text-xs font-bold tracking-wide text-slate-600 uppercase">
                            Total HPP
                        </th>
                        <th class="py-3.5 pr-6 pl-3 text-right text-sm font-bold text-slate-900 whitespace-nowrap">
                            Rp {{ number_format($hpp->hpp_total ?? 0, 0, ',', '.') }}
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Room Types Comparison --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
        <div class="flex items-center gap-2 border-b border-slate-100 px-6 py-4">
            <i class="bi bi-door-open text-indigo-600"></i>
            <h3 class="text-sm font-bold text-slate-900">Perbandingan Harga Setiap Tipe Kamar</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/70 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th class="py-3 pr-3 pl-6">Tipe Kamar</th>
                        <th class="px-3 py-3 text-center">Kapasitas</th>
                        <th class="px-3 py-3 text-right">HPP per Jamaah</th>
                        <th class="px-3 py-3 text-right">Margin</th>
                        <th class="py-3 pr-6 pl-3 text-right">Harga Publikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($roomList as $room)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="py-3.5 pr-3 pl-6 font-semibold text-slate-900">
                                {{ $room['label'] ?? '-' }}
                            </td>
                            <td class="px-3 py-3.5 text-center text-slate-700 whitespace-nowrap">
                                {{ $room['occupancy'] ?? 0 }} Orang
                            </td>
                            <td class="px-3 py-3.5 text-right text-slate-700 whitespace-nowrap">
                                Rp {{ number_format($room['hpp'] ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-3.5 text-right text-emerald-700 whitespace-nowrap">
                                Rp {{ number_format($room['margin'] ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 pr-6 pl-3 text-right font-bold text-indigo-600 whitespace-nowrap">
                                Rp {{ number_format($room['publish_price'] ?? 0, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-400">
                                Belum ada data perbandingan tipe kamar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Hotels --}}
    @if(count($hotelList))
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
            <div class="flex items-center gap-2 border-b border-slate-100 px-6 py-4">
                <i class="bi bi-building text-indigo-600"></i>
                <h3 class="text-sm font-bold text-slate-900">Informasi Hotel Produk</h3>
            </div>
            <div class="grid grid-cols-1 gap-4 p-6 md:grid-cols-2">
                @foreach($hotelList as $hotel)
                    @if(is_array($hotel))
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/40 p-4 transition hover:border-indigo-200 hover:bg-white">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-slate-900">
                                        {{ $hotel['nama_hotel'] ?? $hotel['name'] ?? '-' }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        <i class="bi bi-geo-alt mr-1"></i>{{ $hotel['kota'] ?? $hotel['nama_kota'] ?? $hotel['city'] ?? $hotel['lokasi'] ?? '-' }}
                                    </p>
                                </div>
                                @if(!empty($hotel['tipe'] ?? $hotel['jenis'] ?? ''))
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">
                                        {{ $hotel['tipe'] ?? $hotel['jenis'] }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    {{-- Bottom Action --}}
    <div class="flex justify-end pt-1">
        <a
            href="{{ route('products.approvals.index') }}"
            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-xs transition hover:bg-slate-50"
        >
            <i class="bi bi-arrow-left"></i>
            Kembali ke Daftar Pengajuan
        </a>
    </div>
</div>
@endsection
