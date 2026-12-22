@extends('layouts.app')

@section('content')
@php
    $summary = array_merge([
        'pending' => 0,
        'approved' => 0,
        'revision' => 0,
        'rejected' => 0,
    ], $summary ?? []);

    $activeStatus = request('status', '');

    $statusMap = [
        'pending' => [
            'label' => 'Menunggu Direktur',
            'badge' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
            'dot' => 'bg-amber-500',
        ],
        'approved' => [
            'label' => 'Disetujui',
            'badge' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
            'dot' => 'bg-emerald-500',
        ],
        'revision' => [
            'label' => 'Perlu Revisi',
            'badge' => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
            'dot' => 'bg-rose-500',
        ],
        'rejected' => [
            'label' => 'Ditolak',
            'badge' => 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-600/15',
            'dot' => 'bg-slate-400',
        ],
    ];

    $buildStatusUrl = fn ($status) => route(
        'products.approvals.index',
        array_filter(
            array_merge(request()->except('page'), [
                'status' => $activeStatus === $status ? null : $status,
            ]),
            fn ($value) => $value !== null && $value !== ''
        )
    );

    $hasFilter = $activeStatus !== '' || request()->filled('q') || request()->filled('category');
@endphp

<div class="mx-auto max-w-7xl">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">
                Persetujuan Direktur
            </p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">
                Pengajuan HPP
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Daftar produk yang menunggu pemeriksaan dan persetujuan harga pokok.
            </p>
        </div>

        @if($hasFilter)
            <a href="{{ route('products.approvals.index') }}"
               class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-medium text-slate-600 shadow-xs transition hover:bg-slate-50 hover:text-slate-900">
                <i class="bi bi-x-circle"></i>
                Hapus Filter
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="mb-5 flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            <i class="bi bi-check-circle-fill text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-5 flex items-center gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
            <i class="bi bi-exclamation-triangle-fill text-rose-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ $buildStatusUrl('pending') }}"
           class="group rounded-2xl border bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:shadow-md {{ $activeStatus === 'pending' ? 'border-amber-400 ring-2 ring-amber-400/20' : 'border-slate-200/80' }}">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Menunggu Direktur</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
                        {{ number_format($summary['pending']) }}
                    </p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-lg text-amber-600">
                    <i class="bi bi-hourglass-split"></i>
                </span>
            </div>
        </a>

        <a href="{{ $buildStatusUrl('approved') }}"
           class="group rounded-2xl border bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:shadow-md {{ $activeStatus === 'approved' ? 'border-emerald-400 ring-2 ring-emerald-400/20' : 'border-slate-200/80' }}">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Disetujui</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
                        {{ number_format($summary['approved']) }}
                    </p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-lg text-emerald-600">
                    <i class="bi bi-check2-circle"></i>
                </span>
            </div>
        </a>

        <a href="{{ $buildStatusUrl('revision') }}"
           class="group rounded-2xl border bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:shadow-md {{ $activeStatus === 'revision' ? 'border-rose-400 ring-2 ring-rose-400/20' : 'border-slate-200/80' }}">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Perlu Revisi</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
                        {{ number_format($summary['revision']) }}
                    </p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-rose-50 text-lg text-rose-600">
                    <i class="bi bi-arrow-repeat"></i>
                </span>
            </div>
        </a>

        <a href="{{ $buildStatusUrl('rejected') }}"
           class="group rounded-2xl border bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:shadow-md {{ $activeStatus === 'rejected' ? 'border-slate-400 ring-2 ring-slate-400/20' : 'border-slate-200/80' }}">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Ditolak</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
                        {{ number_format($summary['rejected']) }}
                    </p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-lg text-slate-600">
                    <i class="bi bi-x-circle"></i>
                </span>
            </div>
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
        <form method="GET"
              action="{{ route('products.approvals.index') }}"
              class="grid grid-cols-1 gap-3 border-b border-slate-100 bg-slate-50/70 p-4 sm:grid-cols-2 lg:grid-cols-12">

            <div class="relative lg:col-span-5">
                <i class="bi bi-search pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-sm text-slate-400"></i>
                <input type="text"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Cari kode atau nama produk..."
                       class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pr-3.5 pl-9 text-sm text-slate-800 placeholder-slate-400 transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 focus:outline-none">
            </div>

            <div class="lg:col-span-3">
                <select name="category"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 focus:outline-none">
                    <option value="">Semua kategori</option>
                    @foreach($categories ?? [] as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>
                            {{ $category }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <select name="status"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 focus:outline-none">
                    <option value="">Semua status</option>
                    <option value="pending" @selected($activeStatus === 'pending')>Menunggu Direktur</option>
                    <option value="approved" @selected($activeStatus === 'approved')>Disetujui</option>
                    <option value="revision" @selected($activeStatus === 'revision')>Revisi</option>
                    <option value="rejected" @selected($activeStatus === 'rejected')>Ditolak</option>
                </select>
            </div>

            <div class="flex gap-2 lg:col-span-2">
                <button type="submit"
                        class="w-full cursor-pointer rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none">
                    Filter
                </button>

                @if($hasFilter)
                    <a href="{{ route('products.approvals.index') }}"
                       title="Reset"
                       class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-600 transition hover:bg-slate-100">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-white text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th class="w-14 py-3.5 pr-3 pl-6">No</th>
                        <th class="px-3 py-3.5">Produk</th>
                        <th class="px-3 py-3.5">Kategori</th>
                        <th class="px-3 py-3.5">Keberangkatan</th>
                        <th class="px-3 py-3.5 text-center">Pax</th>
                        <th class="px-3 py-3.5 text-right">HPP / Pax</th>
                        <th class="px-3 py-3.5 text-center">Status</th>
                        <th class="py-3.5 pr-6 pl-3 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($proposals as $item)
                        @php
                            $rawStatus = $item->status ?? 'pending';

                            $badge = $statusMap[$rawStatus] ?? [
                                'label' => ucfirst((string) $rawStatus),
                                'badge' => 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-600/15',
                                'dot' => 'bg-slate-400',
                            ];

                            $rowNumber = $proposals->firstItem()
                                ? $proposals->firstItem() + $loop->index
                                : $loop->iteration;

                            $pax = $item->quota ?? 0;
                            $estimatedHpp = $item->hpp_per_pax ?? 0;
                            $initial = strtoupper(mb_substr($item->title ?? 'P', 0, 1));
                        @endphp

                        <tr class="transition hover:bg-slate-50/80">
                            <td class="py-4 pr-3 pl-6 text-xs font-medium text-slate-400">
                                {{ $rowNumber }}
                            </td>

                            <td class="px-3 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-xs font-bold text-indigo-600">
                                        {{ $initial }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-900">{{ $item->title }}</p>
                                        <p class="font-mono text-xs text-slate-400">{{ $item->code }}</p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-3 py-4 whitespace-nowrap">
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                    {{ $item->category ?? '-' }}
                                </span>
                            </td>

                            <td class="px-3 py-4 whitespace-nowrap">
                                <p class="font-medium text-slate-800">
                                    {{ $item->departure_date
                                        ? \Carbon\Carbon::parse($item->departure_date)->format('d M Y')
                                        : '-' }}
                                </p>
                                <p class="text-xs text-slate-400">
                                    <i class="bi bi-geo-alt mr-0.5"></i>{{ $item->departure_city ?? '-' }}
                                </p>
                            </td>

                            <td class="px-3 py-4 text-center font-medium text-slate-700 whitespace-nowrap">
                                {{ number_format($pax) }}
                            </td>

                            <td class="px-3 py-4 text-right font-semibold text-slate-900 whitespace-nowrap">
                                Rp {{ number_format($estimatedHpp, 0, ',', '.') }}
                            </td>

                            <td class="px-3 py-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge['badge'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $badge['dot'] }}"></span>
                                    {{ $badge['label'] }}
                                </span>
                            </td>

                            <td class="py-4 pr-6 pl-3 text-right whitespace-nowrap">
                                <a href="{{ route('products.approvals.show', $item->id) }}"
                                   class="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50/60 px-3.5 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-600 hover:text-white">
                                    Detail
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-14 text-center">
                                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-indigo-50 text-2xl text-indigo-500">
                                    <i class="bi bi-inbox"></i>
                                </div>
                                <p class="text-sm font-semibold text-slate-800">Belum ada pengajuan HPP</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    @if($hasFilter)
                                        Tidak ada data yang cocok dengan filter yang dipilih.
                                    @else
                                        Pengajuan yang menunggu persetujuan direktur akan muncul di sini.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($proposals->total() > 0)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/50 px-6 py-3.5">
                <p class="text-xs text-slate-500">
                    Menampilkan
                    <span class="font-semibold text-slate-800">{{ $proposals->firstItem() }}–{{ $proposals->lastItem() }}</span>
                    dari
                    <span class="font-semibold text-slate-800">{{ $proposals->total() }}</span>
                    data
                </p>
                <div>
                    {{ $proposals->withQueryString()->links() }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
