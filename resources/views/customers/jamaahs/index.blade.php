
@extends('layouts.app')

@section('title', 'Data Jamaah')
@section('breadcrumb', 'Penjualan & Jamaah / Data Jamaah')

@section('content')
<div class="space-y-5">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#0f2422]">Data Jamaah</h1>
            <p class="mt-1 text-sm text-[#6a827f]">
                Seluruh jamaah yang terdaftar dalam booking.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-sm text-[#6a827f]">Total Jamaah</p>
            <p class="mt-2 text-2xl font-bold text-[#033835]">
                {{ number_format($counts['all'] ?? 0) }}
            </p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-sm text-[#6a827f]">Prospek</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">
                {{ number_format($counts['prospek'] ?? 0) }}
            </p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-sm text-[#6a827f]">Angsuran</p>
            <p class="mt-2 text-2xl font-bold text-blue-600">
                {{ number_format($counts['dp'] ?? 0) }}
            </p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-sm text-[#6a827f]">Lunas</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600">
                {{ number_format($counts['lunas'] ?? 0) }}
            </p>
        </div>
    </div>

    <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
        <form action="{{ route('customers.jamaahs.index') }}" method="GET"
            class="flex flex-col gap-3 sm:flex-row">

            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari kode atau nama jamaah, booking, paket..."
                class="w-full flex-1 rounded-lg border border-[#dce8e5] px-4 py-2.5 text-sm outline-none transition focus:border-[#033835] focus:ring-2 focus:ring-[#033835]/10"
            >

            <button type="submit"
                class="rounded-lg bg-[#033835] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#05534e]">
                Cari
            </button>

            @if($search || ($kategori ?? 'all') !== 'all')
                <a href="{{ route('customers.jamaahs.index') }}"
                    class="rounded-lg border border-[#dce8e5] px-5 py-2.5 text-center text-sm font-semibold text-[#46615d] transition hover:bg-[#f4f8f7]">
                    Reset
                </a>
            @endif
        </form>

        <div class="mt-4 flex flex-wrap gap-2">
            @foreach([
                'all' => 'Semua',
                'prospek' => 'Prospek',
                'dp' => 'Angsuran',
                'lunas' => 'Lunas',
            ] as $key => $label)
                <a href="{{ route('customers.jamaahs.index', array_filter([
                    'q' => $search,
                    'kategori' => $key !== 'all' ? $key : null,
                ])) }}"
                    class="rounded-lg px-4 py-2 text-xs font-semibold transition
                    {{ ($kategori ?? 'all') === $key
                        ? 'bg-[#033835] text-white'
                        : 'border border-[#dce8e5] bg-white text-[#46615d] hover:bg-[#f4f8f7]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-[#dce8e5] bg-white shadow-sm">

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e8efed] px-4 py-4">
            <div>
                <h2 class="font-bold text-[#0f2422]">Daftar Jamaah</h2>
                <p class="mt-1 text-xs text-[#6a827f]">
                    Data jamaah dari seluruh transaksi booking.
                </p>
            </div>

            <span class="rounded-full bg-[#edf5f3] px-3 py-1 text-xs font-semibold text-[#033835]">
                {{ $jamaahs->total() }} Jamaah
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead class="bg-[#f6f9f8] text-xs uppercase tracking-wide text-[#6a827f]">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Kode Jamaah</th>
                        <th class="px-4 py-3 font-semibold">Nama Jamaah</th>
                        <th class="px-4 py-3 font-semibold">Booking & Paket</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#edf2f0]">
                    @forelse($jamaahs as $jamaah)
                        @php
                            $paid = (float) ($jamaah->total_pembayaran ?? 0)
                                - (float) ($jamaah->total_refund ?? 0);

                            $price = (float) ($jamaah->total_amount ?? 0);

                            if ($paid <= 0) {
                                $paymentStatus = 'prospek';
                            } elseif ($price > 0 && $paid >= $price) {
                                $paymentStatus = 'lunas';
                            } else {
                                $paymentStatus = 'dp';
                            }
                        @endphp

                        <tr class="transition hover:bg-[#f8fbfa]">
                            <td class="px-4 py-3">
                                <span class="font-semibold text-[#033835]">
                                    {{ $jamaah->jamaah?->code ?? '-' }}
                                </span>
                            </td>

                            <td class="px-4 py-3">
                                <div class="font-semibold text-[#0f2422]">
                                    {{ $jamaah->jamaah?->name ?? '-' }}
                                </div>
                                <div class="mt-1 text-xs text-[#80938f]">
                                    {{ $jamaah->jamaah?->phone ?? '-' }}
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                <div class="font-semibold text-[#033835]">
                                    {{ $jamaah->booking?->code ?? '-' }}
                                </div>
                                <div class="mt-1 text-xs text-[#80938f]">
                                    {{ $jamaah->booking?->product?->name
                                        ?? $jamaah->booking?->product?->title
                                        ?? '-' }}
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                @if($paymentStatus === 'lunas')
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                        Lunas
                                    </span>
                                @elseif($paymentStatus === 'dp')
                                    <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">
                                        Angsuran
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                        Prospek
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('customers.jamaahs.show', $jamaah->id) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-[#dce8e5] px-3 py-2 text-xs font-semibold text-[#033835] transition hover:bg-[#edf5f3]">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z" />
                                    </svg>
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center">
                                <div class="font-semibold text-[#46615d]">
                                    Data jamaah belum tersedia
                                </div>
                                <p class="mt-1 text-xs text-[#80938f]">
                                    @if($search)
                                        Tidak ditemukan jamaah dengan kata kunci "{{ $search }}".
                                    @else
                                        Belum ada jamaah yang terdaftar dalam booking.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($jamaahs->hasPages())
            <div class="border-t border-[#e8efed] px-4 py-4">
                {{ $jamaahs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
