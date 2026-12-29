
@extends('layouts.app')

@section('title', 'Detail Jamaah')
@section('breadcrumb', 'Penjualan & Jamaah / Data Jamaah / Detail')

@section('content')
@php
    $data = $jamaah->jamaah;
    $booking = $jamaah->booking;
    $product = $booking?->product;

    $documentFields = [
    'Nama Lengkap' => $data?->name,
    'NIK' => $data?->nik,
    'Nomor Telepon' => $data?->phone,
    'Email' => $data?->email,
    'Jenis Kelamin' => $data?->gender,
    'Tempat Lahir' => $data?->birth_place,
    'Tanggal Lahir' => $data?->birth_date,
    'Pekerjaan' => $data?->job,
    'Nomor Paspor' => $data?->passport_number,
    'Nama Ayah' => $data?->father_name,
    'Nama Ibu' => $data?->mother_name,
    'Foto KTP' => $data?->picture_ktp,
    'Foto KK' => $data?->picture_kk,
        'Foto Profil' => $data?->picture_profile,
    ];

    $totalFields = count($documentFields);
    $filledFields = collect($documentFields)->filter(fn ($value) => filled($value))->count();
    $missingFields = collect($documentFields)->filter(fn ($value) => !filled($value));
    $completion = $totalFields > 0 ? round(($filledFields / $totalFields) * 100) : 0;

    $documentStatus = $completion >= 100
        ? 'Lengkap'
        : ($completion >= 50 ? 'Hampir Lengkap' : 'Belum Lengkap');
@endphp

<div class="space-y-5">

    {{-- HEADER --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#0f2422]">Detail Jamaah</h1>
            <p class="mt-1 text-sm text-[#6a827f]">
                Informasi lengkap jamaah, booking, paket, dan pembayaran.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('customers.jamaahs.index') }}"
                class="rounded-lg border border-[#dce8e5] bg-white px-4 py-2.5 text-sm font-semibold text-[#46615d] hover:bg-[#f4f8f7]">
                Kembali
            </a>
            <a href="{{ route('customers.jamaahs.documents.edit', $jamaah->id) }}"
                class="rounded-lg bg-[#033835] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#054e4a]">
                {{ $data?->picture_ktp ? 'Edit Dokumen' : 'Lengkapi Dokumen' }}
            </a>
        </div>
    </div>

    {{-- IDENTITAS JAMAAH --}}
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

    {{-- KELENGKAPAN DOKUMEN --}}
    @if($completion >= 100)
        <div class="flex items-center gap-3 rounded-xl border border-emerald-100 bg-emerald-50 p-5 shadow-sm">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/>
                </svg>
            </div>
            <div>
                <h2 class="font-bold text-emerald-800">
                    Dokumen Lengkap
                </h2>
                <p class="mt-1 text-xs text-emerald-700">
                    Seluruh data dan dokumen jamaah sudah lengkap.
                </p>
            </div>
        </div>
    @else
        <div class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#edf5f3] text-[#033835]">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5-3v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2z"/>
                            </svg>
                        </div>
                        <h2 class="font-bold text-[#0f2422]">
                            Kelengkapan Dokumen Jamaah
                        </h2>
                    </div>
                    <p class="mt-2 text-xs text-[#80938f]">
                        Pantau kelengkapan identitas dan dokumen jamaah.
                    </p>
                </div>

                <div class="text-right">
                    <p class="text-3xl font-bold text-[#033835]">
                        {{ $completion }}%
                    </p>
                    <span class="text-xs font-semibold
                        {{ $completion >= 50 ? 'text-amber-600' : 'text-red-500' }}">
                        {{ $documentStatus }}
                    </span>
                </div>
            </div>

            <div class="mt-5 flex items-center justify-between text-xs">
                <span class="font-medium text-[#46615d]">Progress pengisian data</span>
                <span class="font-semibold text-[#033835]">
                    {{ $filledFields }} / {{ $totalFields }} data
                </span>
            </div>

            <div class="mt-2 h-3 overflow-hidden rounded-full bg-[#edf3f1]">
                <div class="h-full rounded-full transition-all duration-500
                    {{ $completion >= 50 ? 'bg-amber-500' : 'bg-red-400' }}"
                    style="width: {{ $completion }}%">
                </div>
            </div>

            <div class="mt-5">
                <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-[#80938f]">
                    Status Kelengkapan
                </p>

                <div class="flex flex-wrap gap-2">
                    @foreach($documentFields as $label => $value)
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-medium
                            {{ filled($value)
                                ? 'border border-emerald-100 bg-emerald-50 text-emerald-700'
                                : 'border border-red-100 bg-red-50 text-red-600' }}">
                            @if(filled($value))
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/>
                                </svg>
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0z"/>
                                </svg>
                            @endif
                            {{ $label }}
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 flex flex-col justify-between gap-3 rounded-lg border border-amber-100 bg-amber-50 p-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-sm font-semibold text-amber-800">
                        Masih ada {{ $missingFields->count() }} data yang belum lengkap
                    </p>
                    <p class="mt-1 text-xs leading-relaxed text-amber-700">
                        {{ $missingFields->keys()->implode(', ') }}
                    </p>
                </div>
            </div>
        </div>
    @endif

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
                'Jenis Kelamin' => ['L' => 'Laki-laki', 'P' => 'Perempuan'][$data?->gender] ?? null,
                'Tempat Lahir' => $data?->birth_place,
                'Tanggal Lahir' => $data?->birth_date?->format('d/m/Y'),
                'Golongan Darah' => $data?->blood_type,
                'Agama' => $data?->religion,
                'Status Perkawinan' => $data?->marital_status,
                'Kewarganegaraan' => $data?->nationality,
                'Berlaku Hingga' => $data?->valid_until,
                'Pekerjaan' => $data?->job,
                'Nomor Telepon' => $data?->phone,
                'Email' => $data?->email,
                'Nomor Paspor' => $data?->passport_number,
                'Nama Ayah' => $data?->father_name,
                'Nama Ibu' => $data?->mother_name,
                'Alamat' => $data?->address,
                'RT/RW' => $data?->rt_rw,
                'Kelurahan / Desa' => $data?->village,
                'Kecamatan' => $data?->district,
                'Kabupaten / Kota' => $data?->city,
                'Provinsi' => $data?->province,
                'Kota Terbit' => $data?->issued_city,
                'Tanggal Terbit' => $data?->issued_date,
                'Kode Wilayah' => $data?->region_code,
                'Status Jamaah' => $data?->status,
                'Status Keberangkatan' => $data?->status_berangkat,
            ] as $label => $value)
                <div>
                    <p class="text-xs text-[#80938f]">{{ $label }}</p>
                    <p class="mt-1 text-sm font-semibold text-[#263d39]">{{ $value ?: '-' }}</p>
                </div>
            @endforeach

            <div class="sm:col-span-2 xl:col-span-3">
                <p class="text-xs text-[#80938f]">Deskripsi / Catatan</p>
                <p class="mt-1 whitespace-pre-line text-sm text-[#263d39]">{{ $data?->desc ?: '-' }}</p>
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
                <p class="mb-2 text-sm font-semibold text-[#263d39]">Foto KK</p>
                @if($data?->picture_kk)
                    <a href="{{ asset('storage/' . $data->picture_kk) }}" target="_blank">
                        <img src="{{ asset('storage/' . $data->picture_kk) }}"
                            alt="Foto KK"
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
                            alt="{{ $product->title ?? 'Produk' }}"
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
                                <p class="text-xs text-[#80938f]">Tipe Kamar</p>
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
