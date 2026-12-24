
@extends('layouts.app')

@section('title', 'Booking Jamaah')
@section('breadcrumb', 'Penjualan & Jamaah / Booking Jamaah')

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-[#0f2422]">Booking Jamaah</h1>
        <p class="text-sm text-[#6a827f]">Daftar pendaftaran paket dan perkembangan pembayaran jamaah.</p>
    </div>

    <a href="{{ route('customers.bookings.create') }}"
       class="rounded-lg bg-[#033835] px-4 py-2 text-sm font-semibold text-white hover:bg-[#054e4a]">
        + Pendaftaran Baru
    </a>
</div>

@if (session('success'))
    <div class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">
        {{ session('success') }}
    </div>
@endif

<div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
    @foreach ([
        'all' => ['Semua Booking', 'bg-slate-50 text-slate-700'],
        'prospek' => ['Masih Prospek', 'bg-amber-50 text-amber-700'],
        'dp' => ['Sudah DP', 'bg-sky-50 text-sky-700'],
        'lunas' => ['Lunas', 'bg-emerald-50 text-emerald-700'],
    ] as $key => $item)
        <a href="{{ route('customers.bookings.index', ['kategori' => $key]) }}"
           class="rounded-xl border border-[#dce8e5] bg-white p-3 shadow-sm hover:border-[#033835]">
            <p class="text-xs text-[#6a827f]">{{ $item[0] }}</p>
            <p class="mt-1 text-2xl font-bold text-[#0f2422]">
                {{ number_format($counts[$key] ?? 0, 0, ',', '.') }}
            </p>
        </a>
    @endforeach
</div>

<div class="overflow-hidden rounded-xl border border-[#dce8e5] bg-white shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#eaf1ef] p-3">
        <div class="flex flex-wrap gap-2">
            @foreach ([
                'all' => 'Semua',
                'prospek' => 'Prospek',
                'dp' => 'Sudah DP',
                'lunas' => 'Lunas',
            ] as $key => $label)
                <a href="{{ route('customers.bookings.index', array_filter([
                    'kategori' => $key,
                    'q' => request('q'),
                ])) }}"
                   class="rounded-lg px-3 py-2 text-xs font-semibold {{ $kategori === $key ? 'bg-[#033835] text-white' : 'bg-[#f3f7f6] text-[#4d6b68]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('customers.bookings.index') }}" class="flex gap-2">
            <input type="hidden" name="kategori" value="{{ $kategori }}">
            <input type="search"
                   name="q"
                   value="{{ request('q') }}"
                   placeholder="Cari kode, pendaftar, atau paket..."
                   class="w-full rounded-lg border border-[#dce8e5] px-3 py-2 text-sm sm:w-64">

            <button class="rounded-lg bg-[#033835] px-4 py-2 text-sm font-semibold text-white">
                Cari
            </button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[900px] text-left text-sm">
            <thead class="bg-[#f3f7f6] text-xs text-[#4d6b68]">
                <tr>
                    <th class="px-4 py-3">Kode Booking</th>
                    <th class="px-4 py-3">Nama Pendaftar</th>
                    <th class="px-4 py-3">Paket</th>
                    <th class="px-4 py-3 text-center">Jumlah Jamaah</th>
                    <th class="px-4 py-3 text-center">Masih Prospek</th>
                    <th class="px-4 py-3 text-center">Sudah DP</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-[#eaf1ef]">
                @forelse ($bookings as $booking)
                    <tr class="hover:bg-[#f9fcfb]">
                        <td class="px-4 py-3">
                            <p class="font-mono text-xs font-bold text-[#033835]">
                                {{ $booking->code }}
                            </p>
                            <p class="mt-1 text-xs text-[#6a827f]">
                                {{ $booking->created_at?->format('d/m/Y') }}
                            </p>
                        </td>

                        <td class="px-4 py-3">
                            <p class="font-semibold text-[#0f2422]">
                                {{ $booking->customer_name }}
                            </p>
                            <p class="mt-1 text-xs text-[#6a827f]">
                                {{ $booking->phone_country_code }}{{ $booking->customer_phone }}
                            </p>
                        </td>

                        <td class="px-4 py-3">
                            <p class="font-medium text-[#0f2422]">
                                {{ $booking->product?->title ?? '-' }}
                            </p>
                            <p class="mt-1 text-xs text-[#6a827f]">
                                {{ $booking->room_type ?? '-' }}
                            </p>
                        </td>

                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex min-w-10 justify-center rounded-lg bg-[#f3f7f6] px-3 py-1.5 font-bold text-[#033835]">
                                {{ $booking->jamaahs_total_count }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex min-w-10 justify-center rounded-lg bg-amber-50 px-3 py-1.5 font-bold text-amber-700">
                                {{ $booking->jamaahs_prospek_count }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex min-w-10 justify-center rounded-lg bg-sky-50 px-3 py-1.5 font-bold text-sky-700">
                                {{ $booking->jamaahs_dp_count }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('customers.bookings.show', $booking) }}"
                               class="inline-flex items-center rounded-lg border border-[#dce8e5] px-3 py-2 text-xs font-semibold text-[#033835] hover:bg-[#f3f7f6]">
                                Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-sm text-[#6a827f]">
                            Belum ada data booking.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="border-t border-[#eaf1ef] p-3">
        {{ $bookings->links() }}
    </div>
</div>
@endsection
