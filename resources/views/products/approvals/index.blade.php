@extends('layouts.app')

@section('title', 'Pengajuan HPP')
@section('breadcrumb', 'Pengendalian / Persetujuan Direktur / Pengajuan HPP')

@section('content')
    @php
        $activeStatus = request('status', '');

        $statusMap = [
            'pending' => [
                'label' => 'Menunggu Direktur',
                'badge' => 'bg-amber-50 text-amber-800 border-amber-200',
            ],
            'approved' => [
                'label' => 'Disetujui',
                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ],
            'revision' => [
                'label' => 'Perlu Revisi',
                'badge' => 'bg-orange-50 text-orange-800 border-orange-200',
            ],
            'rejected' => [
                'label' => 'Ditolak',
                'badge' => 'bg-red-50 text-red-700 border-red-200',
            ],
        ];

        $tabs = [
            'pending' => 'Menunggu Direktur',
            'approved' => 'Disetujui',
            'revision' => 'Revisi',
            'rejected' => 'Ditolak',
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

        $hasFilter = $activeStatus !== ''
            || request()->filled('q')
            || request()->filled('category');
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-[#0f2422] tracking-tight">
            Pengajuan HPP
        </h1>
        <p class="text-sm text-[#58706d] mt-0.5">
            Periksa, evaluasi, dan berikan persetujuan terhadap perhitungan harga pokok produk.
        </p>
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

    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex flex-wrap gap-1.5">
            @foreach ($tabs as $key => $label)
                @php
                    $activeTab = $activeStatus === $key;
                @endphp

                <a href="{{ $buildStatusUrl($key) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ $activeTab ? 'bg-[#033835] text-white border-[#033835]' : 'bg-white text-[#4d6b68] border-[#dce8e5] hover:bg-[#f3f7f6]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET"
                  action="{{ route('products.approvals.index') }}"
                  class="flex flex-wrap items-center gap-2">

                @if ($activeStatus)
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                @endif

                <input type="text"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Cari kode / nama produk..."
                       class="rounded-lg border border-[#cadbd7] bg-white px-3 py-1.5 text-sm text-[#0f2422] focus:outline-none focus:border-[#033835]">

                <select name="category"
                        class="rounded-lg border border-[#cadbd7] bg-white px-3 py-1.5 text-sm text-[#0f2422] focus:outline-none focus:border-[#033835]">
                    <option value="">Semua kategori</option>
                    @foreach ($categories ?? [] as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>
                            {{ $category }}
                        </option>
                    @endforeach
                </select>

                <button type="submit"
                        class="px-3 py-1.5 rounded-lg border border-[#cadbd7] bg-[#f3f7f6] text-xs font-medium text-[#0f2422] hover:bg-[#e6efed]">
                    Filter
                </button>
            </form>

            @if ($hasFilter)
                <a href="{{ route('products.approvals.index') }}"
                   class="px-3 py-1.5 rounded-lg border border-[#cadbd7] bg-white text-xs font-medium text-[#4d6b68] hover:bg-[#f3f7f6]">
                    Reset
                </a>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-xl border border-[#dce8e5] overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#f3f7f6] text-[#4d6b68] text-xs uppercase border-b border-[#dce8e5]">
                <tr>
                    <th class="px-4 py-3 w-12">No</th>
                    <th class="px-4 py-3 min-w-64">Kode & Paket</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Keberangkatan</th>
                    <th class="px-4 py-3 text-center">Pax</th>
                    <th class="px-4 py-3 text-right">HPP / Pax</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-[#eaf1ef]">
                @forelse ($proposals as $item)
                    @php
                        $rawStatus = $item->status ?? 'pending';

                        $badge = $statusMap[$rawStatus] ?? [
                            'label' => ucfirst((string) $rawStatus),
                            'badge' => 'bg-slate-100 text-slate-700 border-slate-200',
                        ];

                        $rowNumber = $proposals->firstItem()
                            ? $proposals->firstItem() + $loop->index
                            : $loop->iteration;

                        $pax = $item->quota ?? 0;
                        $estimatedHpp = $item->hpp_per_pax ?? 0;
                    @endphp

                    <tr class="hover:bg-[#f9fcfb] align-top">
                        <td class="px-4 py-3 text-xs text-[#6a827f]">
                            {{ $rowNumber }}
                        </td>

                        <td class="px-4 py-3 min-w-64 max-w-96">
                            <span class="font-mono text-[11px] text-[#033835]">
                                {{ $item->code }}
                            </span>

                            <p class="font-semibold text-[#0f2422] break-words">
                                {{ $item->title }}
                            </p>
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2.5 py-0.5 rounded-full bg-[#f3f7f6] border border-[#dce8e5] text-xs font-medium text-[#4d6b68]">
                                {{ $item->category ?? '-' }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-xs text-[#4d6b68] whitespace-nowrap">
                            <p class="font-medium text-[#0f2422]">
                                {{ $item->departure_date
                                    ? \Illuminate\Support\Carbon::parse($item->departure_date)->format('d M Y')
                                    : '-' }}
                            </p>
                            <p>
                                {{ $item->departure_city ?? '-' }}
                            </p>
                        </td>

                        <td class="px-4 py-3 text-center text-xs whitespace-nowrap">
                            <span class="font-semibold text-[#033835]">
                                {{ number_format($pax) }} pax
                            </span>
                        </td>

                        <td class="px-4 py-3 text-right text-xs whitespace-nowrap">
                            <span class="font-semibold text-[#033835]">
                                Rp {{ number_format($estimatedHpp, 0, ',', '.') }}
                            </span>
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full border text-xs font-medium {{ $badge['badge'] }}">
                                {{ $badge['label'] }}
                            </span>
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('products.approvals.show', $item->id) }}"
                                   title="Detail Pengajuan"
                                   class="inline-flex items-center justify-center rounded-lg p-2 bg-[#033835] text-white hover:bg-[#054e4a] shadow-sm">
                                    <svg class="w-4 h-4"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                                        <path stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                    </svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-center text-[#6a827f]">
                            <div class="flex flex-col items-center">
                                <svg class="w-10 h-10 mb-2 text-[#a8bfba]"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.5"
                                     viewBox="0 0 24 24">
                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="M9 13h6m-6 4h6m2 4H7a2 2 0 01-2-2V5a2 2 0 012-2h6l6 6v10a2 2 0 01-2 2z"/>
                                </svg>

                                <p class="font-semibold text-[#0f2422]">
                                    Belum ada pengajuan HPP
                                </p>

                                <p class="text-xs mt-1">
                                    @if ($hasFilter)
                                        Tidak ada data yang cocok dengan filter yang dipilih.
                                    @else
                                        Pengajuan yang menunggu persetujuan direktur akan muncul di sini.
                                    @endif
                                </p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($proposals->total() > 0)
        <div class="flex flex-wrap items-center justify-between gap-3 mt-4">
            <p class="text-xs text-[#6a827f]">
                Menampilkan
                <span class="font-semibold text-[#0f2422]">
                    {{ $proposals->firstItem() }}–{{ $proposals->lastItem() }}
                </span>
                dari
                <span class="font-semibold text-[#0f2422]">
                    {{ $proposals->total() }}
                </span>
                data
            </p>

            <div>
                {{ $proposals->withQueryString()->links() }}
            </div>
        </div>
    @endif
@endsection
