@extends('layouts.app')

@section('title', 'Catat Pembayaran')
@section('breadcrumb', 'Keuangan / Pembayaran / Catat Pembayaran')

@section('content')
@php
    $titles = [
        'dp' => 'Catat Pembayaran DP',
        'angsuran' => 'Catat Pembayaran Angsuran',
        'refund' => 'Catat Refund',
    ];
@endphp

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-[#0f2422]">{{ $titles[$type] }}</h1>
        <p class="mt-1 text-sm text-[#6a827f]">Lengkapi informasi transaksi pembayaran jamaah.</p>
    </div>

    <a href="{{ route('finances.payments.create', $type) }}"
       class="rounded-lg border border-[#dce8e5] bg-white px-4 py-2 text-sm font-semibold text-[#355b56]">
        Kembali ke Daftar Jamaah
    </a>
</div>

<div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
    <div class="space-y-4 lg:col-span-1">
        <div class="rounded-xl border border-[#dce8e5] bg-white p-5">
            <h2 class="mb-4 font-bold text-[#173d38]">Informasi Jamaah</h2>

            <div class="space-y-3 text-sm">
                <div>
                    <p class="text-xs text-[#819590]">Kode Jamaah</p>
                    <p class="mt-1 font-semibold text-[#173d38]">{{ $bookingJamaah->jamaah?->code }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#819590]">Nama Jamaah</p>
                    <p class="mt-1 font-semibold text-[#173d38]">{{ $bookingJamaah->jamaah?->name }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#819590]">Nomor Telepon</p>
                    <p class="mt-1 font-medium text-[#355b56]">{{ $bookingJamaah->jamaah?->phone ?: '-' }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#819590]">Kode Booking</p>
                    <p class="mt-1 font-medium text-[#355b56]">{{ $bookingJamaah->booking?->code }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#819590]">Paket</p>
                    <p class="mt-1 font-medium text-[#355b56]">{{ $bookingJamaah->booking?->product?->title ?? '-' }}</p>
                </div>

                @if($type === 'refund')
                    <div class="rounded-lg bg-purple-50 p-3">
                        <p class="text-xs text-purple-700">Saldo Refund Tersedia</p>
                        <p class="mt-1 text-lg font-bold text-purple-800">
                            Rp {{ number_format($refundableAmount, 0, ',', '.') }}
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="lg:col-span-2">
        <form action="{{ route('finances.payments.store') }}"
              method="POST"
              enctype="multipart/form-data"
              class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
            @csrf

            <input type="hidden" name="booking_jamaah_id" value="{{ $bookingJamaah->id }}">
            <input type="hidden" name="payment_type" value="{{ $paymentType }}">

            <h2 class="mb-5 font-bold text-[#173d38]">Informasi Transaksi</h2>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold text-[#355b56]">Jenis Pembayaran</label>
                    <input type="text"
                           value="{{ $titles[$type] }}"
                           readonly
                           class="w-full rounded-lg border border-[#dce8e5] bg-[#f5f9f8] px-3 py-2.5 text-sm text-[#355b56]">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold text-[#355b56]">
                        Nominal Pembayaran <span class="text-red-500">*</span>
                    </label>
                    <input type="number"
                           name="amount"
                           min="1"
                           @if($type === 'refund') max="{{ $refundableAmount }}" @endif
                           step="0.01"
                           value="{{ old('amount') }}"
                           required
                           placeholder="Masukkan nominal"
                           class="w-full rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm outline-none focus:border-[#0b6b61] focus:ring-2 focus:ring-[#0b6b61]/10">
                    @error('amount')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#355b56]">Metode Pembayaran</label>
                    <select name="payment_method"
                            class="w-full rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm">
                        <option value="">Pilih metode</option>
                        @foreach(['transfer', 'tunai', 'kartu', 'qris', 'virtual_account'] as $method)
                            <option value="{{ $method }}" @selected(old('payment_method') === $method)>
                                {{ ucwords(str_replace('_', ' ', $method)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#355b56]">Channel Pembayaran</label>
                    <input type="text"
                           name="payment_channel"
                           value="{{ old('payment_channel') }}"
                           placeholder="Contoh: BCA, Mandiri, Kasir"
                           class="w-full rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#355b56]">Nomor Referensi</label>
                    <input type="text"
                           name="reference_number"
                           value="{{ old('reference_number') }}"
                           placeholder="Nomor transaksi"
                           class="w-full rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#355b56]">Tanggal Pembayaran</label>
                    <input type="datetime-local"
                           name="paid_at"
                           value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}"
                           class="w-full rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold text-[#355b56]">Bukti Pembayaran</label>
                    <input type="file"
                           name="proof"
                           accept=".jpg,.jpeg,.png,.pdf"
                           class="w-full rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm">
                    <p class="mt-1 text-xs text-[#819590]">Format JPG, PNG, PDF. Maksimal 5 MB.</p>
                    @error('proof')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold text-[#355b56]">Catatan</label>
                    <textarea name="notes"
                              rows="3"
                              placeholder="Tambahkan catatan transaksi jika diperlukan..."
                              class="w-full rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-[#edf2f1] pt-5">
                <a href="{{ route('finances.payments.create', $type) }}"
                   class="rounded-lg border border-[#dce8e5] px-4 py-2.5 text-sm font-semibold text-[#355b56]">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-lg bg-[#033835] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#07534d]">
                    Simpan Pembayaran
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
