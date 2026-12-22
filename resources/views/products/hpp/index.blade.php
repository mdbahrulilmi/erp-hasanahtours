
@extends('layouts.app')

@section('title', 'Perhitungan HPP')
@section('breadcrumb', 'Produk & Keberangkatan / Perhitungan HPP')

@section('content')
@php
    $badgeMap = [
        'submitted' => 'bg-amber-50 text-amber-800 border-amber-200',
        'pending' => 'bg-sky-50 text-sky-800 border-sky-200',
    ];

    $statusLabels = [
        'submitted' => 'Menunggu Hitung HPP',
        'pending' => 'Menunggu Direktur',
    ];

    $currentStatus = request('status', '');
    $search = request('q', '');
@endphp

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[#0f2422] tracking-tight">Perhitungan HPP</h1>
        <p class="text-sm text-[#58706d] mt-0.5">Kelola perhitungan harga pokok paket sebelum diajukan kepada Direktur.</p>
    </div>

    <a href="{{ route('products.proposals.index') }}"
       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-[#cadbd7] bg-white text-[#033835] text-sm font-medium hover:bg-[#f3f7f6]">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
        </svg>
        Kembali ke Proposal
    </a>
</div>

@if (session('success'))
    <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
        {{ $errors->first() }}
    </div>
@endif

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div class="flex flex-wrap gap-1.5">
        @foreach ([
            'all' => 'Semua',
            'submitted' => 'Menunggu HPP',
            'pending' => 'Menunggu Direktur',
        ] as $key => $label)
            @php
                $activeTab = ($currentStatus === '' && $key === 'all') || $currentStatus === $key;
            @endphp

            <a href="{{ route('products.hpp.index', array_filter([
                'status' => $key === 'all' ? null : $key,
                'q' => $search ?: null,
            ])) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ $activeTab ? 'bg-[#033835] text-white border-[#033835]' : 'bg-white text-[#4d6b68] border-[#dce8e5] hover:bg-[#f3f7f6]' }}">
                {{ $label }}
                <span class="ml-1 opacity-75">({{ $counts[$key] ?? 0 }})</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('products.hpp.index') }}" class="flex flex-wrap items-center gap-2">
        @if ($currentStatus && $currentStatus !== 'all')
            <input type="hidden" name="status" value="{{ $currentStatus }}">
        @endif

        <input name="q"
               value="{{ $search }}"
               placeholder="Cari kode / nama paket..."
               class="rounded-lg border border-[#cadbd7] bg-white px-3 py-1.5 text-sm focus:outline-none focus:border-[#033835]">

        <button type="submit"
                class="px-3 py-1.5 rounded-lg border border-[#cadbd7] bg-[#f3f7f6] text-xs font-medium text-[#0f2422] hover:bg-[#e6efed]">
            Filter
        </button>
    </form>
</div>

<div class="bg-white rounded-xl border border-[#dce8e5] overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-[#f3f7f6] text-[#4d6b68] text-xs uppercase border-b border-[#dce8e5]">
            <tr>
                <th class="px-4 py-3">Kode & Paket</th>
                <th class="px-4 py-3">Keberangkatan</th>
                <th class="px-4 py-3 text-center">Kuota</th>
                <th class="px-4 py-3 text-right">HPP / Pax</th>
                <th class="px-4 py-3 text-right">Harga Publish</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>

        <tbody class="divide-y divide-[#eaf1ef]">
            @forelse ($proposals as $item)
                @php
                    $publishPrice = $item->price_quad ?? $item->price_qunta ?? 0;
                @endphp

                <tr class="hover:bg-[#f9fcfb] align-top">
                    <td class="px-4 py-3 w-94 min-w-64 max-w-94">
                        <span class="font-mono text-[11px] text-[#033835]">{{ $item->code }}</span>
                        <p class="font-semibold text-[#0f2422]">{{ $item->title }}</p>
                        <p class="text-xs text-[#6a827f]">
                            {{ $item->category }} &bull; {{ $item->duration_days }} hari
                        </p>
                    </td>

                    <td class="px-4 py-3 text-xs text-[#4d6b68] whitespace-nowrap">
                        <p class="font-medium text-[#0f2422]">{{ $item->airline ?: '-' }}</p>
                        <p>{{ $item->departure_city ?: '-' }} &rarr; {{ $item->arrival_city ?: '-' }}</p>

                        @if ($item->departure_date)
                            <p class="text-[11px] text-[#6a827f]">
                                {{ \Illuminate\Support\Carbon::parse($item->departure_date)->format('d M Y') }}
                            </p>
                        @elseif ($item->departure_month)
                            <p class="text-[11px] text-[#6a827f]">{{ $item->departure_month }}</p>
                        @endif

                        @if ($item->flight_code)
                            <p class="font-mono text-[11px] text-[#6a827f]">{{ $item->flight_code }}</p>
                        @endif
                    </td>

                    <td class="px-4 py-3 text-xs text-center whitespace-nowrap">
                        <span class="font-semibold text-[#033835]">{{ $item->quota ?? 0 }} pax</span>
                    </td>

                    <td class="px-4 py-3 text-right text-xs whitespace-nowrap">
                        <span class="font-semibold text-[#033835]">
                            Rp {{ number_format($item->hpp_per_pax ?? 0, 0, ',', '.') }}
                        </span>
                    </td>

                    <td class="px-4 py-3 text-right text-xs whitespace-nowrap">
                        <span class="font-semibold text-[#0f2422]">
                            Rp {{ number_format($publishPrice, 0, ',', '.') }}
                        </span>
                    </td>

                    <td class="px-4 py-3 whitespace-nowrap">
                        <span class="px-2.5 py-0.5 rounded-full border text-xs font-medium {{ $badgeMap[$item->status] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                            {{ $statusLabels[$item->status] ?? str_replace('_', ' ', $item->status) }}
                        </span>
                    </td>

                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('products.hpp.edit', $item->id) }}"
                               title="{{ $item->status === 'diajukan_hpp' ? 'Hitung HPP' : 'Lihat / Koreksi HPP' }}"
                               class="inline-flex items-center justify-center p-2 rounded-lg bg-[#033835] text-white hover:bg-[#054e4a]">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-10 text-center text-[#6a827f]">
                        Belum ada paket yang diajukan untuk perhitungan HPP.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $proposals->withQueryString()->links() }}
</div>
@endsection
