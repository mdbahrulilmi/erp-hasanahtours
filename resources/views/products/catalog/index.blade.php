@extends('layouts.app')

@section('title', 'Catalog Paket')
@section('breadcrumb', 'Produk / Katalog Paket')

@section('content')
    @php
        $hasFilter = request()->filled('q')
            || request()->filled('package_type_id')
            || request()->filled('departure_month');

        $iconBtn = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#033835]';
    @endphp

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-[#0f2422] sm:text-2xl">Catalog Paket</h1>
            <p class="mt-0.5 text-sm text-[#58706d]">Daftar paket perjalanan yang telah disetujui dan dipublikasikan.</p>
        </div>
    </div>

    <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-[#6a827f]">Total Paket</p>
            <p class="mt-1 text-2xl font-bold text-[#0f2422] tabular-nums">{{ number_format($totalPackages) }}</p>
            <p class="mt-1 text-xs text-[#8ba09c]">Seluruh paket published</p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-[#6a827f]">Paket Aktif</p>
            <p class="mt-1 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($activePackages) }}</p>
            <p class="mt-1 text-xs text-[#8ba09c]">Belum melewati tanggal keberangkatan</p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-[#6a827f]">Paket Selesai</p>
            <p class="mt-1 text-2xl font-bold text-[#6a827f] tabular-nums">{{ number_format($finishedPackages) }}</p>
            <p class="mt-1 text-xs text-[#8ba09c]">Tanggal keberangkatan telah lewat</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-[#dce8e5] bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#eaf1ef] px-4 py-3">
            <p class="text-xs text-[#6a827f]">
                Menampilkan
                <span class="font-semibold text-[#0f2422]">{{ $products->total() }}</span>
                paket
            </p>

            <form method="GET" action="{{ route('products.catalog.index') }}" class="flex w-full flex-wrap items-center gap-2 lg:w-auto">
                <input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari kode / nama paket / kota..."
                    class="min-w-0 flex-1 rounded-lg border border-[#cadbd7] bg-white px-3 py-2 text-sm text-[#0f2422] placeholder:text-[#8ba09c] focus:border-[#033835] focus:outline-none focus:ring-1 focus:ring-[#033835] sm:w-64 sm:flex-none"
                >

                <select
                    name="package_type_id"
                    class="min-w-0 flex-1 rounded-lg border border-[#cadbd7] bg-white px-3 py-2 text-sm text-[#0f2422] focus:border-[#033835] focus:outline-none sm:w-44 sm:flex-none"
                >
                    <option value="">Semua tipe paket</option>
                    @foreach ($packageTypes as $type)
                        <option value="{{ $type->name }}" @selected(request('package_type_id') === $type->name)>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>

                <select
                    name="departure_month"
                    class="min-w-0 flex-1 rounded-lg border border-[#cadbd7] bg-white px-3 py-2 text-sm text-[#0f2422] focus:border-[#033835] focus:outline-none sm:w-40 sm:flex-none"
                >
                    <option value="">Semua bulan</option>
                    @foreach (range(1, 12) as $month)
                        <option value="{{ $month }}" @selected((string) request('departure_month') === (string) $month)>
                            {{ \Illuminate\Support\Carbon::create()->month($month)->translatedFormat('F') }}
                        </option>
                    @endforeach
                </select>

                <button
                    type="submit"
                    class="inline-flex h-9 items-center justify-center rounded-lg bg-[#033835] px-4 text-xs font-semibold text-white transition hover:bg-[#054e4a]"
                >
                    Filter
                </button>

                @if ($hasFilter)
                    <a
                        href="{{ route('products.catalog.index') }}"
                        class="inline-flex h-9 items-center justify-center rounded-lg border border-[#cadbd7] px-3 text-xs font-medium text-[#4d6b68] transition hover:bg-[#f3f7f6]"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Desktop table (locked column widths) --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="w-full table-fixed border-collapse text-left">
                <colgroup>
                    <col class="w-[29%]">
                    <col class="w-[16%]">
                    <col class="w-[14%]">
                    <col class="w-[9%]">
                    <col class="w-[13%]">
                    <col class="w-[10%]">
                    <col class="w-[9%]">
                </colgroup>
                <thead>
                    <tr class="border-b border-[#eaf1ef] bg-[#f7faf9] text-[11px] font-semibold uppercase tracking-wide text-[#6a827f]">
                        <th class="px-4 py-2.5">Kode &amp; Paket</th>
                        <th class="px-4 py-2.5">Keberangkatan</th>
                        <th class="px-4 py-2.5">Harga Mulai</th>
                        <th class="px-4 py-2.5">Durasi</th>
                        <th class="px-4 py-2.5">Slot &amp; Sisa</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-center">Aksi</th>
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

                            $quota = max(0, (int) ($product->quota ?? 0));
                            $filledSlot = max(0, (int) ($product->filled_slot ?? 0));
                            $remainingSlot = max(0, $quota - $filledSlot);
                        @endphp

                        <tr class="align-middle transition hover:bg-[#f9fcfb]">
                            <td class="px-4 py-3">
                                <p class="truncate font-mono text-[11px] text-[#033835]">
                                    {{ $product->code }}
                                </p>
                                <p class="mt-0.5 break-words text-sm font-semibold text-[#0f2422]">
                                    {{ $product->title }}
                                </p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex rounded-md border border-[#dce8e5] bg-[#f3f7f6] px-2 py-0.5 text-[10px] font-medium text-[#4d6b68]">
                                        {{ $product->category ?? '-' }}
                                    </span>
                                    <span class="truncate text-[11px] text-[#8ba09c]">
                                        {{ $product->airline ?? 'Maskapai belum ditentukan' }}
                                    </span>
                                </div>
                            </td>

                            <td class="px-4 py-3 text-xs text-[#4d6b68]">
                                <p class="font-medium text-[#0f2422]">
                                    {{ $product->departure_date ? \Illuminate\Support\Carbon::parse($product->departure_date)->format('d M Y') : '-' }}
                                </p>
                                <p class="mt-0.5 truncate">
                                    {{ $product->departure_city ?? '-' }}
                                </p>
                            </td>

                            <td class="px-4 py-3 text-xs tabular-nums">
                                @if ($minimumPrice)
                                    <p class="font-semibold text-[#033835]">
                                        Rp {{ number_format($minimumPrice, 0, ',', '.') }}
                                    </p>
                                @else
                                    <p class="text-[#8ba09c]">-</p>
                                @endif
                                <p class="mt-0.5 text-[10px] text-[#8ba09c]">
                                    Harga per pax
                                </p>
                            </td>

                            <td class="px-4 py-3 text-xs font-medium text-[#0f2422] tabular-nums">
                                {{ $product->duration_days ?? '-' }} hari
                            </td>

                            <td class="px-4 py-3 text-xs tabular-nums">
                                <p class="font-semibold text-[#0f2422]">
                                    {{ number_format($filledSlot) }} / {{ number_format($quota) }}
                                </p>
                                <p class="mt-0.5 text-[11px] font-medium {{ $remainingSlot > 0 ? 'text-emerald-700' : 'text-amber-700' }}">
                                    Sisa {{ number_format($remainingSlot) }}
                                </p>
                            </td>

                            <td class="px-4 py-3">
                                @if ($isFinished)
                                    <span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-medium text-slate-600">
                                        Selesai
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-medium text-emerald-700">
                                        Aktif
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-center">
                                @if (Route::has('products.catalog.show'))
                                    <a
                                        href="{{ route('products.catalog.show', $product->id) }}"
                                        title="Detail Paket"
                                        aria-label="Detail Paket"
                                        class="{{ $iconBtn }} bg-[#033835] text-white hover:bg-[#054e4a]"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                        </svg>
                                    </a>
                                @else
                                    <span class="text-xs text-[#8ba09c]">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center">
                                <svg class="mx-auto mb-2 h-10 w-10 text-[#a8bfba]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M5 7l1 13h12l1-13M9 7V4h6v3m-5 4v5m4-5v5"/>
                                </svg>
                                <p class="text-sm font-semibold text-[#0f2422]">Paket tidak ditemukan</p>
                                <p class="mt-1 text-xs text-[#6a827f]">
                                    @if ($hasFilter)
                                        Tidak ada paket yang cocok dengan filter yang dipilih.
                                    @else
                                        Paket yang telah dipublikasikan akan muncul di sini.
                                    @endif
                                </p>
                                @if ($hasFilter)
                                    <a
                                        href="{{ route('products.catalog.index') }}"
                                        class="mt-3 inline-flex text-xs font-semibold text-[#033835] hover:underline"
                                    >
                                        Reset filter
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile / tablet cards --}}
        <ul class="divide-y divide-[#eaf1ef] lg:hidden">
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

                    $quota = max(0, (int) ($product->quota ?? 0));
                    $filledSlot = max(0, (int) ($product->filled_slot ?? 0));
                    $remainingSlot = max(0, $quota - $filledSlot);
                @endphp

                <li class="space-y-3 p-4 transition hover:bg-[#f9fcfb]">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-mono text-[11px] text-[#033835]">{{ $product->code }}</p>
                            <p class="mt-0.5 break-words text-sm font-semibold text-[#0f2422]">{{ $product->title }}</p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex rounded-md border border-[#dce8e5] bg-[#f3f7f6] px-2 py-0.5 text-[10px] font-medium text-[#4d6b68]">
                                    {{ $product->category ?? '-' }}
                                </span>
                                <span class="text-[11px] text-[#8ba09c]">
                                    {{ $product->airline ?? 'Maskapai belum ditentukan' }}
                                </span>
                            </div>
                        </div>

                        @if ($isFinished)
                            <span class="shrink-0 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-medium text-slate-600">
                                Selesai
                            </span>
                        @else
                            <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-medium text-emerald-700">
                                Aktif
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-2 rounded-lg bg-[#f7faf9] px-3 py-2 text-xs tabular-nums sm:grid-cols-4">
                        <div>
                            <p class="text-[10px] text-[#8ba09c]">Keberangkatan</p>
                            <p class="font-medium text-[#0f2422]">
                                {{ $product->departure_date ? \Illuminate\Support\Carbon::parse($product->departure_date)->format('d M Y') : '-' }}
                            </p>
                            <p class="text-[11px] text-[#4d6b68]">{{ $product->departure_city ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] text-[#8ba09c]">Harga Mulai</p>
                            @if ($minimumPrice)
                                <p class="font-semibold text-[#033835]">
                                    Rp {{ number_format($minimumPrice, 0, ',', '.') }}
                                </p>
                            @else
                                <p class="text-[#8ba09c]">-</p>
                            @endif
                        </div>
                        <div>
                            <p class="text-[10px] text-[#8ba09c]">Durasi</p>
                            <p class="font-medium text-[#0f2422]">{{ $product->duration_days ?? '-' }} hari</p>
                        </div>
                        <div>
                            <p class="text-[10px] text-[#8ba09c]">Slot &amp; Sisa</p>
                            <p class="font-semibold text-[#0f2422]">{{ number_format($filledSlot) }} / {{ number_format($quota) }}</p>
                            <p class="text-[11px] font-medium {{ $remainingSlot > 0 ? 'text-emerald-700' : 'text-amber-700' }}">
                                Sisa {{ number_format($remainingSlot) }}
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        @if (Route::has('products.catalog.show'))
                            <a
                                href="{{ route('products.catalog.show', $product->id) }}"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-[#033835] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#054e4a]"
                            >
                                Detail Paket
                            </a>
                        @endif
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center">
                    <p class="text-sm font-semibold text-[#0f2422]">Paket tidak ditemukan</p>
                    <p class="mt-1 text-xs text-[#6a827f]">
                        @if ($hasFilter)
                            Tidak ada paket yang cocok dengan filter yang dipilih.
                        @else
                            Paket yang telah dipublikasikan akan muncul di sini.
                        @endif
                    </p>
                </li>
            @endforelse
        </ul>
    </div>

    @if ($products->total() > 0)
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-[#6a827f]">
                Menampilkan
                <span class="font-semibold text-[#0f2422]">{{ $products->firstItem() }}–{{ $products->lastItem() }}</span>
                dari
                <span class="font-semibold text-[#0f2422]">{{ $products->total() }}</span>
                paket
            </p>

            <div>
                {{ $products->withQueryString()->links() }}
            </div>
        </div>
    @endif
@endsection
