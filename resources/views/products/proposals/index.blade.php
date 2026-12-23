@extends('layouts.app')

@section('title', 'Pengajuan Produk')
@section('breadcrumb', 'Produk & Keberangkatan / Pengajuan Produk')

@section('content')
    @php
        $badgeMap = [
            'draft' => 'bg-slate-100 text-slate-700 border-slate-200',
            'submitted' => 'bg-amber-50 text-amber-800 border-amber-200',
            'pending' => 'bg-sky-50 text-sky-800 border-sky-200',
            'revision' => 'bg-orange-50 text-orange-800 border-orange-200',
            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'rejected' => 'bg-red-50 text-red-700 border-red-200',
            'published' => 'bg-teal-50 text-teal-800 border-teal-200',
        ];

        $statusLabels = [
            'draft' => 'Draft',
            'submitted' => 'Menunggu HPP',
            'pending' => 'Menunggu Direktur',
            'revision' => 'Perlu Revisi',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'published' => 'Dipublikasikan',
        ];

        $tabs = [
            'all' => 'Semua',
            'draft' => 'Draft',
            'submitted' => 'Menunggu HPP',
            'pending' => 'Menunggu Direktur',
            'revision' => 'Revisi',
            'approved' => 'Disetujui',
            'published' => 'Dipublikasikan',
            'rejected' => 'Ditolak',
        ];
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-[#0f2422] tracking-tight">Pengajuan Produk</h1>
            <p class="text-sm text-[#58706d] mt-0.5">Kelola pengajuan paket, harga kamar, dan hotel.</p>
        </div>

        <a href="{{ route('products.proposals.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#033835] text-white text-sm font-medium hover:bg-[#054e4a] shadow-xs">
            <svg class="w-4 h-4 text-[#f59e0b]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Ajukan Produk
        </a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex flex-wrap gap-1.5">
            @foreach ($tabs as $key => $label)
                @php
                    $activeTab = ($status === '' && $key === 'all') || $status === $key;
                @endphp

                <a href="{{ route('products.proposals.index', array_filter([
                    'status' => $key === 'all' ? null : $key,
                    'q' => $search ?: null,
                ])) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ $activeTab ? 'bg-[#033835] text-white border-[#033835]' : 'bg-white text-[#4d6b68] border-[#dce8e5] hover:bg-[#f3f7f6]' }}">
                    {{ $label }}
                    <span class="ml-1 opacity-75">({{ $counts[$key] ?? 0 }})</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('products.proposals.index') }}" class="flex flex-wrap items-center gap-2">
            @if ($status && $status !== 'all')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif

            <input name="q" value="{{ $search }}" placeholder="Cari kode / paket / maskapai..."
                   class="rounded-lg border border-[#cadbd7] bg-white px-3 py-1.5 text-sm focus:outline-none focus:border-[#033835]">

            <button type="submit" class="px-3 py-1.5 rounded-lg border border-[#cadbd7] bg-[#f3f7f6] text-xs font-medium text-[#0f2422] hover:bg-[#e6efed]">
                Filter
            </button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-[#dce8e5] overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#f3f7f6] text-[#4d6b68] text-xs uppercase border-b border-[#dce8e5]">
                <tr>
                    <th class="px-4 py-3">Kode & Paket</th>
                    <th class="px-4 py-3">Penerbangan</th>
                    <th class="px-4 py-3">Kuota</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-[#eaf1ef]">
                @forelse ($products as $item)
                    <tr class="hover:bg-[#f9fcfb] align-top">
                        <td class="px-4 py-3 w-128 min-w-64 max-w-128" >
                            <span class="font-mono text-[11px] text-[#033835]">{{ $item->code }}</span>
                            <p class="font-semibold text-[#0f2422] break-words">
                                {{ $item->title }}
                            </p>
                            <p class="text-xs text-[#6a827f] break-words">
                                {{ $item->category }} &bull; {{ $item->duration_days }} hari

                                @if ($item->departure_date)
                                    &bull; {{ \Illuminate\Support\Carbon::parse($item->departure_date)->format('d M Y') }}
                                @elseif ($item->departure_month)
                                    &bull; {{ $item->departure_month }}
                                @endif
                            </p>
                        </td>

                        <td class="px-4 py-3 text-xs text-[#4d6b68] whitespace-nowrap">
                            <p class="font-medium text-[#0f2422]">{{ $item->airline ?: '-' }}</p>
                            <p>{{ $item->departure_city ?: '-' }} &rarr; {{ $item->arrival_city ?: '-' }}</p>

                            @if ($item->flight_code)
                                <p class="font-mono text-[11px] text-[#6a827f]">{{ $item->flight_code }}</p>
                            @endif
                        </td>

                        <td class="px-4 py-3 text-xs whitespace-nowrap">
                            <span class="font-semibold text-[#033835]">{{ $item->quota }} pax</span>
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2.5 py-0.5 rounded-full border text-xs font-medium {{ $badgeMap[$item->status] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                {{ $statusLabels[$item->status] ?? ucfirst($item->status) }}
                            </span>
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap">
                            @php
                                $btn = 'inline-flex items-center justify-center rounded-lg px-3 py-1.5 text-xs font-semibold shadow-sm cursor-pointer';
                                $canMarketingEdit = in_array($item->status, ['draft', 'revision'], true);
                            @endphp

                            <div class="flex items-center justify-end gap-2">
                            @if ($canMarketingEdit)
                                @if (\Illuminate\Support\Facades\Route::has('products.proposals.submit'))
                                    <form method="POST"
                                        action="{{ route('products.proposals.submit', $item->id) }}"
                                        class="m-0"
                                        onsubmit="return confirm(@js('Ajukan ' . $item->code . ' ke Operasional untuk hitung HPP?'))">
                                        @csrf
                                        @method('PATCH')

                                        <button type="submit"
                                                title="Ajukan ke HPP"
                                                aria-label="Ajukan ke HPP"
                                                class="inline-flex items-center justify-center shrink-0 rounded-lg p-2 bg-amber-600 text-white hover:bg-amber-700 shadow-sm transition cursor-pointer">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                            </svg>
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route('products.proposals.edit', $item->id) }}"
                                title="Edit Produk"
                                aria-label="Edit Produk"
                                class="inline-flex items-center justify-center shrink-0 rounded-lg p-2 bg-[#033835] text-white hover:bg-[#054e4a] shadow-sm transition cursor-pointer">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>
                            @endif

                            @if (\Illuminate\Support\Facades\Route::has('products.proposals.duplicate'))
                                <form method="POST" action="{{ route('products.proposals.duplicate', $item->id) }}" class="m-0">
                                    @csrf
                                    <button type="submit"
                                            title="Duplikat"
                                            aria-label="Duplikat"
                                            class="inline-flex items-center justify-center shrink-0 rounded-lg p-2 bg-slate-600 text-white hover:bg-slate-700 shadow-sm transition cursor-pointer">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                        </svg>
                                    </button>
                                </form>
                            @endif

                            @if ($canMarketingEdit)
                                <form method="POST"
                                    action="{{ route('products.proposals.destroy', $item->id) }}"
                                    class="m-0"
                                    onsubmit="return confirm(@js('Hapus ' . $item->code . '?'))">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            title="Hapus Produk"
                                            aria-label="Hapus Produk"
                                            class="inline-flex items-center justify-center shrink-0 rounded-lg p-2 bg-red-600 text-white hover:bg-red-700 shadow-sm transition cursor-pointer">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            @endif
                        </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-[#6a827f]">
                            Belum ada produk. Klik <strong>Ajukan Produk</strong> untuk membuat pengajuan baru.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $products->links() }}
    </div>
@endsection
