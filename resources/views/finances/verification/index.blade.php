@extends('layouts.app')

@section('title', 'Verifikasi Pembayaran')
@section('breadcrumb', 'Keuangan / Verifikasi Pembayaran')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-[#0f2422]">Verifikasi Pembayaran</h1>
        <p class="mt-1 text-sm text-[#80938f]">Periksa transaksi dan bukti pembayaran jamaah sebelum disetujui.</p>
    </div>
    <a href="{{ route('finances.payments.index') }}" class="rounded-lg border border-[#dce8e5] px-4 py-2.5 text-sm font-semibold text-[#033835] hover:bg-[#edf5f3]">
        Riwayat Pembayaran
    </a>
</div>

@if(session('success'))
    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
@endif

<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
    @foreach([
        ['Menunggu Verifikasi', $summary['total'], 'text-[#033835]'],
        ['Pembayaran DP', $summary['dp'], 'text-blue-700'],
        ['Angsuran', $summary['cicilan'], 'text-indigo-700'],
        ['Refund', $summary['refund'], 'text-red-600'],
        ['Total Nominal Pending', 'Rp '.number_format($summary['amount'], 0, ',', '.'), 'text-[#033835]']
    ] as $card)
        <div class="rounded-xl border border-[#dce8e5] bg-white p-4">
            <p class="text-xs font-medium text-[#80938f]">{{ $card[0] }}</p>
            <p class="mt-2 text-2xl font-bold {{ $card[2] }}">{{ $card[1] }}</p>
        </div>
    @endforeach
</div>

<div class="overflow-hidden rounded-xl border border-[#dce8e5] bg-white shadow-sm">
    <div class="border-b border-[#edf2f0] p-4">
        <form method="GET" action="{{ route('finances.verification.index') }}" class="flex flex-wrap gap-3">
            <div class="relative min-w-[220px] flex-1">
                <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#80938f]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="7"/>
                    <path stroke-linecap="round" d="m16 16 4 4"/>
                </svg>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari transaksi, nama, kode jamaah..." class="w-full rounded-lg border border-[#dce8e5] py-2.5 pl-10 pr-3 text-sm outline-none focus:border-[#033835]">
            </div>
            <button type="submit" class="rounded-lg bg-[#033835] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#05534d]">Cari</button>
            @if($search)
                <a href="{{ route('finances.verification.index') }}" class="rounded-lg border border-[#dce8e5] px-4 py-2.5 text-sm font-semibold text-[#46615d]">Reset</a>
            @endif
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full whitespace-nowrap text-left text-sm">
            <thead class="bg-[#f8fbfa] text-xs uppercase tracking-wide text-[#80938f]">
                <tr>
                    <th class="px-4 py-3">Transaksi</th>
                    <th class="px-4 py-3">Jamaah</th>
                    <th class="px-4 py-3">Paket</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3 text-right">Nominal</th>
                    <th class="px-4 py-3">Tanggal Bayar</th>
                    <th class="px-4 py-3">Pencatat</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf2f0]">
                @forelse($payments as $payment)
                    <tr class="transition hover:bg-[#f8fbfa]">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-[#033835]">{{ $payment->code }}</div>
                            <div class="mt-1 text-xs text-[#80938f]">{{ $payment->reference_number ?: '-' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-[#0f2422]">{{ $payment->bookingJamaah?->jamaah?->name ?? '-' }}</div>
                            <div class="mt-1 text-xs text-[#80938f]">{{ $payment->bookingJamaah?->jamaah?->code ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-[#033835]">{{ $payment->bookingJamaah?->booking?->code ?? '-' }}</div>
                            <div class="mt-1 text-xs text-[#80938f]">{{ $payment->bookingJamaah?->booking?->product?->title ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $types = ['dp' => 'DP', 'cicilan' => 'Angsuran', 'pelunasan' => 'Pelunasan', 'refund' => 'Refund'];
                            @endphp
                            <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">{{ $types[$payment->payment_type] ?? ucfirst($payment->payment_type) }}</span>
                        </td>
                        <td class="px-4 py-3 text-right font-semibold text-[#033835]">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-xs text-[#46615d]">{{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td class="px-4 py-3 text-xs text-[#46615d]">{{ $payment->creator?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('finances.verification.show', $payment) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#dce8e5] px-3 py-2 text-xs font-semibold text-[#033835] hover:bg-[#edf5f3]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                </svg>
                                Periksa
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-12 text-center">
                            <div class="font-semibold text-[#46615d]">Tidak ada pembayaran pending</div>
                            <p class="mt-1 text-xs text-[#80938f]">Semua transaksi sudah diproses atau belum ada transaksi baru.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($payments->hasPages())
        <div class="border-t border-[#edf2f0] p-4">{{ $payments->links() }}</div>
    @endif
</div>
@endsection
