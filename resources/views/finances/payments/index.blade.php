@extends('layouts.app')

@section('title', 'Pembayaran')
@section('breadcrumb', 'Keuangan / Pembayaran')

@section('content')
@php
    $statusLabels = [
        'pending' => 'Menunggu Verifikasi',
        'verified' => 'Terverifikasi',
        'rejected' => 'Ditolak',
    ];

    $typeLabels = [
        'dp' => 'DP',
        'cicilan' => 'Angsuran',
        'pelunasan' => 'Pelunasan',
        'refund' => 'Refund',
    ];

    $statusStyles = [
        'pending' => 'bg-amber-50 text-amber-700',
        'verified' => 'bg-green-50 text-green-700',
        'rejected' => 'bg-red-50 text-red-700',
    ];

    $typeStyles = [
        'dp' => 'bg-blue-50 text-blue-700',
        'cicilan' => 'bg-amber-50 text-amber-700',
        'pelunasan' => 'bg-green-50 text-green-700',
        'refund' => 'bg-purple-50 text-purple-700',
    ];
@endphp

<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#0f2422]">Pembayaran</h1>
            <p class="mt-1 text-sm text-[#6a827f]">
                Kelola transaksi pembayaran jamaah Hasanah One.
            </p>
        </div>

        <button type="button"
                onclick="openPaymentModal()"
                class="inline-flex items-center gap-2 rounded-lg bg-[#033835] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#07534d]">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                 viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            Catat Pembayaran
        </button>
    </div>

    {{-- FLASH MESSAGE --}}
    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    {{-- SUMMARY --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="rounded-lg bg-[#eaf4f1] p-2.5 text-[#033835]">
                    <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <path d="M7 8h10M7 12h10M7 16h5"/>
                    </svg>
                </div>
                <span class="text-xs text-[#819590]">Semua transaksi</span>
            </div>
            <p class="mt-4 text-2xl font-bold text-[#173d38]">{{ number_format($summary['total']) }}</p>
            <p class="mt-1 text-xs text-[#819590]">Total pembayaran</p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="rounded-lg bg-amber-50 p-2.5 text-amber-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </div>
                <span class="text-xs text-amber-600">Pending</span>
            </div>
            <p class="mt-4 text-2xl font-bold text-[#173d38]">{{ number_format($summary['pending']) }}</p>
            <p class="mt-1 text-xs text-[#819590]">Menunggu verifikasi</p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="rounded-lg bg-green-50 p-2.5 text-green-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m8 12 2.5 2.5L16 9"/>
                    </svg>
                </div>
                <span class="text-xs text-green-600">Verified</span>
            </div>
            <p class="mt-4 text-2xl font-bold text-[#173d38]">{{ number_format($summary['verified']) }}</p>
            <p class="mt-1 text-xs text-[#819590]">Terverifikasi</p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="rounded-lg bg-red-50 p-2.5 text-red-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m9 9 6 6m0-6-6 6"/>
                    </svg>
                </div>
                <span class="text-xs text-red-600">Rejected</span>
            </div>
            <p class="mt-4 text-2xl font-bold text-[#173d38]">{{ number_format($summary['rejected']) }}</p>
            <p class="mt-1 text-xs text-[#819590]">Ditolak</p>
        </div>

        <div class="rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm sm:col-span-2 xl:col-span-1">
            <div class="flex items-center justify-between">
                <div class="rounded-lg bg-[#eaf4f1] p-2.5 text-[#033835]">
                    <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="5" width="20" height="14" rx="2"/>
                        <path d="M2 10h20M7 15h3"/>
                    </svg>
                </div>
                <span class="text-xs text-[#819590]">Net diterima</span>
            </div>
            <p class="mt-4 text-xl font-bold text-[#173d38]">
                Rp {{ number_format($summary['total_received'], 0, ',', '.') }}
            </p>
            <p class="mt-1 text-xs text-[#819590]">Setelah dikurangi refund</p>
        </div>
    </div>

    {{-- RIWAYAT PEMBAYARAN --}}
    <div class="overflow-hidden rounded-xl border border-[#dce8e5] bg-white shadow-sm">

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e7efed] px-5 py-4">
            <div>
                <h2 class="font-bold text-[#173d38]">Riwayat Pembayaran</h2>
                <p class="mt-1 text-xs text-[#819590]">
                    Seluruh transaksi pembayaran dan refund jamaah.
                </p>
            </div>

            <span class="rounded-lg bg-[#edf4f2] px-3 py-1.5 text-xs font-semibold text-[#355b56]">
                {{ $payments->total() }} Transaksi
            </span>
        </div>

        {{-- FILTER --}}
        <form action="{{ route('finances.payments.index') }}"
              method="GET"
              class="grid grid-cols-1 gap-3 border-b border-[#edf2f1] bg-[#fafcfb] p-4 md:grid-cols-4">

            <div class="md:col-span-2">
                <label class="mb-1.5 block text-xs font-semibold text-[#56716c]">Cari Transaksi</label>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Kode transaksi, jamaah, NIK, booking..."
                       class="w-full rounded-lg border border-[#dce8e5] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#0b6b61]">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-[#56716c]">Jenis Pembayaran</label>
                <select name="payment_type"
                        class="w-full rounded-lg border border-[#dce8e5] bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua Jenis</option>
                    <option value="dp" @selected($paymentType === 'dp')>DP</option>
                    <option value="cicilan" @selected($paymentType === 'cicilan')>Angsuran</option>
                    <option value="pelunasan" @selected($paymentType === 'pelunasan')>Pelunasan</option>
                    <option value="refund" @selected($paymentType === 'refund')>Refund</option>
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-[#56716c]">Status</label>
                <select name="status"
                        class="w-full rounded-lg border border-[#dce8e5] bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua Status</option>
                    <option value="pending" @selected($status === 'pending')>Menunggu Verifikasi</option>
                    <option value="verified" @selected($status === 'verified')>Terverifikasi</option>
                    <option value="rejected" @selected($status === 'rejected')>Ditolak</option>
                </select>
            </div>

            <div class="flex flex-wrap items-end gap-2 md:col-span-4">
                <button type="submit"
                        class="rounded-lg bg-[#033835] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#07534d]">
                    Terapkan Filter
                </button>
                <a href="{{ route('finances.payments.index') }}"
                   class="rounded-lg border border-[#dce8e5] bg-white px-4 py-2.5 text-sm font-semibold text-[#56716c]">
                    Reset
                </a>
            </div>
        </form>

        {{-- TABLE --}}
        <div class="overflow-x-auto">
            <table class="w-full whitespace-nowrap text-sm">
                <thead class="bg-[#f5f9f8] text-left text-xs font-semibold uppercase tracking-wide text-[#6a827f]">
                    <tr>
                        <th class="px-5 py-3">Transaksi</th>
                        <th class="px-5 py-3">Jamaah</th>
                        <th class="px-5 py-3">Booking / Paket</th>
                        <th class="px-5 py-3">Jenis</th>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3 text-right">Nominal</th>
                        <th class="px-5 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#edf2f1]">
                    @forelse($payments as $payment)
                        @php
                            $bookingJamaah = $payment->bookingJamaah;
                            $jamaah = $bookingJamaah?->jamaah;
                            $booking = $bookingJamaah?->booking;
                            $product = $booking?->product;
                        @endphp

                        <tr class="transition hover:bg-[#fafcfb]">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-[#173d38]">{{ $payment->code }}</p>
                                <p class="mt-1 text-xs text-[#819590]">
                                    {{ $payment->reference_number ?: 'Tanpa nomor referensi' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-semibold text-[#355b56]">{{ $jamaah?->name ?? '-' }}</p>
                                <p class="mt-1 text-xs text-[#819590]">{{ $jamaah?->code ?? '-' }}</p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium text-[#355b56]">{{ $booking?->code ?? '-' }}</p>
                                <p class="mt-1 max-w-[180px] truncate text-xs text-[#819590]">
                                    {{ $product?->title ?? '-' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <span class="{{ $typeStyles[$payment->payment_type] ?? 'bg-gray-100 text-gray-600' }} rounded-full px-2.5 py-1 text-xs font-semibold">
                                    {{ $typeLabels[$payment->payment_type] ?? ucfirst($payment->payment_type) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-[#56716c]">
                                {{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>

                            <td class="px-5 py-4 text-right">
                                <span class="font-bold {{ $payment->payment_type === 'refund' ? 'text-purple-700' : 'text-[#173d38]' }}">
                                    {{ $payment->payment_type === 'refund' ? '-' : '' }}Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-center">
                                <span class="{{ $statusStyles[$payment->status] ?? 'bg-gray-100 text-gray-600' }} rounded-full px-2.5 py-1 text-xs font-semibold">
                                    {{ $statusLabels[$payment->status] ?? ucfirst($payment->status) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('finances.payments.show', $payment) }}"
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
                            <td colspan="8" class="px-5 py-14 text-center">
                                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-[#edf4f2] text-[#73918b]">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                         viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                         stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                                        <path d="M7 8h10M7 12h10M7 16h5"/>
                                    </svg>
                                </div>
                                <p class="font-semibold text-[#355b56]">Belum ada transaksi pembayaran</p>
                                <p class="mt-1 text-xs text-[#819590]">
                                    Transaksi pembayaran yang dicatat akan muncul di sini.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#edf2f1] px-5 py-4">
                <p class="text-xs text-[#819590]">
                    Menampilkan {{ $payments->firstItem() ?? 0 }}
                    sampai {{ $payments->lastItem() ?? 0 }}
                    dari {{ $payments->total() }} transaksi
                </p>
                {{ $payments->links() }}
            </div>
        @endif
    </div>
</div>

{{-- MODAL PILIH JENIS PEMBAYARAN --}}
<div id="paymentModal"
     class="fixed inset-0 z-[100] hidden items-center justify-center bg-[#102c29]/50 p-4 backdrop-blur-sm"
     onclick="if(event.target === this) closePaymentModal()">

    <div id="paymentModalContent"
         class="w-full max-w-lg scale-95 rounded-2xl bg-white p-6 opacity-0 shadow-2xl transition duration-200">

        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-lg font-bold text-[#173d38]">Pilih Jenis Pembayaran</h2>
                <p class="mt-1 text-sm text-[#819590]">
                    Pilih fitur pembayaran yang ingin dilakukan.
                </p>
            </div>

            <button type="button"
                    onclick="closePaymentModal()"
                    class="rounded-lg p-2 text-[#819590] transition hover:bg-[#f1f5f4] hover:text-[#173d38]">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                     viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round">
                    <path d="m18 6-12 12M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="mt-6 space-y-3">

            {{-- DP --}}
            <a href="{{ route('finances.payments.create', ['type' => 'dp']) }}"
               class="group flex items-center gap-4 rounded-xl border border-[#dce8e5] p-4 transition hover:border-blue-300 hover:bg-blue-50/50">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="25" height="25"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="5" width="20" height="14" rx="2"/>
                        <path d="M2 10h20M7 15h3"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-[#173d38]">Pembayaran DP</p>
                    <p class="mt-1 text-xs text-[#819590]">
                        Catat uang muka jamaah yang belum membayar DP.
                    </p>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19"
                     viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                     class="shrink-0 text-[#9aadaa] transition group-hover:translate-x-1 group-hover:text-blue-600">
                    <path d="M5 12h14m-7-7 7 7-7 7"/>
                </svg>
            </a>

            {{-- ANGSURAN --}}
            <a href="{{ route('finances.payments.create', ['type' => 'angsuran']) }}"
               class="group flex items-center gap-4 rounded-xl border border-[#dce8e5] p-4 transition hover:border-amber-300 hover:bg-amber-50/50">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="25" height="25"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 7h18M5 7l1 13h12l1-13"/>
                        <path d="M9 11v5m6-5v5M8 4h8"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-[#173d38]">Pembayaran Angsuran</p>
                    <p class="mt-1 text-xs text-[#819590]">
                        Catat pembayaran lanjutan jamaah yang sudah DP.
                    </p>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19"
                     viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                     class="shrink-0 text-[#9aadaa] transition group-hover:translate-x-1 group-hover:text-amber-600">
                    <path d="M5 12h14m-7-7 7 7-7 7"/>
                </svg>
            </a>

            {{-- REFUND --}}
            <a href="{{ route('finances.payments.create', ['type' => 'refund']) }}"
               class="group flex items-center gap-4 rounded-xl border border-[#dce8e5] p-4 transition hover:border-purple-300 hover:bg-purple-50/50">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-purple-50 text-purple-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="25" height="25"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
                        <path d="M3 3v5h5m4-1v5l3 2"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-[#173d38]">Refund</p>
                    <p class="mt-1 text-xs text-[#819590]">
                        Catat pengembalian dana pembayaran jamaah.
                    </p>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19"
                     viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                     class="shrink-0 text-[#9aadaa] transition group-hover:translate-x-1 group-hover:text-purple-600">
                    <path d="M5 12h14m-7-7 7 7-7 7"/>
                </svg>
            </a>

        </div>

        <div class="mt-6 border-t border-[#edf2f1] pt-4">
            <button type="button"
                    onclick="closePaymentModal()"
                    class="w-full rounded-lg border border-[#dce8e5] px-4 py-2.5 text-sm font-semibold text-[#56716c] transition hover:bg-[#f5f9f8]">
                Batal
            </button>
        </div>
    </div>
</div>

<script>
    function openPaymentModal() {
        const modal = document.getElementById('paymentModal');
        const content = document.getElementById('paymentModalContent');

        modal.classList.remove('hidden');
        modal.classList.add('flex');

        requestAnimationFrame(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        });

        document.body.classList.add('overflow-hidden');
    }

    function closePaymentModal() {
        const modal = document.getElementById('paymentModal');
        const content = document.getElementById('paymentModalContent');

        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');

        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }, 200);
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closePaymentModal();
        }
    });
</script>
@endsection
