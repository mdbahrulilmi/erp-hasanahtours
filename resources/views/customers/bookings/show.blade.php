
@extends('layouts.app')

@section('title', 'Detail Booking')
@section('breadcrumb', 'Penjualan & Jamaah / Booking / Detail')

@section('content')
@php
    $paidAmount = (float) $booking->paid_amount;
    $totalAmount = (float) $booking->total_amount;

    $paymentLabel = $paidAmount <= 0
        ? 'Belum Bayar'
        : ($paidAmount < $totalAmount ? 'Sudah DP' : 'Lunas');

    $paymentClass = $paidAmount <= 0
        ? 'bg-amber-50 text-amber-700'
        : ($paidAmount < $totalAmount
            ? 'bg-sky-50 text-sky-700'
            : 'bg-emerald-50 text-emerald-700');

    $isCustomer = $paidAmount > 0;

    $customerLabel = $isCustomer
        ? 'Sudah Jadi Jamaah'
        : 'Masih Prospek';

    $customerClass = $isCustomer
        ? 'bg-emerald-50 text-emerald-700'
        : 'bg-amber-50 text-amber-700';

    $booking_jamaahs = $booking->jamaahs ?? collect();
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

<div class="mb-4 flex flex-wrap gap-2">
    <span class="inline-flex rounded-full px-3 py-1.5 text-xs font-bold {{ $customerClass }}">
        {{ $customerLabel }}
    </span>

    <span class="inline-flex rounded-full px-3 py-1.5 text-xs font-bold {{ $paymentClass }}">
        {{ $paymentLabel }}
    </span>
</div>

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
                    <p class="font-semibold text-[#0f2422]">
                        {{ $booking->created_at?->format('d M Y H:i') }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-[#6a827f]">Marketing</p>
                    <p class="font-semibold text-[#0f2422]">{{ $booking->marketing_ref ?: '-' }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#6a827f]">Status Jamaah</p>
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $customerClass }}">
                        {{ $customerLabel }}
                    </span>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-[#0f2422]">Daftar Jamaah</h2>
                    <p class="mt-1 text-xs text-[#6a827f]">Data jamaah yang terdaftar dalam booking ini.</p>
                </div>

                <span class="rounded-full bg-[#f3f7f6] px-3 py-1 text-xs font-semibold text-[#033835]">
                    {{ $booking_jamaahs->count() }} Jamaah
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[650px] text-left text-sm">
                    <thead class="bg-[#f3f7f6] text-xs text-[#4d6b68]">
                        <tr>
                            <th class="rounded-l-lg px-3 py-3">No.</th>
                            <th class="px-3 py-3">Kode Jamaah</th>
                            <th class="px-3 py-3">Nama Jamaah</th>
                            <th class="px-3 py-3">Kategori</th>
                            <th class="px-3 py-3">Jenis Kelamin</th>
                            <th class="rounded-r-lg px-3 py-3">Tipe Kamar</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#eaf1ef]">
                        @forelse ($booking_jamaahs as $jamaah)
                            <tr>
                                <td class="px-3 py-3">{{ $loop->iteration }}</td>

                                <td class="px-3 py-3 font-semibold text-[#033835]">
                                    {{ $jamaah->jamaah->code }}
                                </td>

                                <td class="px-3 py-3 font-semibold text-[#0f2422]">
                                    {{ $jamaah->jamaah->name }}
                                </td>

                                <td class="px-3 py-3">
                                    {{ $jamaah->type }}
                                </td>

                                <td class="px-3 py-3">
                                    {{ $jamaah->jamaah->gender === 'L' ? 'Laki-Laki' : ($jamaah->gender === 'P' ? 'Perempuan' : '-') }}
                                </td>

                                <td class="px-3 py-3">
                                    {{ $jamaah->room_type ?? $booking->room_type ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-8 text-center text-[#6a827f]">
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
                    <strong>{{ $booking->room_type }}</strong>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-[#6a827f]">Jumlah Jamaah</span>
                    <strong>{{ $booking_jamaahs->count() }} pax</strong>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-[#6a827f]">Status Jamaah</span>
                    <strong class="{{ $isCustomer ? 'text-emerald-700' : 'text-amber-700' }}">
                        {{ $isCustomer ? 'Jamaah' : 'Prospek' }}
                    </strong>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <h2 class="mb-3 font-bold text-[#0f2422]">Informasi Pembayaran</h2>

            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $paymentClass }}">
                {{ $paymentLabel }}
            </span>

            <div class="mt-4 space-y-3 text-sm">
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
