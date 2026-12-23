@extends('layouts.app')

@section('title', 'Pengajuan Produk')
@section('breadcrumb', 'Produk / Pengajuan Produk')

@section('content')
    @php
        $statuses = [
            'draft'     => ['Draft', 'Draft', 'bg-slate-100 text-slate-700'],
            'submitted' => ['Menunggu HPP', 'Menunggu HPP', 'bg-amber-50 text-amber-800'],
            'pending'   => ['Menunggu Direktur', 'Menunggu Direktur', 'bg-sky-50 text-sky-800'],
            'revision'  => ['Perlu Revisi', 'Revisi', 'bg-orange-50 text-orange-800'],
            'approved'  => ['Disetujui', 'Disetujui', 'bg-emerald-50 text-emerald-700'],
            'published' => ['Dipublikasikan', 'Dipublikasikan', 'bg-teal-50 text-teal-800'],
            'rejected'  => ['Ditolak', 'Ditolak', 'bg-red-50 text-red-700'],
        ];

        $tabs = ['all' => 'Semua'] + array_map(fn ($s) => $s[1], $statuses);

        $cols = 'lg:grid-cols-[minmax(0,5fr)_minmax(0,3fr)_4.5rem_10rem_10rem]';
        $iconBtn = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#033835]';
    @endphp

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-[#0f2422] sm:text-2xl">Pengajuan Produk</h1>
            <p class="text-sm text-[#58706d]">Kelola pengajuan paket, harga kamar, dan hotel.</p>
        </div>

        <a href="{{ route('products.proposals.create') }}"
           class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#033835] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#054e4a] sm:w-auto">
            <svg class="h-4 w-4 text-[#fff]" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M12 5v14m-7-7h14"/>
            </svg>
            Ajukan Produk
        </a>
    </div>

    @if (session('success'))
        <div role="status" class="mb-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-[#dce8e5] bg-white shadow-sm">
        {{-- Tab status: bisa digeser di layar kecil --}}
        <nav class="flex gap-1 overflow-x-auto border-b border-[#eaf1ef] px-2 pt-1">
            @foreach ($tabs as $key => $label)
                @php $active = ($status === '' && $key === 'all') || $status === $key; @endphp

                <a href="{{ route('products.proposals.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $search ?: null])) }}"
                   @if ($active) aria-current="page" @endif
                   class="flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 px-2.5 py-2 text-xs font-semibold transition {{ $active ? 'border-[#033835] text-[#033835]' : 'border-transparent text-[#6a827f] hover:text-[#0f2422]' }}">
                    {{ $label }}
                    <span class="rounded-full px-1.5 text-[11px] {{ $active ? 'bg-[#033835] text-white' : 'bg-[#f3f7f6] text-[#4d6b68]' }}">{{ $counts[$key] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('products.proposals.index') }}" class="flex gap-2 border-b border-[#eaf1ef] p-2.5">
            @if ($status && $status !== 'all')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif

            <input type="search" name="q" value="{{ $search }}" placeholder="Cari kode, paket, atau maskapai" aria-label="Cari produk"
                   class="min-w-0 flex-1 rounded-lg border border-[#dce8e5] bg-[#f9fcfb] px-3 py-1.5 text-sm focus:border-[#033835] focus:bg-white focus:outline-none sm:max-w-sm">
            <button type="submit" class="rounded-lg border border-[#cadbd7] px-3 py-1.5 text-xs font-semibold text-[#0f2422] hover:bg-[#f3f7f6]">Cari</button>
        </form>

        {{-- Judul kolom: hanya di desktop --}}
        <div class="hidden gap-3 bg-[#f3f7f6] px-4 py-2 text-xs font-semibold text-[#4d6b68] lg:grid {{ $cols }}">
            <span>Kode & Paket</span>
            <span>Penerbangan</span>
            <span>Kuota</span>
            <span>Status</span>
            <span class="text-right">Aksi</span>
        </div>

        <ul class="divide-y divide-[#eaf1ef]">
            @forelse ($products as $item)
                @php
                    $canEdit = in_array($item->status, ['draft', 'revision'], true);
                    [$statusLabel, , $badge] = $statuses[$item->status] ?? [ucfirst($item->status), '', 'bg-slate-100 text-slate-700'];
                @endphp

                <li class="grid grid-cols-2 items-center gap-x-3 gap-y-2 px-4 py-3 hover:bg-[#f9fcfb] {{ $cols }}">
                    <div class="col-span-2 min-w-0 lg:col-span-1">
                        <span class="font-mono text-[11px] text-[#6a827f]">{{ $item->code }}</span>
                        <p class="break-words text-sm font-semibold leading-snug text-[#0f2422]">{{ $item->title }}</p>
                        <p class="text-xs text-[#6a827f]">
                            {{ $item->category }} &bull; {{ $item->duration_days }} hari
                            @if ($item->departure_date)
                                &bull; {{ \Illuminate\Support\Carbon::parse($item->departure_date)->format('d M Y') }}
                            @elseif ($item->departure_month)
                                &bull; {{ $item->departure_month }}
                            @endif
                        </p>
                    </div>

                    <div class="col-span-2 min-w-0 text-xs text-[#4d6b68] lg:col-span-1">
                        <p class="font-medium text-[#0f2422]">
                            {{ $item->airline ?: '-' }}
                            @if ($item->flight_code)
                                <span class="ml-1 font-mono text-[11px] font-normal text-[#6a827f]">{{ $item->flight_code }}</span>
                            @endif
                        </p>
                        <p class="break-words">{{ $item->departure_city ?: '-' }} &rarr; {{ $item->arrival_city ?: '-' }}</p>
                    </div>

                    <div class="text-xs font-semibold text-[#033835]">{{ $item->quota }} pax</div>

                    <div class="justify-self-end lg:justify-self-start">
                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium {{ $badge }}">
                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <div class="col-span-2 flex items-center justify-end gap-1 lg:col-span-1">
                        @if ($canEdit)
                            @if (\Illuminate\Support\Facades\Route::has('products.proposals.submit'))
                                <form method="POST" action="{{ route('products.proposals.submit', $item->id) }}" class="m-0"
                                      onsubmit="return confirm(@js('Ajukan ' . $item->code . ' ke Operasional untuk hitung HPP?'))">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" title="Ajukan ke HPP" aria-label="Ajukan ke HPP" class="{{ $iconBtn }} bg-blue-600 text-white hover:bg-blue-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                    </button>
                                </form>
                            @endif

                            <a href="{{ route('products.proposals.edit', $item->id) }}" title="Edit Produk" aria-label="Edit Produk" class="{{ $iconBtn }} text-[#033835] hover:bg-[#e6efed]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </a>
                        @endif

                        @if (\Illuminate\Support\Facades\Route::has('products.proposals.duplicate'))
                            <form method="POST" action="{{ route('products.proposals.duplicate', $item->id) }}" class="m-0">
                                @csrf
                                <button type="submit" title="Duplikat" aria-label="Duplikat" class="{{ $iconBtn }} text-slate-600 hover:bg-slate-100">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                </button>
                            </form>
                        @endif

                        @if ($canEdit)
                            <form method="POST" action="{{ route('products.proposals.destroy', $item->id) }}" class="m-0"
                                  onsubmit="return confirm(@js('Hapus ' . $item->code . '?'))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Hapus Produk" aria-label="Hapus Produk" class="{{ $iconBtn }} text-red-600 hover:bg-red-50">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        @endif
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-[#6a827f]">
                    @if ($search || ($status && $status !== 'all'))
                        Tidak ada produk yang cocok.
                        <a href="{{ route('products.proposals.index') }}" class="font-semibold text-[#033835] underline">Reset filter</a>
                    @else
                        Belum ada produk. Klik <strong>Ajukan Produk</strong> untuk membuat pengajuan baru.
                    @endif
                </li>
            @endforelse
        </ul>
    </div>

    <div class="mt-3">
        {{ $products->links() }}
    </div>
@endsection
