@extends('layouts.app')

@section('title', 'Pengajuan HPP')
@section('breadcrumb', 'Produk / Pengajuan HPP')

@section('content')
    @php
        $activeStatus = request('status', '');

        $statusMap = [
            'pending' => ['label' => 'Menunggu Direktur', 'badge' => 'bg-amber-50 text-amber-800'],
            'approved' => ['label' => 'Disetujui', 'badge' => 'bg-emerald-50 text-emerald-700'],
            'revision' => ['label' => 'Perlu Revisi', 'badge' => 'bg-orange-50 text-orange-800'],
            'rejected' => ['label' => 'Ditolak', 'badge' => 'bg-red-50 text-red-700'],
        ];

        $tabs = [
            'all' => 'Semua',
            'pending' => 'Menunggu Direktur',
            'approved' => 'Disetujui',
            'revision' => 'Revisi',
            'rejected' => 'Ditolak',
        ];

        $buildStatusUrl = fn ($status) => route('products.approvals.index', array_filter(
            array_merge(request()->except('page'), ['status' => $status === 'all' ? null : $status]),
            fn ($value) => $value !== null && $value !== ''
        ));

        $hasFilter = $activeStatus !== '' || request()->filled('q') || request()->filled('category');

        $cols = 'lg:grid-cols-[minmax(0,4fr)_minmax(0,2fr)_5rem_minmax(0,1.5fr)_10rem_4.5rem]';

        $iconBtn = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#033835]';
    @endphp

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-[#0f2422] sm:text-2xl">Pengajuan HPP</h1>
            <p class="text-sm text-[#58706d]">Periksa, evaluasi, dan berikan persetujuan terhadap perhitungan harga pokok produk.</p>
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="mb-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-[#dce8e5] bg-white shadow-sm">
        <nav class="flex gap-1 overflow-x-auto border-b border-[#eaf1ef] px-2 pt-1">
            @foreach ($tabs as $key => $label)
                @php
                    $active = ($activeStatus === '' && $key === 'all') || $activeStatus === $key;
                @endphp

                <a href="{{ $buildStatusUrl($key) }}"
                   @if ($active) aria-current="page" @endif
                   class="flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 px-2.5 py-2 text-xs font-semibold transition {{ $active ? 'border-[#033835] text-[#033835]' : 'border-transparent text-[#6a827f] hover:text-[#0f2422]' }}">
                    {{ $label }}
                    <span class="rounded-full px-1.5 text-[11px] {{ $active ? 'bg-[#033835] text-white' : 'bg-[#f3f7f6] text-[#4d6b68]' }}">
                        {{ $counts[$key] ?? 0 }}
                    </span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('products.approvals.index') }}" class="flex flex-wrap gap-2 border-b border-[#eaf1ef] p-2.5">
            @if ($activeStatus && $activeStatus !== 'all')
                <input type="hidden" name="status" value="{{ $activeStatus }}">
            @endif

            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode atau nama produk" aria-label="Cari pengajuan HPP"
                   class="min-w-0 flex-1 rounded-lg border border-[#dce8e5] bg-[#f9fcfb] px-3 py-1.5 text-sm focus:border-[#033835] focus:bg-white focus:outline-none sm:max-w-sm">

            <select name="category" aria-label="Filter kategori"
                    class="min-w-0 rounded-lg border border-[#dce8e5] bg-[#f9fcfb] px-3 py-1.5 text-sm text-[#4d6b68] focus:border-[#033835] focus:outline-none">
                <option value="">Semua kategori</option>
                @foreach ($categories ?? [] as $category)
                    <option value="{{ $category }}" @selected(request('category') === $category)>
                        {{ $category }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="rounded-lg border border-[#cadbd7] px-3 py-1.5 text-xs font-semibold text-[#0f2422] hover:bg-[#f3f7f6]">
                Cari
            </button>

            @if ($hasFilter)
                <a href="{{ route('products.approvals.index') }}" class="rounded-lg border border-[#cadbd7] px-3 py-1.5 text-xs font-semibold text-[#4d6b68] hover:bg-[#f3f7f6]">
                    Reset
                </a>
            @endif
        </form>

        <div class="hidden gap-3 bg-[#f3f7f6] px-4 py-2 text-xs font-semibold text-[#4d6b68] lg:grid {{ $cols }}">
            <span>Kode & Paket</span>
            <span>Keberangkatan</span>
            <span>Pax</span>
            <span>HPP / Pax</span>
            <span>Status</span>
            <span class="text-right">Aksi</span>
        </div>

        <ul class="divide-y divide-[#eaf1ef]">
            @forelse ($proposals as $item)
                @php
                    $rawStatus = $item->status ?? 'pending';
                    $badge = $statusMap[$rawStatus] ?? [
                        'label' => ucfirst(str_replace('_', ' ', $rawStatus)),
                        'badge' => 'bg-slate-100 text-slate-700',
                    ];

                    $pax = $item->quota ?? 0;
                    $estimatedHpp = $item->hpp_per_pax ?? 0;
                @endphp

                <li class="grid grid-cols-2 items-center gap-x-3 gap-y-2 px-4 py-3 hover:bg-[#f9fcfb] {{ $cols }}">
                    <div class="col-span-2 min-w-0 lg:col-span-1">
                        <span class="font-mono text-[11px] text-[#6a827f]">{{ $item->code }}</span>
                        <p class="break-words text-sm font-semibold leading-snug text-[#0f2422]">{{ $item->title }}</p>
                        <p class="text-xs text-[#6a827f]">
                            {{ $item->category ?? '-' }} &bull; {{ $item->duration_days ?? 0 }} hari
                        </p>
                    </div>

                    <div class="col-span-2 min-w-0 text-xs text-[#4d6b68] lg:col-span-1">
                        <p class="font-medium text-[#0f2422]">
                            {{ $item->airline ?: '-' }}
                            @if ($item->flight_code)
                                <span class="ml-1 font-mono text-[11px] font-normal text-[#6a827f]">{{ $item->flight_code }}</span>
                            @endif
                        </p>

                        <p class="break-words">
                            {{ $item->departure_city ?? '-' }} &rarr; {{ $item->arrival_city ?? '-' }}
                        </p>

                        <p class="text-[11px] text-[#6a827f]">
                            {{ $item->departure_date ? \Illuminate\Support\Carbon::parse($item->departure_date)->format('d M Y') : '-' }}
                        </p>
                    </div>

                    <div class="text-xs font-semibold text-[#033835]">
                        <span class="text-[10px] font-normal text-[#6a827f] lg:hidden">Pax: </span>
                        {{ number_format($pax) }} pax
                    </div>

                    <div class="whitespace-nowrap text-xs font-semibold text-[#033835]">
                        <span class="font-normal text-[#6a827f] lg:hidden">HPP / Pax: </span>
                        Rp {{ number_format($estimatedHpp, 0, ',', '.') }}
                    </div>

                    <div class="justify-self-end lg:justify-self-start">
                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium {{ $badge['badge'] }}">
                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                            {{ $badge['label'] }}
                        </span>
                    </div>

                    <div class="col-span-2 flex items-center justify-end gap-1 lg:col-span-1">
                        <a href="{{ route('products.approvals.show', $item->id) }}"
                           title="Detail Pengajuan"
                           aria-label="Detail Pengajuan"
                           class="{{ $iconBtn }} bg-[#033835] text-white hover:bg-[#054e4a]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                            </svg>
                        </a>
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-[#6a827f]">
                    @if ($hasFilter)
                        Tidak ada pengajuan yang cocok.
                        <a href="{{ route('products.approvals.index') }}" class="font-semibold text-[#033835] underline">Reset filter</a>
                    @else
                        Belum ada pengajuan HPP. Pengajuan yang menunggu persetujuan direktur akan muncul di sini.
                    @endif
                </li>
            @endforelse
        </ul>
    </div>

    <div class="mt-3">
        {{ $proposals->withQueryString()->links() }}
    </div>
@endsection
