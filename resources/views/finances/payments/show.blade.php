@extends('layouts.app')

@section('title', 'Detail Pembayaran')
@section('breadcrumb', 'Keuangan / Pembayaran / Detail')

@section('content')
@php
    $jamaah = $bookingJamaah?->jamaah;
    $product = $booking?->product;

    $statusStyle = match($payment->status) {
        'verified' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'rejected' => 'bg-red-50 text-red-700 border-red-200',
        default => 'bg-amber-50 text-amber-700 border-amber-200',
    };

    $statusLabel = match($payment->status) {
        'verified' => 'Terverifikasi',
        'rejected' => 'Ditolak',
        default => 'Menunggu Verifikasi',
    };

    $typeLabel = match($payment->payment_type) {
        'dp' => 'Down Payment (DP)',
        'cicilan' => 'Cicilan',
        'pelunasan' => 'Pelunasan',
        'refund' => 'Refund',
        default => ucfirst($payment->payment_type),
    };
@endphp

<div class="space-y-6">

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <a href="{{ route('finances.payments.index') }}" class="text-sm font-medium text-[#6a827f] hover:text-[#033835]">
                ← Kembali ke Pembayaran
            </a>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <h1 class="text-xl font-bold text-[#0f2422]">Detail Pembayaran</h1>
                <span class="rounded-full border px-3 py-1 text-xs font-semibold {{ $statusStyle }}">
                    {{ $statusLabel }}
                </span>
            </div>
            <p class="mt-1 text-sm text-[#6a827f]">{{ $payment->code }}</p>
        </div>

        @if($payment->status === 'pending')
            <div class="flex flex-wrap gap-2">
                <form action="{{ route('finances.payments.verify', $payment) }}" method="POST"
                      onsubmit="return confirm('Verifikasi pembayaran ini?')">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                        Verifikasi Pembayaran
                    </button>
                </form>

                <button type="button"
                        onclick="document.getElementById('reject-modal').classList.remove('hidden')"
                        class="rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-600 hover:bg-red-50">
                    Tolak Pembayaran
                </button>
            </div>
        @endif
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-[#6a827f]">Nominal Transaksi</p>
            <p class="mt-2 text-xl font-bold text-[#033835]">
                Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-[#6a827f]">Total Pembayaran Jamaah</p>
            <p class="mt-2 text-xl font-bold text-emerald-600">
                Rp {{ number_format($totalPaid, 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-[#6a827f]">Total Refund Jamaah</p>
            <p class="mt-2 text-xl font-bold text-red-600">
                Rp {{ number_format($totalRefund, 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-[#6a827f]">Total Penerimaan Booking</p>
            <p class="mt-2 text-xl font-bold text-[#033835]">
                Rp {{ number_format($bookingTotalPaid, 0, ',', '.') }}
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

        <div class="space-y-6 xl:col-span-2">

            <div class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
                <div class="mb-5 flex items-center justify-between border-b border-[#edf2f1] pb-4">
                    <div>
                        <h2 class="font-bold text-[#0f2422]">Informasi Transaksi</h2>
                        <p class="mt-1 text-xs text-[#6a827f]">Informasi pembayaran yang dicatat.</p>
                    </div>
                    <span class="rounded-lg bg-[#edf4f2] px-3 py-1.5 text-xs font-semibold text-[#315b55]">
                        {{ $typeLabel }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <p class="text-xs text-[#8a9b98]">Kode Transaksi</p>
                        <p class="mt-1 text-sm font-semibold text-[#243d39]">{{ $payment->code }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-[#8a9b98]">Nomor Referensi</p>
                        <p class="mt-1 text-sm font-semibold text-[#243d39]">{{ $payment->reference_number ?: '-' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-[#8a9b98]">Jenis Pembayaran</p>
                        <p class="mt-1 text-sm font-semibold text-[#243d39]">{{ $typeLabel }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-[#8a9b98]">Tanggal Pembayaran</p>
                        <p class="mt-1 text-sm font-semibold text-[#243d39]">
                            {{ $payment->paid_at?->format('d F Y H:i') ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-[#8a9b98]">Metode Pembayaran</p>
                        <p class="mt-1 text-sm font-semibold text-[#243d39]">{{ $payment->payment_method ?: '-' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-[#8a9b98]">Channel Pembayaran</p>
                        <p class="mt-1 text-sm font-semibold text-[#243d39]">{{ $payment->payment_channel ?: '-' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-[#8a9b98]">Dicatat Oleh</p>
                        <p class="mt-1 text-sm font-semibold text-[#243d39]">{{ $payment->creator?->name ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-[#8a9b98]">Dibuat Pada</p>
                        <p class="mt-1 text-sm font-semibold text-[#243d39]">{{ $payment->created_at?->format('d F Y H:i') ?? '-' }}</p>
                    </div>

                    @if($payment->status !== 'pending')
                        <div>
                            <p class="text-xs text-[#8a9b98]">Diproses Oleh</p>
                            <p class="mt-1 text-sm font-semibold text-[#243d39]">{{ $payment->verifier?->name ?? '-' }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-[#8a9b98]">Waktu Verifikasi / Penolakan</p>
                            <p class="mt-1 text-sm font-semibold text-[#243d39]">{{ $payment->verified_at?->format('d F Y H:i') ?? '-' }}</p>
                        </div>
                    @endif
                </div>

                @if($payment->notes)
                    <div class="mt-5 rounded-lg bg-[#f5f9f8] p-4">
                        <p class="text-xs font-semibold text-[#526c68]">Catatan</p>
                        <p class="mt-2 whitespace-pre-line text-sm text-[#243d39]">{{ $payment->notes }}</p>
                    </div>
                @endif
            </div>

            <div class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
                <div class="mb-5 border-b border-[#edf2f1] pb-4">
                    <h2 class="font-bold text-[#0f2422]">Riwayat Pembayaran Jamaah</h2>
                    <p class="mt-1 text-xs text-[#6a827f]">Seluruh transaksi pembayaran pada jamaah ini.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[650px] text-left text-sm">
                        <thead class="bg-[#f5f9f8] text-xs uppercase text-[#6a827f]">
                            <tr>
                                <th class="px-3 py-3">Tanggal</th>
                                <th class="px-3 py-3">Kode</th>
                                <th class="px-3 py-3">Jenis</th>
                                <th class="px-3 py-3 text-right">Nominal</th>
                                <th class="px-3 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#edf2f1]">
                            @forelse($payments as $item)
                                <tr>
                                    <td class="px-3 py-3 text-xs text-[#526c68]">
                                        {{ $item->paid_at?->format('d/m/Y H:i') ?? '-' }}
                                    </td>
                                    <td class="px-3 py-3">
                                        <a href="{{ route('finances.payments.show', $item) }}"
                                           class="font-semibold text-[#033835] hover:underline">
                                            {{ $item->code }}
                                        </a>
                                    </td>
                                    <td class="px-3 py-3 text-xs text-[#526c68]">
                                        {{ strtoupper($item->payment_type) }}
                                    </td>
                                    <td class="px-3 py-3 text-right font-semibold text-[#243d39]">
                                        Rp {{ number_format((float) $item->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-3 py-3">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                                            {{ $item->status === 'verified' ? 'bg-emerald-50 text-emerald-700' : ($item->status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700') }}">
                                            {{ $item->status === 'verified' ? 'Verified' : ($item->status === 'rejected' ? 'Rejected' : 'Pending') }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3 py-8 text-center text-sm text-[#8a9b98]">
                                        Belum ada riwayat pembayaran.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <div class="space-y-6">

            <div class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
                <h2 class="font-bold text-[#0f2422]">Data Jamaah</h2>

                <div class="mt-4">
                    <p class="text-xs text-[#8a9b98]">Nama Jamaah</p>
                    <p class="mt-1 font-semibold text-[#243d39]">{{ $jamaah?->name ?? '-' }}</p>
                    <p class="mt-1 text-xs text-[#8a9b98]">{{ $jamaah?->code ?? '-' }}</p>
                </div>

                <div class="mt-4 space-y-3 border-t border-[#edf2f1] pt-4">
                    <div>
                        <p class="text-xs text-[#8a9b98]">Nomor HP</p>
                        <p class="mt-1 text-sm font-medium text-[#243d39]">{{ $jamaah?->phone ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#8a9b98]">NIK</p>
                        <p class="mt-1 text-sm font-medium text-[#243d39]">{{ $jamaah?->nik ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#8a9b98]">Jenis Kelamin</p>
                        <p class="mt-1 text-sm font-medium text-[#243d39]">
                            {{ $jamaah?->gender === 'L' ? 'Laki-laki' : ($jamaah?->gender === 'P' ? 'Perempuan' : '-') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
                <h2 class="font-bold text-[#0f2422]">Informasi Booking</h2>

                <div class="mt-4 space-y-4">
                    <div>
                        <p class="text-xs text-[#8a9b98]">Kode Booking</p>
                        <p class="mt-1 text-sm font-semibold text-[#033835]">{{ $booking?->code ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#8a9b98]">Nama Pemesan</p>
                        <p class="mt-1 text-sm font-medium text-[#243d39]">{{ $booking?->customer_name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#8a9b98]">Paket Perjalanan</p>
                        <p class="mt-1 text-sm font-medium text-[#243d39]">{{ $product?->title ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#8a9b98]">Penerimaan Booking</p>
                        <p class="mt-1 text-sm font-bold text-emerald-700">
                            Rp {{ number_format($bookingTotalPaid, 0, ',', '.') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-[#8a9b98]">Sisa Booking</p>
                        <p class="mt-1 text-sm font-bold text-[#033835]">
                            Rp {{ number_format($bookingRemaining, 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-[#dce8e5] bg-white p-5 shadow-sm">
                <h2 class="font-bold text-[#0f2422]">Bukti Pembayaran</h2>

                @if($payment->proof)
                    @php
                        $proofUrl = Storage::disk('public')->url($payment->proof);
                        $extension = strtolower(pathinfo($payment->proof, PATHINFO_EXTENSION));
                    @endphp

                    @if(in_array($extension, ['jpg', 'jpeg', 'png', 'webp']))
                        <a href="{{ $proofUrl }}" target="_blank" rel="noopener noreferrer">
                            <img src="{{ $proofUrl }}" alt="Bukti Pembayaran"
                                 class="mt-4 w-full rounded-lg border border-[#dce8e5] object-cover">
                        </a>
                    @else
                        <a href="{{ $proofUrl }}" target="_blank" rel="noopener noreferrer"
                           class="mt-4 flex items-center gap-3 rounded-lg border border-[#dce8e5] p-4 hover:bg-[#f5f9f8]">
                            <span class="rounded-lg bg-red-50 px-3 py-2 text-sm font-bold text-red-600">PDF</span>
                            <span class="text-sm font-semibold text-[#033835]">Lihat Dokumen Bukti</span>
                        </a>
                    @endif
                @else
                    <div class="mt-4 rounded-lg bg-[#f5f9f8] px-4 py-8 text-center text-sm text-[#8a9b98]">
                        Tidak ada bukti pembayaran.
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>

@if($payment->status === 'pending')
    <div id="reject-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4"
         onclick="if(event.target === this) this.classList.add('hidden')">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h2 class="text-lg font-bold text-[#0f2422]">Tolak Pembayaran</h2>
            <p class="mt-1 text-sm text-[#6a827f]">Berikan alasan penolakan transaksi ini.</p>

            <form action="{{ route('finances.payments.reject', $payment) }}" method="POST" class="mt-5">
                @csrf
                @method('PATCH')

                <label class="mb-2 block text-sm font-semibold text-[#243d39]">
                    Alasan Penolakan <span class="text-red-500">*</span>
                </label>

                <textarea name="notes" rows="4" required
                          placeholder="Tuliskan alasan pembayaran ditolak..."
                          class="w-full rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm outline-none focus:border-red-500"></textarea>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button"
                            onclick="document.getElementById('reject-modal').classList.add('hidden')"
                            class="rounded-lg border border-[#dce8e5] px-4 py-2 text-sm font-semibold text-[#526c68]">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
                        Tolak Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
