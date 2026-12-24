@extends('layouts.app')

@section('title', 'Periksa Pembayaran')
@section('breadcrumb', 'Keuangan / Verifikasi Pembayaran / Detail')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-[#0f2422]">Pemeriksaan Pembayaran</h1>
        <p class="mt-1 text-sm text-[#80938f]">Periksa kebenaran transaksi sebelum melakukan verifikasi.</p>
    </div>
    <a href="{{ route('finances.verification.index') }}" class="rounded-lg border border-[#dce8e5] px-4 py-2.5 text-sm font-semibold text-[#033835] hover:bg-[#edf5f3]">Kembali</a>
</div>

@if(session('success'))
    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
@endif

@php
    $jamaah = $bookingJamaah?->jamaah;
    $booking = $bookingJamaah?->booking;
    $types = ['dp' => 'DP', 'cicilan' => 'Angsuran', 'pelunasan' => 'Pelunasan', 'refund' => 'Refund'];
    $isPending = $payment->status === 'pending';
@endphp

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        <div class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs text-[#80938f]">Kode Transaksi</p>
                    <h2 class="mt-1 text-lg font-bold text-[#033835]">{{ $payment->code }}</h2>
                </div>
                @if($payment->status === 'pending')
                    <span class="rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">Menunggu Verifikasi</span>
                @elseif($payment->status === 'verified')
                    <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">Terverifikasi</span>
                @else
                    <span class="rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700">Ditolak</span>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-5 border-t border-[#edf2f0] pt-5 sm:grid-cols-2">
                <div>
                    <p class="text-xs text-[#80938f]">Jenis Pembayaran</p>
                    <p class="mt-1 font-semibold text-[#033835]">{{ $types[$payment->payment_type] ?? ucfirst($payment->payment_type) }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#80938f]">Nominal</p>
                    <p class="mt-1 text-xl font-bold text-[#033835]">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#80938f]">Tanggal Pembayaran</p>
                    <p class="mt-1 font-medium text-[#0f2422]">{{ $payment->paid_at?->format('d F Y H:i') ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#80938f]">Metode Pembayaran</p>
                    <p class="mt-1 font-medium text-[#0f2422]">{{ ucfirst($payment->payment_method ?? '-') }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#80938f]">Channel Pembayaran</p>
                    <p class="mt-1 font-medium text-[#0f2422]">{{ $payment->payment_channel ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#80938f]">Nomor Referensi</p>
                    <p class="mt-1 font-medium text-[#0f2422]">{{ $payment->reference_number ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#80938f]">Dicatat Oleh</p>
                    <p class="mt-1 font-medium text-[#0f2422]">{{ $payment->creator?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#80938f]">Waktu Pencatatan</p>
                    <p class="mt-1 font-medium text-[#0f2422]">{{ $payment->created_at?->format('d F Y H:i') ?? '-' }}</p>
                </div>
            </div>

            @if($payment->notes)
                <div class="mt-5 rounded-lg bg-[#f8fbfa] p-4">
                    <p class="text-xs font-semibold text-[#80938f]">Catatan Pembayaran</p>
                    <p class="mt-2 text-sm text-[#46615d]">{{ $payment->notes }}</p>
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-bold text-[#033835]">Bukti Pembayaran</h2>
            @if($payment->proof)
                @php
                    $proofUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($payment->proof);
                    $extension = strtolower(pathinfo($payment->proof, PATHINFO_EXTENSION));
                @endphp
                @if(in_array($extension, ['jpg', 'jpeg', 'png', 'webp']))
                    <a href="{{ $proofUrl }}" target="_blank" class="block">
                        <img src="{{ $proofUrl }}" alt="Bukti pembayaran" class="max-h-[600px] w-full rounded-xl border border-[#edf2f0] object-contain">
                    </a>
                @else
                    <a href="{{ $proofUrl }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-[#dce8e5] px-4 py-3 text-sm font-semibold text-[#033835] hover:bg-[#edf5f3]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 3h7l5 5v13H7z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5M10 13h6M10 17h6"/>
                        </svg>
                        Lihat Dokumen Bukti Pembayaran
                    </a>
                @endif
            @else
                <div class="rounded-xl border border-dashed border-[#dce8e5] bg-[#f8fbfa] py-12 text-center">
                    <p class="text-sm font-semibold text-[#46615d]">Tidak ada bukti pembayaran</p>
                    <p class="mt-1 text-xs text-[#80938f]">Transaksi ini tidak menyertakan file bukti.</p>
                </div>
            @endif
        </div>

        @if($isPending)
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <form method="POST" action="{{ route('finances.verification.verify', $payment) }}" onsubmit="return confirm('Apakah Anda yakin ingin memverifikasi pembayaran ini?')">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="w-full rounded-lg bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700">
                        Verifikasi Pembayaran
                    </button>
                </form>
                <button type="button" onclick="document.getElementById('rejectModal').classList.remove('hidden')" class="rounded-lg bg-red-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-red-700">
                    Tolak Pembayaran
                </button>
            </div>
        @endif
    </div>

    <div class="space-y-6">
        <div class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-bold text-[#033835]">Data Jamaah</h2>
            <div class="space-y-4">
                <div>
                    <p class="text-xs text-[#80938f]">Nama Jamaah</p>
                    <p class="mt-1 font-semibold text-[#0f2422]">{{ $jamaah?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#80938f]">Kode Jamaah</p>
                    <p class="mt-1 font-medium text-[#0f2422]">{{ $jamaah?->code ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#80938f]">Nomor HP</p>
                    <p class="mt-1 font-medium text-[#0f2422]">{{ $jamaah?->phone ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#80938f]">NIK</p>
                    <p class="mt-1 font-medium text-[#0f2422]">{{ $jamaah?->nik ?? '-' }}</p>
                </div>
            </div>
            @if($jamaah)
                <a href="{{ route('customers.jamaahs.show', $bookingJamaah->id) }}" class="mt-5 inline-flex text-sm font-semibold text-[#04766c] hover:underline">Lihat Detail Jamaah</a>
            @endif
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-bold text-[#033835]">Informasi Booking</h2>
            <div class="space-y-4">
                <div>
                    <p class="text-xs text-[#80938f]">Kode Booking</p>
                    <p class="mt-1 font-semibold text-[#033835]">{{ $booking?->code ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#80938f]">Nama Paket</p>
                    <p class="mt-1 font-medium text-[#0f2422]">{{ $booking?->product?->title ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#80938f]">Total Tagihan Booking</p>
                    <p class="mt-1 font-semibold text-[#033835]">Rp {{ number_format((float) ($booking?->total_amount ?? 0), 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-xs text-[#80938f]">Status Pembayaran Booking</p>
                    <p class="mt-1 font-medium text-[#0f2422]">{{ ucfirst($booking?->payment_status ?? '-') }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-bold text-[#033835]">Riwayat Pembayaran Jamaah</h2>
            <div class="space-y-3">
                @forelse($bookingJamaah?->payments ?? [] as $history)
                    <div class="flex items-center justify-between gap-3 border-b border-[#edf2f0] pb-3 last:border-0 last:pb-0">
                        <div>
                            <p class="text-xs font-semibold text-[#033835]">{{ $types[$history->payment_type] ?? ucfirst($history->payment_type) }}</p>
                            <p class="mt-1 text-xs text-[#80938f]">{{ $history->paid_at?->format('d/m/Y') ?? '-' }}</p>
                            <p class="mt-1 text-xs text-[#80938f]">{{ ucfirst($history->status) }}</p>
                        </div>
                        <p class="text-sm font-semibold text-[#033835]">Rp {{ number_format((float) $history->amount, 0, ',', '.') }}</p>
                    </div>
                @empty
                    <p class="text-sm text-[#80938f]">Belum ada riwayat pembayaran.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@if($isPending)
    <div id="rejectModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" onclick="if(event.target === this) this.classList.add('hidden')">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <div class="mb-4">
                <h2 class="text-lg font-bold text-[#033835]">Tolak Pembayaran</h2>
                <p class="mt-1 text-sm text-[#80938f]">Tuliskan alasan penolakan transaksi ini.</p>
            </div>
            <form method="POST" action="{{ route('finances.verification.reject', $payment) }}">
                @csrf
                @method('PATCH')
                <textarea name="notes" rows="4" required maxlength="2000" placeholder="Contoh: Bukti transfer tidak sesuai dengan nominal pembayaran." class="w-full rounded-lg border border-[#dce8e5] p-3 text-sm outline-none focus:border-[#033835]"></textarea>
                @error('notes')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('rejectModal').classList.add('hidden')" class="rounded-lg border border-[#dce8e5] px-4 py-2 text-sm font-semibold text-[#46615d]">Batal</button>
                    <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Tolak Pembayaran</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
