@extends('layouts.app')

@section('title', 'Detail Booking')
@section('breadcrumb', 'Penjualan & Jamaah / Booking / Detail')

@section('content')
@php
    $paidAmount = (float) $booking->paid_amount;
    $totalAmount = (float) $booking->total_amount;
    $booking_jamaahs = $booking->jamaahs ?? collect();

    $hasProspect = $booking_jamaahs->contains(function ($item) {
        return ($item->jamaah?->status ?? 'prospek') === 'prospek';
    });

    $paymentLabels = [
        '-' => 'Belum Bayar',
        'dp' => 'Sudah DP',
        'angsuran' => 'Angsuran',
        'lunas' => 'Lunas',
        'refund' => 'Refund',
    ];

    $paymentClasses = [
        '-' => 'bg-amber-50 text-amber-700',
        'dp' => 'bg-sky-50 text-sky-700',
        'angsuran' => 'bg-blue-50 text-blue-700',
        'lunas' => 'bg-emerald-50 text-emerald-700',
        'refund' => 'bg-rose-50 text-rose-700',
    ];
@endphp

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-[#0f2422]">Detail Booking</h1>
        <p class="text-sm text-[#6a827f]">{{ $booking->code }}</p>
    </div>

    <a href="{{ route('customers.bookings.index') }}" class="rounded-lg border border-[#dce8e5] bg-white px-4 py-2 text-sm font-semibold text-[#033835]">
        Kembali
    </a>
</div>

@if ($hasProspect)
    <div class="mb-4 inline-flex rounded-full bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-700">
        Masih Ada Prospek
    </div>
@endif

<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-4 lg:col-span-2">
        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <h2 class="mb-4 font-bold text-[#0f2422]">Informasi Pemesan</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-xs text-[#6a827f]">Nama Pemesan</p>
                    <p class="font-semibold text-[#0f2422]">{{ $booking->customer_name }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#6a827f]">Jenis Kelamin</p>
                    <p class="font-semibold text-[#0f2422]">
                        {{ $booking->customer_gender === 'L' ? 'Laki-Laki' : ($booking->customer_gender === 'P' ? 'Perempuan' : '-') }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-[#6a827f]">Nomor Telepon</p>
                    <p class="font-semibold text-[#0f2422]">
                        {{ $booking->phone_country_code }}{{ $booking->customer_phone }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-[#6a827f]">Email</p>
                    <p class="font-semibold text-[#0f2422]">{{ $booking->customer_email ?: '-' }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#6a827f]">Cabang</p>
                    <p class="font-semibold text-[#0f2422]">{{ $booking->branch_name ?: '-' }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#6a827f]">Tanggal Booking</p>
                    <p class="font-semibold text-[#0f2422]">{{ $booking->created_at?->format('d M Y H:i') }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#6a827f]">Marketing</p>
                    <p class="font-semibold text-[#0f2422]">{{ $booking->marketing_ref ?: '-' }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-[#0f2422]">Daftar Jamaah</h2>
                    <p class="mt-1 text-xs text-[#6a827f]">Data dan status pembayaran setiap jamaah dalam booking ini.</p>
                </div>

                <span class="rounded-full bg-[#f3f7f6] px-3 py-1 text-xs font-semibold text-[#033835]">
                    {{ $booking_jamaahs->count() }} Jamaah
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-[#f3f7f6] text-xs text-[#4d6b68]">
                        <tr>
                            <th class="rounded-l-lg px-3 py-3">No.</th>
                            <th class="px-3 py-3">Kode Jamaah</th>
                            <th class="px-3 py-3">Nama Jamaah</th>
                            <th class="px-3 py-3">Kategori</th>
                            <th class="px-3 py-3">Jenis Kelamin</th>
                            <th class="px-3 py-3">Tipe Kamar</th>
                            <th class="px-3 py-3">Status Jamaah</th>
                            <th class="rounded-r-lg px-3 py-3">Pembayaran</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#eaf1ef]">
                        @forelse ($booking_jamaahs as $item)
                            @php
                                $jamaah = $item->jamaah;
                                $paymentStatus = $jamaah?->payment_status ?? '-';
                                $customerStatus = $jamaah?->status ?? 'prospek';
                            @endphp

                            <tr>
                                <td class="px-3 py-3">{{ $loop->iteration }}</td>

                                <td class="px-3 py-3 font-semibold text-[#033835]">
                                    {{ $jamaah?->code ?? '-' }}
                                </td>

                                <td class="px-3 py-3 font-semibold text-[#0f2422]">
                                    {{ $jamaah?->name ?? '-' }}
                                </td>

                                <td class="px-3 py-3">{{ $item->type ?? '-' }}</td>

                                <td class="px-3 py-3">
                                    {{ $jamaah?->gender === 'L' ? 'Laki-Laki' : ($jamaah?->gender === 'P' ? 'Perempuan' : '-') }}
                                </td>

                                <td class="px-3 py-3">
                                    {{ $item->room_type ?? $booking->room_type ?? '-' }}
                                </td>

                                <td class="px-3 py-3">
                                    @if ($customerStatus === 'prospek')
                                        <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Prospek</span>
                                    @elseif ($customerStatus === 'jamaah')
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Jamaah</span>
                                    @elseif ($customerStatus === 'alumni')
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">Alumni</span>
                                    @else
                                        <span class="text-xs text-[#6a827f]">{{ ucfirst($customerStatus) }}</span>
                                    @endif
                                </td>

                                <td class="px-3 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $paymentClasses[$paymentStatus] ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ $paymentLabels[$paymentStatus] ?? ucfirst($paymentStatus) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-8 text-center text-[#6a827f]">
                                    Belum ada data jamaah.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($booking->notes)
            <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
                <h2 class="mb-2 font-bold text-[#0f2422]">Catatan</h2>
                <p class="whitespace-pre-line text-sm text-[#4d6b68]">{{ $booking->notes }}</p>
            </div>
        @endif
    </div>

    <div class="space-y-4">
        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <h2 class="mb-3 font-bold text-[#0f2422]">Informasi Paket</h2>

            <p class="font-semibold text-[#0f2422]">
                {{ $booking->product?->title ?? 'Produk tidak tersedia' }}
            </p>

            <p class="mt-1 text-xs text-[#6a827f]">
                {{ $booking->product?->code ?? '-' }}
            </p>

            <div class="mt-4 space-y-2 border-t border-[#eaf1ef] pt-3 text-sm">
                <div class="flex justify-between gap-3">
                    <span class="text-[#6a827f]">Tipe Kamar</span>
                    <strong>{{ $booking->room_type ?? '-' }}</strong>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-[#6a827f]">Jumlah Jamaah</span>
                    <strong>{{ $booking_jamaahs->count() }} pax</strong>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-[#6a827f]">Masih Prospek</span>
                    <strong class="text-amber-700">
                        {{ $booking_jamaahs->filter(fn ($item) => ($item->jamaah?->status ?? 'prospek') === 'prospek')->count() }} orang
                    </strong>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <h2 class="mb-3 font-bold text-[#0f2422]">Informasi Pembayaran</h2>

            <div class="space-y-3 text-sm">
                <div class="flex justify-between gap-3">
                    <span class="text-[#6a827f]">Subtotal</span>
                    <strong>Rp {{ number_format($booking->subtotal, 0, ',', '.') }}</strong>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-[#6a827f]">Diskon</span>
                    <strong>Rp {{ number_format($booking->discount_amount, 0, ',', '.') }}</strong>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-[#6a827f]">Tambahan</span>
                    <strong>Rp {{ number_format($booking->additional_amount, 0, ',', '.') }}</strong>
                </div>

                <div class="flex justify-between gap-3 border-t border-[#eaf1ef] pt-3">
                    <span class="font-semibold">Total</span>
                    <strong class="text-[#033835]">
                        Rp {{ number_format($booking->total_amount, 0, ',', '.') }}
                    </strong>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-[#6a827f]">Sudah Dibayar</span>
                    <strong class="text-emerald-700">
                        Rp {{ number_format($booking->paid_amount, 0, ',', '.') }}
                    </strong>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-[#6a827f]">Sisa Tagihan</span>
                    <strong class="text-amber-700">
                        Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}
                    </strong>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
