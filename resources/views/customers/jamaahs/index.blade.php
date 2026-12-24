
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

    <div class="rounded-xl border border-[#dce8e5] bg-white p-3 shadow-sm">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        {{-- Kiri: Filter --}}
        <div class="flex flex-wrap items-center gap-1.5">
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
                    class="rounded-lg px-3.5 py-2 text-xs font-semibold transition whitespace-nowrap
                    {{ ($kategori ?? 'all') === $key
                        ? 'bg-[#033835] text-white'
                        : 'border border-[#dce8e5] bg-white text-[#46615d] hover:bg-[#f4f8f7]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        {{-- Kanan: Search kecil --}}
        <form action="{{ route('customers.jamaahs.index') }}" method="GET" class="flex items-center gap-2 lg:w-auto">
            @if(($kategori ?? 'all') !== 'all')
                <input type="hidden" name="kategori" value="{{ $kategori }}">
            @endif

            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari jamaah / booking..."
                class="w-full rounded-lg border border-[#dce8e5] px-3 py-1.5 text-sm outline-none transition focus:border-[#033835] focus:ring-2 focus:ring-[#033835]/10 sm:w-56 lg:w-64"
            >

            <button type="submit"
                class="shrink-0 rounded-lg bg-[#033835] px-3.5 py-1.5 text-sm font-semibold text-white transition hover:bg-[#05534e]">
                Cari
            </button>

            @if($search || ($kategori ?? 'all') !== 'all')
                    <a href="{{ route('customers.jamaahs.index') }}"
                        class="shrink-0 rounded-lg border border-[#dce8e5] px-3 py-1.5 text-sm font-semibold text-[#46615d] transition hover:bg-[#f4f8f7]">
                        Reset
                    </a>
                @endif
            </form>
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
                        <th class="px-4 py-3 font-semibold">Status Pembayaran</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#edf2f0]">
                    @forelse($jamaahs as $jamaah)
                        @php
                            $paymentStatus = $jamaah->jamaah?->payment_status ?? '-';
                            $status = $jamaah->jamaah?->status ?? 'prospek';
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
                                    {{ $jamaah->booking?->product?->title ?? '-' }}
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                 <div class="mb-1">
                                    @if($paymentStatus === 'lunas')
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Lunas</span>
                                    @elseif($paymentStatus === 'angsuran')
                                        <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">Angsuran</span>
                                    @elseif($paymentStatus === 'dp')
                                        <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">DP</span>
                                    @elseif($paymentStatus === 'refund')
                                        <span class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">Refund</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">Belum Bayar</span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-3">
                               <div>
                                    @if($status === 'alumni')
                                        <span class="inline-flex rounded-full bg-purple-50 px-2.5 py-1 text-xs font-semibold text-purple-700">Alumni</span>
                                    @elseif($status === 'jamaah')
                                        <span class="inline-flex rounded-full bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-700">Jamaah</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Prospek</span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('customers.jamaahs.show', $jamaah->id) }}"
                                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#033835] bg-[#033835] text-white hover:bg-[#054e4a]">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center">
                                <div class="font-semibold text-[#46615d]">Data jamaah belum tersedia</div>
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
