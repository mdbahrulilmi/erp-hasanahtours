@extends('layouts.app')

@section('title', 'Catalog Paket')
@section('breadcrumb', 'Produk & Keberangkatan / Catalog Paket')

@section('content')
    @php
        $hasFilter = request()->filled('q')
            || request()->filled('package_type_id')
            || request()->filled('departure_month');
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-[#0f2422] tracking-tight">
            Catalog Paket
        </h1>
        <p class="text-sm text-[#58706d] mt-0.5">
            Daftar paket perjalanan yang telah disetujui dan dipublikasikan.
        </p>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5">
        <div class="bg-white rounded-xl border border-[#dce8e5] p-4">
            <p class="text-xs font-medium text-[#6a827f]">Total Paket</p>
            <p class="text-2xl font-bold text-[#0f2422] mt-1">
                {{ number_format($totalPackages) }}
            </p>
            <p class="text-xs text-[#8ba09c] mt-1">
                Seluruh paket published
            </p>
        </div>

        <div class="bg-white rounded-xl border border-[#dce8e5] p-4">
            <p class="text-xs font-medium text-[#6a827f]">Paket Aktif</p>
            <p class="text-2xl font-bold text-emerald-700 mt-1">
                {{ number_format($activePackages) }}
            </p>
            <p class="text-xs text-[#8ba09c] mt-1">
                Belum melewati tanggal keberangkatan
            </p>
        </div>

        <div class="bg-white rounded-xl border border-[#dce8e5] p-4">
            <p class="text-xs font-medium text-[#6a827f]">Paket Selesai</p>
            <p class="text-2xl font-bold text-[#6a827f] mt-1">
                {{ number_format($finishedPackages) }}
            </p>
            <p class="text-xs text-[#8ba09c] mt-1">
                Tanggal keberangkatan telah lewat
            </p>
        </div>
    </div>

    {{-- Filter --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <p class="text-xs text-[#6a827f]">
            Menampilkan
            <span class="font-semibold text-[#0f2422]">
                {{ $products->total() }}
            </span>
            paket
        </p>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET"
                  action="{{ route('products.catalog.index') }}"
                  class="flex flex-wrap items-center gap-2">

                <input type="text"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Cari kode / nama paket / kota..."
                       class="w-full sm:w-64 rounded-lg border border-[#cadbd7] bg-white px-3 py-1.5 text-sm text-[#0f2422] placeholder:text-[#8ba09c] focus:outline-none focus:border-[#033835]">

                <select name="package_type_id"
                        class="w-full sm:w-44 rounded-lg border border-[#cadbd7] bg-white px-3 py-1.5 text-sm text-[#0f2422] focus:outline-none focus:border-[#033835]">
                    <option value="">Semua tipe paket</option>
                    @foreach ($packageTypes as $type)
                        <option value="{{ $type->name }}"
                            @selected(request('package_type_id') === $type->name)>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>

                <select name="departure_month"
                        class="w-full sm:w-40 rounded-lg border border-[#cadbd7] bg-white px-3 py-1.5 text-sm text-[#0f2422] focus:outline-none focus:border-[#033835]">
                    <option value="">Semua bulan</option>
                    @foreach (range(1, 12) as $month)
                        <option value="{{ $month }}"
                            @selected((string) request('departure_month') === (string) $month)>
                            {{ \Illuminate\Support\Carbon::create()->month($month)->translatedFormat('F') }}
                        </option>
                    @endforeach
                </select>

                <button type="submit"
                        class="px-3 py-1.5 rounded-lg border border-[#cadbd7] bg-[#f3f7f6] text-xs font-medium text-[#0f2422] hover:bg-[#e6efed]">
                    Filter
                </button>
            </form>

            @if ($hasFilter)
                <a href="{{ route('products.catalog.index') }}"
                   class="px-3 py-1.5 rounded-lg border border-[#cadbd7] bg-white text-xs font-medium text-[#4d6b68] hover:bg-[#f3f7f6]">
                    Reset
                </a>
            @endif
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl border border-[#dce8e5] overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#f3f7f6] text-[#4d6b68] text-xs uppercase border-b border-[#dce8e5]">
                <tr>
                    <th class="px-4 py-3 w-12">No</th>
                    <th class="px-4 py-3 min-w-64">Kode & Paket</th>
                    <th class="px-4 py-3">Tipe Paket</th>
                    <th class="px-4 py-3">Keberangkatan</th>
                    <th class="px-4 py-3">Maskapai</th>
                    <th class="px-4 py-3 text-right">Harga Mulai</th>
                    <th class="px-4 py-3 text-center">Durasi</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-[#eaf1ef]">
                @forelse ($products as $product)
                    @php
                        $prices = array_filter([
                            $product->price_quinta,
                            $product->price_quad,
                            $product->price_triple,
                            $product->price_double,
                        ], fn ($price) => $price !== null && $price > 0);

                        $minimumPrice = count($prices) ? min($prices) : null;

                        $isFinished = $product->departure_date
                            && \Illuminate\Support\Carbon::parse($product->departure_date)->lt(today());

                        $rowNumber = $products->firstItem()
                            ? $products->firstItem() + $loop->index
                            : $loop->iteration;
                    @endphp

                    <tr class="hover:bg-[#f9fcfb] align-top">
                        <td class="px-4 py-3 text-xs text-[#6a827f]">
                            {{ $rowNumber }}
                        </td>

                        <td class="px-4 py-3 min-w-64 max-w-96">
                            <span class="font-mono text-[11px] text-[#033835]">
                                {{ $product->code }}
                            </span>

                            <p class="font-semibold text-[#0f2422] break-words">
                                {{ $product->title }}
                            </p>
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2.5 py-0.5 rounded-full bg-[#f3f7f6] border border-[#dce8e5] text-xs font-medium text-[#4d6b68]">
                                {{ $product->category ?? '-' }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-xs text-[#4d6b68] whitespace-nowrap">
                            <p class="font-medium text-[#0f2422]">
                                {{ $product->departure_date
                                    ? \Illuminate\Support\Carbon::parse($product->departure_date)->format('d M Y')
                                    : '-' }}
                            </p>
                            <p>
                                {{ $product->departure_city ?? '-' }}
                            </p>
                        </td>

                        <td class="px-4 py-3 text-xs text-[#4d6b68] whitespace-nowrap">
                            {{ $product->airline ?? '-' }}
                        </td>

                        <td class="px-4 py-3 text-right text-xs whitespace-nowrap">
                            @if ($minimumPrice)
                                <span class="font-semibold text-[#033835]">
                                    Rp {{ number_format($minimumPrice, 0, ',', '.') }}
                                </span>
                            @else
                                <span class="text-[#8ba09c]">-</span>
                            @endif
                        </td>

                        <td class="px-4 py-3 text-center text-xs text-[#4d6b68] whitespace-nowrap">
                            {{ $product->duration_days ?? '-' }} hari
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap">
                            @if ($isFinished)
                                <span class="inline-flex px-2.5 py-0.5 rounded-full border bg-slate-50 text-slate-600 border-slate-200 text-xs font-medium">
                                    Selesai
                                </span>
                            @else
                                <span class="inline-flex px-2.5 py-0.5 rounded-full border bg-emerald-50 text-emerald-700 border-emerald-200 text-xs font-medium">
                                    Aktif
                                </span>
                            @endif
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="flex items-center justify-end gap-2">
                                @if (Route::has('products.catalog.show'))
                                    <a href="{{ route('products.catalog.show', $product->id) }}"
                                        title="Detail Paket"
                                        aria-label="Detail Paket"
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
                                @else
                                    <span class="text-xs text-[#8ba09c]">-</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-10 text-center text-[#6a827f]">
                            <div class="flex flex-col items-center">
                                <svg class="w-10 h-10 mb-2 text-[#a8bfba]"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.5"
                                     viewBox="0 0 24 24">
                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="M3 7h18M5 7l1 13h12l1-13M9 7V4h6v3m-5 4v5m4-5v5"/>
                                </svg>

                                <p class="font-semibold text-[#0f2422]">
                                    Paket tidak ditemukan
                                </p>

                                <p class="text-xs mt-1">
                                    @if ($hasFilter)
                                        Tidak ada paket yang cocok dengan filter yang dipilih.
                                    @else
                                        Paket yang telah dipublikasikan akan muncul di sini.
                                    @endif
                                </p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if ($products->total() > 0)
        <div class="flex flex-wrap items-center justify-between gap-3 mt-4">
            <p class="text-xs text-[#6a827f]">
                Menampilkan
                <span class="font-semibold text-[#0f2422]">
                    {{ $products->firstItem() }}–{{ $products->lastItem() }}
                </span>
                dari
                <span class="font-semibold text-[#0f2422]">
                    {{ $products->total() }}
                </span>
                paket
            </p>

            <div>
                {{ $products->withQueryString()->links() }}
            </div>
        </div>
    @endif
@endsection
