
@extends('layouts.app')

@section('title', 'Detail Jamaah')
@section('breadcrumb', 'Penjualan & Jamaah / Data Jamaah / Detail')

@section('content')
@php
    $data = $jamaah->jamaah;
    $booking = $jamaah->booking;
    $product = $booking?->product;
@endphp

<div class="space-y-5">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#0f2422]">Detail Jamaah</h1>
            <p class="mt-1 text-sm text-[#6a827f]">
                Informasi lengkap jamaah, booking, paket, dan pembayaran.
            </p>
        </div>

        <a href="{{ route('customers.jamaahs.index') }}"
            class="rounded-lg border border-[#dce8e5] bg-white px-4 py-2.5 text-sm font-semibold text-[#46615d] hover:bg-[#f4f8f7]">
            Kembali
        </a>
    </div>

    {{-- HEADER --}}
    <div class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center gap-4">
            <div class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-full bg-[#edf5f3] text-xl font-bold text-[#033835]">
                @if($data?->picture_profile)
                    <img src="{{ asset('storage/' . $data->picture_profile) }}"
                        alt="{{ $data->name }}"
                        class="h-full w-full object-cover">
                @else
                    {{ strtoupper(substr($data?->name ?? 'J', 0, 1)) }}
                @endif
            </div>

            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-bold text-[#0f2422]">
                    {{ $data?->name ?? '-' }}
                </h2>
                <p class="mt-1 text-sm text-[#6a827f]">
                    {{ $data?->code ?? '-' }}
                </p>
                <p class="mt-1 text-xs text-[#80938f]">
                    Booking {{ $booking?->code ?? '-' }}
                </p>
            </div>

            @if($paymentStatus === 'lunas')
                <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                    Lunas
                </span>
            @elseif($paymentStatus === 'dp')
                <span class="rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700">
                    Angsuran
                </span>
            @else
                <span class="rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">
                    Prospek
                </span>
            @endif
        </div>
    </div>

    {{-- RINGKASAN PEMBAYARAN --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-sm text-[#6a827f]">Total Tagihan</p>
            <p class="mt-2 text-xl font-bold text-[#033835]">
                Rp {{ number_format($totalTagihan, 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-sm text-[#6a827f]">Total Pembayaran</p>
            <p class="mt-2 text-xl font-bold text-emerald-600">
                Rp {{ number_format($totalPembayaran, 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-sm text-[#6a827f]">Total Refund</p>
            <p class="mt-2 text-xl font-bold text-red-600">
                Rp {{ number_format($totalRefund, 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-sm text-[#6a827f]">Sisa Tagihan</p>
            <p class="mt-2 text-xl font-bold text-amber-600">
                Rp {{ number_format($sisaTagihan, 0, ',', '.') }}
            </p>
        </div>

    </div>

    {{-- DATA JAMAAH --}}
    <div class="rounded-xl border border-[#dce8e5] bg-white shadow-sm">
        <div class="border-b border-[#e8efed] px-5 py-4">
            <h2 class="font-bold text-[#0f2422]">Data Lengkap Jamaah</h2>
            <p class="mt-1 text-xs text-[#80938f]">
                Informasi identitas dan kontak jamaah.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-x-8 gap-y-5 p-5 sm:grid-cols-2 xl:grid-cols-3">

            @foreach([
                'Kode Jamaah' => $data?->code,
                'Nama Lengkap' => $data?->name,
                'NIK' => $data?->nik,
                'Nomor Telepon' => $data?->phone,
                'Email' => $data?->email,
                'Jenis Kelamin' => $data?->gender,
                'Tempat Lahir' => $data?->birth_place,
                'Tanggal Lahir' => $data?->birth_date,
                'Pekerjaan' => $data?->job,
                'Nomor Paspor' => $data?->passport_number,
                'Hubungan' => $data?->relationship,
                'Status Jamaah' => $data?->status,
                'Status Keberangkatan' => $data?->status_berangkat,
            ] as $label => $value)
                <div>
                    <p class="text-xs text-[#80938f]">{{ $label }}</p>
                    <p class="mt-1 text-sm font-semibold text-[#263d39]">
                        {{ $value ?: '-' }}
                    </p>
                </div>
            @endforeach

            <div class="sm:col-span-2 xl:col-span-3">
                <p class="text-xs text-[#80938f]">Deskripsi / Catatan</p>
                <p class="mt-1 whitespace-pre-line text-sm text-[#263d39]">
                    {{ $data?->description ?: '-' }}
                </p>
            </div>
        </div>
    </div>

    {{-- DOKUMEN --}}
    <div class="rounded-xl border border-[#dce8e5] bg-white shadow-sm">
        <div class="border-b border-[#e8efed] px-5 py-4">
            <h2 class="font-bold text-[#0f2422]">Dokumen Jamaah</h2>
            <p class="mt-1 text-xs text-[#80938f]">
                Dokumen identitas yang tersimpan.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">

            <div>
                <p class="mb-2 text-sm font-semibold text-[#263d39]">Foto KTP</p>

                @if($data?->picture_ktp)
                    <a href="{{ asset('storage/' . $data->picture_ktp) }}" target="_blank">
                        <img src="{{ asset('storage/' . $data->picture_ktp) }}"
                            alt="Foto KTP"
                            class="max-h-64 w-full rounded-lg border border-[#dce8e5] object-contain">
                    </a>
                @else
                    <div class="flex h-40 items-center justify-center rounded-lg border border-dashed border-[#dce8e5] text-sm text-[#80938f]">
                        Foto KTP belum tersedia
                    </div>
                @endif
            </div>

            <div>
                <p class="mb-2 text-sm font-semibold text-[#263d39]">Foto Profil</p>

                @if($data?->picture_profile)
                    <a href="{{ asset('storage/' . $data->picture_profile) }}" target="_blank">
                        <img src="{{ asset('storage/' . $data->picture_profile) }}"
                            alt="Foto Profil"
                            class="max-h-64 w-full rounded-lg border border-[#dce8e5] object-contain">
                    </a>
                @else
                    <div class="flex h-40 items-center justify-center rounded-lg border border-dashed border-[#dce8e5] text-sm text-[#80938f]">
                        Foto profil belum tersedia
                    </div>
                @endif
            </div>

        </div>
    </div>

    {{-- INFORMASI BOOKING --}}
    <div class="rounded-xl border border-[#dce8e5] bg-white shadow-sm">
        <div class="border-b border-[#e8efed] px-5 py-4">
            <h2 class="font-bold text-[#0f2422]">Informasi Booking</h2>
            <p class="mt-1 text-xs text-[#80938f]">
                Informasi transaksi pendaftaran jamaah.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-x-8 gap-y-5 p-5 sm:grid-cols-2 xl:grid-cols-3">

            @foreach([
                'Kode Booking' => $booking?->code,
                'Nama Pendaftar' => $booking?->customer_name,
                'Nomor Telepon Pendaftar' => $booking?->customer_phone,
                'Cabang' => $booking?->branch_name,
                'Jenis Jamaah' => $jamaah->type,
                'Status Jamaah dalam Booking' => $jamaah->status,
                'Tipe Kamar' => $booking?->room_type,
                'Jumlah Jamaah Booking' => $booking?->pax,
                'Tanggal Booking' => $booking?->created_at?->format('d/m/Y H:i'),
            ] as $label => $value)
                <div>
                    <p class="text-xs text-[#80938f]">{{ $label }}</p>
                    <p class="mt-1 text-sm font-semibold text-[#263d39]">
                        {{ $value ?: '-' }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- DETAIL PAKET --}}
    <div class="rounded-xl border border-[#dce8e5] bg-white shadow-sm">
        <div class="border-b border-[#e8efed] px-5 py-4">
            <h2 class="font-bold text-[#0f2422]">Detail Paket</h2>
            <p class="mt-1 text-xs text-[#80938f]">
                Informasi produk perjalanan yang dipilih.
            </p>
        </div>

        <div class="p-5">
            @if($product)
                <div class="flex flex-col gap-4 sm:flex-row">
                    @if($product->image ?? false)
                        <img src="{{ asset('storage/' . $product->image) }}"
                            alt="{{ $product->name }}"
                            class="h-36 w-full rounded-lg object-cover sm:w-52">
                    @endif

                    <div class="flex-1">
                        <h3 class="text-lg font-bold text-[#033835]">
                            {{ $product->name ?? $product->title ?? '-' }}
                        </h3>

                        <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <p class="text-xs text-[#80938f]">Kode Produk</p>
                                <p class="mt-1 text-sm font-semibold text-[#263d39]">
                                    {{ $product->code ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-[#80938f]">Kategori</p>
                                <p class="mt-1 text-sm font-semibold text-[#263d39]">
                                    {{ $product->category ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-[#80938f]">Durasi</p>
                                <p class="mt-1 text-sm font-semibold text-[#263d39]">
                                    {{ $product->duration ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-[#80938f]">Harga Tipe Kamar</p>
                                <p class="mt-1 text-sm font-semibold text-[#263d39]">
                                    {{ $booking?->room_type ?? '-' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <p class="text-sm text-[#80938f]">
                    Informasi paket tidak tersedia.
                </p>
            @endif
        </div>
    </div>

    {{-- RIWAYAT PEMBAYARAN --}}
    <div class="overflow-hidden rounded-xl border border-[#dce8e5] bg-white shadow-sm">

        <div class="border-b border-[#e8efed] px-5 py-4">
            <h2 class="font-bold text-[#0f2422]">Riwayat Pembayaran</h2>
            <p class="mt-1 text-xs text-[#80938f]">
                Seluruh transaksi pembayaran milik jamaah ini.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[950px] text-left text-sm">
                <thead class="bg-[#f6f9f8] text-xs uppercase tracking-wide text-[#6a827f]">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Kode Transaksi</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Metode</th>
                        <th class="px-4 py-3">Nominal</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Verifikator</th>
                        <th class="px-4 py-3">Bukti</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#edf2f0]">
                    @forelse($payments as $payment)
                        <tr class="hover:bg-[#f8fbfa]">
                            <td class="px-4 py-3 text-[#46615d]">
                                {{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>

                            <td class="px-4 py-3 font-semibold text-[#033835]">
                                {{ $payment->code }}
                            </td>

                            <td class="px-4 py-3 capitalize text-[#46615d]">
                                {{ $payment->payment_type }}
                            </td>

                            <td class="px-4 py-3 text-[#46615d]">
                                {{ $payment->payment_method ?? '-' }}
                                @if($payment->payment_channel)
                                    <div class="mt-1 text-xs text-[#80938f]">
                                        {{ $payment->payment_channel }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-4 py-3 font-semibold text-[#0f2422]">
                                Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
                            </td>

                            <td class="px-4 py-3">
                                @if($payment->status === 'verified')
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                        Terverifikasi
                                    </span>
                                @elseif($payment->status === 'rejected')
                                    <span class="rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">
                                        Ditolak
                                    </span>
                                @else
                                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                        Pending
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-[#46615d]">
                                {{ $payment->verifier?->name ?? '-' }}
                            </td>

                            <td class="px-4 py-3">
                                @if($payment->proof)
                                    <a href="{{ asset('storage/' . $payment->proof) }}"
                                        target="_blank"
                                        class="font-semibold text-[#08766d] hover:underline">
                                        Lihat Bukti
                                    </a>
                                @else
                                    <span class="text-xs text-[#80938f]">Tidak ada</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-sm text-[#80938f]">
                                Belum ada riwayat pembayaran.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-[#e8efed] p-4">
            <div class="flex flex-wrap justify-between gap-2 text-sm">
                <span class="text-[#6a827f]">Total pembayaran terverifikasi</span>
                <span class="font-bold text-emerald-700">
                    Rp {{ number_format($totalPembayaran, 0, ',', '.') }}
                </span>
            </div>

            <div class="mt-2 flex flex-wrap justify-between gap-2 text-sm">
                <span class="text-[#6a827f]">Total refund terverifikasi</span>
                <span class="font-bold text-red-600">
                    Rp {{ number_format($totalRefund, 0, ',', '.') }}
                </span>
            </div>

            <div class="mt-2 flex flex-wrap justify-between gap-2 border-t border-[#e8efed] pt-3 text-sm">
                <span class="font-semibold text-[#263d39]">Total pembayaran bersih</span>
                <span class="text-base font-bold text-[#033835]">
                    Rp {{ number_format($totalPaid, 0, ',', '.') }}
                </span>
            </div>
        </div>
    </div>

    {{-- CATATAN BOOKING --}}
    @if($booking?->notes)
        <div class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
            <h2 class="font-bold text-[#0f2422]">Catatan Booking</h2>
            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-[#46615d]">
                {{ $booking->notes }}
            </p>
        </div>
    @endif

</div>
@endsection
