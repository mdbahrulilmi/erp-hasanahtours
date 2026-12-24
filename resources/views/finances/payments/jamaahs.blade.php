@extends('layouts.app')

@section('title', 'Pilih Jamaah')
@section('breadcrumb', 'Keuangan / Pembayaran / Pilih Jamaah')

@section('content')
@php
    $titles = [
        'dp' => 'Pembayaran DP',
        'angsuran' => 'Pembayaran Angsuran',
        'refund' => 'Pengajuan Refund',
    ];

    $descriptions = [
        'dp' => 'Daftar jamaah yang belum memiliki transaksi DP.',
        'angsuran' => 'Daftar jamaah yang sudah memiliki pembayaran DP atau angsuran terverifikasi.',
        'refund' => 'Daftar jamaah yang memiliki saldo pembayaran untuk direfund.',
    ];
@endphp

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-[#0f2422]">{{ $titles[$type] ?? 'Pilih Jamaah' }}</h1>
        <p class="mt-1 text-sm text-[#6a827f]">{{ $descriptions[$type] ?? '' }}</p>
    </div>

    <a href="{{ route('finances.payments.index') }}"
       class="rounded-lg border border-[#dce8e5] bg-white px-4 py-2 text-sm font-semibold text-[#355b56] hover:bg-[#f5f9f8]">
        Kembali
    </a>
</div>

<div class="mb-5 rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-sm text-[#6a827f]">Jamaah tersedia</p>
            <p class="mt-1 text-2xl font-bold text-[#033835]">
                {{ $bookingJamaahs->total() }}
            </p>
        </div>
        <div class="rounded-xl bg-[#eaf4f1] p-3 text-[#033835]">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="10" cy="7" r="4"/>
                <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
        </div>
    </div>
</div>

<form method="GET"
      action="{{ route('finances.payments.create', ['type' => $type]) }}"
      class="mb-5 rounded-xl border border-[#dce8e5] bg-white p-4">

    <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
        <div class="md:col-span-6">
            <label class="mb-2 block text-xs font-semibold text-[#526b67]">
                Cari Jamaah
            </label>

            <div class="relative">
                <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#829793]"
                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m20 20-4-4"/>
                </svg>

                <input
                    type="text"
                    name="q"
                    value="{{ $search ?? request('q') }}"
                    placeholder="Cari nama atau kode jamaah..."
                    class="w-full rounded-lg border border-[#dce8e5] py-2.5 pl-10 pr-3 text-sm outline-none focus:border-[#033835] focus:ring-2 focus:ring-[#033835]/10">
            </div>
        </div>

        <div class="md:col-span-4">
            <label class="mb-2 block text-xs font-semibold text-[#526b67]">
                Filter Paket
            </label>

            <select name="product_id"
                    class="w-full rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm outline-none focus:border-[#033835]">
                <option value="">Semua Paket</option>

                @foreach ($products as $product)
                    <option value="{{ $product->id }}"
                        @selected((string) ($productId ?? request('product_id')) === (string) $product->id)>
                        {{ $product->title }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2 md:col-span-2">
            <button type="submit"
                    class="flex-1 rounded-lg bg-[#033835] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#064943]">
                Cari
            </button>

            <a href="{{ route('finances.payments.create', ['type' => $type]) }}"
               class="rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm font-semibold text-[#526b67] hover:bg-[#f4f8f7]">
                Reset
            </a>
        </div>
    </div>
</form>

<div class="overflow-hidden rounded-xl border border-[#dce8e5] bg-white shadow-sm">
    <div class="border-b border-[#e7efed] px-5 py-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-[#0f2422]">Daftar Jamaah</h2>
                <p class="mt-1 text-xs text-[#819590]">
                    Pilih jamaah untuk melanjutkan transaksi.
                </p>
            </div>

            <span class="rounded-full bg-[#eaf4f1] px-3 py-1 text-xs font-semibold text-[#033835]">
                {{ $bookingJamaahs->total() }} jamaah
            </span>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-[#f5f9f8] text-left text-[#56716c]">
                <tr>
                    <th class="px-5 py-3">Jamaah</th>
                    <th class="px-5 py-3">Booking</th>
                    <th class="px-5 py-3">Paket</th>
                    <th class="px-5 py-3">Jenis</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-[#edf2f1]">
                @forelse ($bookingJamaahs as $item)
                    @php
                        $jamaah = $item->jamaah;
                        $booking = $item->booking;
                        $product = $booking?->product;

                        $refundAvailable = $item->payments
                            ->where('status', 'verified')
                            ->whereIn('payment_type', ['dp', 'cicilan', 'pelunasan'])
                            ->sum('amount')
                            -
                            $item->payments
                            ->whereIn('status', ['pending', 'verified'])
                            ->where('payment_type', 'refund')
                            ->sum('amount');
                    @endphp

                    <tr class="hover:bg-[#fafcfb]">
                        <td class="px-5 py-4">
                            <p class="font-semibold text-[#173d38]">
                                {{ $jamaah?->name ?? '-' }}
                            </p>
                            <p class="mt-1 text-xs text-[#819590]">
                                {{ $jamaah?->code ?? '-' }}
                                @if ($jamaah?->phone)
                                    · {{ $jamaah->phone }}
                                @endif
                            </p>
                        </td>

                        <td class="px-5 py-4">
                            <span class="font-medium text-[#355b56]">
                                {{ $booking?->code ?? '-' }}
                            </span>
                        </td>

                        <td class="px-5 py-4">
                            <span class="text-[#355b56]">
                                {{ $product?->title ?? '-' }}
                            </span>
                        </td>

                        <td class="px-5 py-4">
                            @if ($type === 'dp')
                                <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">
                                    DP
                                </span>
                            @elseif ($type === 'angsuran')
                                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                    Angsuran
                                </span>
                            @else
                                <div>
                                    <span class="rounded-full bg-purple-50 px-2.5 py-1 text-xs font-semibold text-purple-700">
                                        Refund
                                    </span>
                                    <p class="mt-1 text-xs text-[#6a827f]">
                                        Tersedia: Rp {{ number_format(max(0, $refundAvailable), 0, ',', '.') }}
                                    </p>
                                </div>
                            @endif
                        </td>

                        <td class="px-5 py-4 text-right">
                            <a href="{{ route('finances.payments.create.form', [
                                'type' => $type,
                                'bookingJamaah' => $item->id,
                            ]) }}"
                               class="inline-flex items-center gap-2 rounded-lg bg-[#033835] px-3 py-2 text-xs font-semibold text-white hover:bg-[#07534d]">
                                Pilih Jamaah
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M5 12h14"/>
                                    <path d="m12 5 7 7-7 7"/>
                                </svg>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center">
                            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-[#edf4f2] text-[#73918b]">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <circle cx="10" cy="8" r="4"/>
                                    <path d="M3 21v-2a7 7 0 0 1 14 0v2"/>
                                    <path d="m19 8 2 2-2 2"/>
                                </svg>
                            </div>

                            <p class="font-semibold text-[#355b56]">
                                Tidak ada jamaah tersedia
                            </p>

                            <p class="mt-1 text-xs text-[#819590]">
                                Belum ada jamaah yang memenuhi kriteria pembayaran ini.
                            </p>

                            @if (request()->filled('q') || request()->filled('product_id'))
                                <a href="{{ route('finances.payments.create', ['type' => $type]) }}"
                                   class="mt-3 inline-block text-xs font-semibold text-[#033835] hover:underline">
                                    Hapus filter pencarian
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($bookingJamaahs->hasPages())
        <div class="border-t border-[#e7efed] px-5 py-4">
            {{ $bookingJamaahs->withQueryString()->links() }}
        </div>
    @endif
</div>
@endsection
