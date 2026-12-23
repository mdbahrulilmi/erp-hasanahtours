@extends('layouts.app')

@section('title', 'Perhitungan HPP')
@section('breadcrumb', 'Produk / Perhitungan HPP')

@section('content')
    @php
        $statuses = [
            'submitted' => ['Menunggu Hitung', 'Menunggu Hitung', 'bg-amber-50 text-amber-800'],
            'pending' => ['Selesai Hitung', 'Selesai Hitung', 'bg-sky-50 text-sky-800'],
        ];

        $tabs = ['all' => 'Semua'] + array_map(fn ($s) => $s[1], $statuses);
        $currentStatus = request('status', '');
        $search = request('q', '');

        $cols = 'lg:grid-cols-[minmax(0,5fr)_minmax(0,3fr)_4.5rem_minmax(0,1.2fr)_10rem_4.5rem]';
        $iconBtn = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#033835]';
    @endphp

    <div class="mb-4">
        <h1 class="text-xl font-bold tracking-tight text-[#0f2422] sm:text-2xl">Perhitungan HPP</h1>
        <p class="text-sm text-[#58706d]">Kelola perhitungan harga pokok paket sebelum diajukan kepada Direktur.</p>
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

    @if ($errors->any())
        <div role="alert" class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-[#dce8e5] bg-white shadow-sm">
        <nav class="flex gap-1 overflow-x-auto border-b border-[#eaf1ef] px-2 pt-1">
            @foreach ($tabs as $key => $label)
                @php
                    $active = ($currentStatus === '' && $key === 'all') || $currentStatus === $key;
                @endphp

                <a href="{{ route('products.hpp.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $search ?: null])) }}"
                   @if ($active) aria-current="page" @endif
                   class="flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 px-2.5 py-2 text-xs font-semibold transition {{ $active ? 'border-[#033835] text-[#033835]' : 'border-transparent text-[#6a827f] hover:text-[#0f2422]' }}">
                    {{ $label }}
                    <span class="rounded-full px-1.5 text-[11px] {{ $active ? 'bg-[#033835] text-white' : 'bg-[#f3f7f6] text-[#4d6b68]' }}">
                        {{ $counts[$key] ?? 0 }}
                    </span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('products.hpp.index') }}" class="flex gap-2 border-b border-[#eaf1ef] p-2.5">
            @if ($currentStatus && $currentStatus !== 'all')
                <input type="hidden" name="status" value="{{ $currentStatus }}">
            @endif

            <input type="search" name="q" value="{{ $search }}"
                   placeholder="Cari kode atau nama paket"
                   aria-label="Cari paket HPP"
                   class="min-w-0 flex-1 rounded-lg border border-[#dce8e5] bg-[#f9fcfb] px-3 py-1.5 text-sm focus:border-[#033835] focus:bg-white focus:outline-none sm:max-w-sm">

            <button type="submit"
                    class="rounded-lg border border-[#cadbd7] px-3 py-1.5 text-xs font-semibold text-[#0f2422] transition hover:bg-[#f3f7f6]">
                Cari
            </button>
        </form>

        <div class="hidden items-center gap-3 bg-[#f3f7f6] px-4 py-2 text-xs font-semibold text-[#4d6b68] lg:grid {{ $cols }}">
            <span>Kode & Paket</span>
            <span>Keberangkatan</span>
            <span>Kuota</span>
            <span>HPP / Pax</span>
            <span>Status</span>
            <span class="text-right">Aksi</span>
        </div>

        <ul class="divide-y divide-[#eaf1ef]">
            @forelse ($proposals as $item)
                @php
                    $statusLabel = $statuses[$item->status][0] ?? ucfirst(str_replace('_', ' ', $item->status));
                    $badge = $statuses[$item->status][2] ?? 'bg-slate-100 text-slate-700';
                @endphp

                <li class="grid grid-cols-2 items-center gap-x-3 gap-y-2 px-4 py-3 transition hover:bg-[#f9fcfb] {{ $cols }}">
                    <div class="col-span-2 min-w-0 lg:col-span-1">
                        <span class="font-mono text-[11px] text-[#6a827f]">{{ $item->code }}</span>
                        <p class="break-words text-sm font-semibold leading-snug text-[#0f2422]">{{ $item->title }}</p>
                        <p class="text-xs text-[#6a827f]">
                            {{ $item->category }} &bull; {{ $item->duration_days }} hari
                            @if ($item->departure_date)
                                &bull; {{ \Illuminate\Support\Carbon::parse($item->departure_date)->format('d M Y') }}
                            @elseif ($item->departure_month)
                                &bull; {{ $item->departure_month }}
                            @endif
                        </p>
                    </div>

                    <div class="col-span-2 min-w-0 text-xs text-[#4d6b68] lg:col-span-1">
                        <p class="font-medium text-[#0f2422]">
                            {{ $item->airline ?: '-' }}
                            @if ($item->flight_code)
                                <span class="ml-1 font-mono text-[11px] font-normal text-[#6a827f]">{{ $item->flight_code }}</span>
                            @endif
                        </p>
                        <p class="break-words">{{ $item->departure_city ?: '-' }} &rarr; {{ $item->arrival_city ?: '-' }}</p>
                    </div>

                    <div class="text-xs font-semibold text-[#033835]">
                        <span class="text-[10px] font-normal text-[#6a827f] lg:hidden">Kuota: </span>
                        {{ $item->quota ?? 0 }} pax
                    </div>

                    <div class="whitespace-nowrap text-xs font-semibold text-[#033835]">
                        <span class="text-[10px] font-normal text-[#6a827f] lg:hidden">HPP: </span>
                        Rp {{ number_format($item->hpp_per_pax ?? 0, 0, ',', '.') }}
                    </div>

                    <div class="justify-self-end lg:justify-self-start">
                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium {{ $badge }}">
                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <div class="col-span-2 flex items-center justify-end gap-1 lg:col-span-1">
                        @if (in_array($item->status, ['submitted'], true))
                            <a href="{{ route('products.hpp.edit', $item->id) }}"
                            title="Hitung HPP"
                            aria-label="Hitung HPP"
                            class="{{ $iconBtn }} bg-[#033835] text-white hover:bg-[#054e4a]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                            </a>
                        @endif
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-[#6a827f]">
                    @if ($search || ($currentStatus && $currentStatus !== 'all'))
                        Tidak ada paket yang cocok.
                        <a href="{{ route('products.hpp.index') }}" class="font-semibold text-[#033835] underline">Reset filter</a>
                    @else
                        Belum ada paket yang diajukan untuk perhitungan HPP.
                    @endif
                </li>
            @endforelse
        </ul>
    </div>

    <div class="mt-3">
        {{ $proposals->links() }}
    </div>
@endsection
