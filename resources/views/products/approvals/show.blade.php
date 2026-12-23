@extends('layouts.app')

@section('title', 'Detail Pengajuan HPP')
@section('breadcrumb', 'Pengendalian / Persetujuan Direktur / Detail HPP')

@section('content')
@php
    $status = $hpp->status ?? 'pending';

    [$statusLabel, $statusClass] = [
        'pending' => ['Menunggu keputusan Anda', 'bg-amber-50 text-amber-800 border-amber-200'],
        'approved' => ['Disetujui', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'revision' => ['Perlu revisi', 'bg-orange-50 text-orange-800 border-orange-200'],
        'rejected' => ['Ditolak', 'bg-red-50 text-red-700 border-red-200'],
    ][$status] ?? [ucfirst((string) $status), 'bg-slate-100 text-slate-700 border-slate-200'];

    $money = fn ($v) => 'Rp ' . number_format((float) ($v ?? 0), 0, ',', '.');
    $pax = (int) ($hpp->target_pax ?? 0);

    $roomTypesData = is_array($roomTypes ?? null) ? $roomTypes : [];

    $rooms = collect([
        'quinta' => 5,
        'quad' => 4,
        'triple' => 3,
        'double' => 2,
    ])->map(function ($occupancy, $key) use ($hpp, $roomTypesData) {
        $detail = collect($roomTypesData)->first(function ($r) use ($key) {
            $roomKey = strtolower($r['key'] ?? '');
            $roomLabel = strtolower($r['label'] ?? '');

            return $roomKey === $key || $roomLabel === $key;
        });

        $cost = (float) ($detail['hpp'] ?? $hpp->{"price_$key"} ?? 0);
        $margin = (float) ($detail['margin'] ?? $hpp->target_margin ?? 0);
        $price = (float) ($detail['publish_price'] ?? ($cost + $margin));

        return [
            'label' => ucfirst($key),
            'occupancy' => $occupancy,
            'cost' => $cost,
            'margin' => $margin,
            'price' => $price,
            'percent' => $price > 0 ? ($margin / $price) * 100 : 0,
        ];
    });

    $all = collect($components ?? []);

    $active = $all
        ->filter(fn ($c) => (bool) data_get($c, 'active'))
        ->sortByDesc(fn ($c) => (float) data_get($c, 'subtotal', 0));

    $inactive = $all->reject(fn ($c) => (bool) data_get($c, 'active'));

    $activeTotal = (float) $active->sum(fn ($c) => data_get($c, 'subtotal', 0));
    $gap = (float) ($hpp->hpp_total ?? 0) - $activeTotal;

    $nightsMadinah = (int) ($hpp->nights_madinah ?? 0);
    $nightsMakkah = (int) ($hpp->nights_makkah ?? 0);

    $info = [
        'Perjalanan' => [
            'Keberangkatan' => $product->departure_date
                ? \Illuminate\Support\Carbon::parse($product->departure_date)->translatedFormat('d F Y')
                : '-',
            'Kota asal' => $product->departure_city ?? '-',
            'Kota tujuan' => $product->arrival_city ?? '-',
            'Maskapai' => $product->airline ?? '-',
            'Durasi' => ($product->duration_days ?? 0) . ' hari',
            'Malam Madinah' => $nightsMadinah . ' malam',
            'Malam Makkah' => $nightsMakkah . ' malam',
            'Total malam hotel' => ($nightsMadinah + $nightsMakkah) . ' malam',
            'Target jamaah' => number_format($pax, 0, ',', '.') . ' orang',
        ],
        'Asumsi perhitungan' => [
            'Kurs SAR' => $money($hpp->kurs_sar ?? 0),
            'Kurs USD' => $money($hpp->kurs_usd ?? 0),
            'Tour leader' => ($hpp->tl_count ?? 0) . ' orang, biaya ' . $money($hpp->tl_fee ?? 0),
            'Pembimbing' => ($hpp->guide_count ?? 0) . ' orang, biaya ' . $money($hpp->guide_fee ?? 0),
            'Pembulatan harga' => $money($hpp->rounding_step ?? 0),
        ],
    ];

    $card = 'bg-white rounded-xl border border-[#dce8e5]';

    $canApprove = $product->status === 'pending' && $hpp->status === 'pending';
@endphp

<div class="space-y-5">

    <div>
        <a href="{{ route('products.approvals.index') }}"
           class="text-sm text-[#4d6b68] hover:underline">
            Kembali ke daftar persetujuan
        </a>

        <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#0f2422]">
                    {{ $product->title }}
                </h1>

                <p class="mt-1 text-sm text-[#58706d]">
                    Kode {{ $product->code }},
                    HPP versi {{ $hpp->version ?? '-' }}
                    {{ $product->category ? ', kategori ' . $product->category : '' }}
                </p>
            </div>

            <span class="px-3 py-1 rounded-full border text-sm font-semibold {{ $statusClass }}">
                {{ $statusLabel }}
            </span>
        </div>
    </div>

    @foreach([
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'error' => 'border-red-200 bg-red-50 text-red-700',
    ] as $key => $class)
        @if(session($key))
            <div role="alert" class="rounded-lg border px-4 py-3 text-sm {{ $class }}">
                {{ session($key) }}
            </div>
        @endif
    @endforeach

    @if($errors->any())
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Ringkasan keputusan --}}
    <div class="rounded-xl bg-[#033835] text-white p-5 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
        @foreach([
            'Harga jual per jamaah' => $money($rooms->min('price')) . ' – ' . $money($rooms->max('price')),
            'Estimasi HPP per jamaah' => $money($hpp->estimated_hpp ?? 0),
            'Margin per jamaah' => $money($hpp->target_margin ?? 0),
            'Estimasi total margin (' . number_format($pax, 0, ',', '.') . ' jamaah)' => $money(($hpp->target_margin ?? 0) * $pax),
        ] as $label => $value)
            <div>
                <p class="text-xs text-[#d0e5df]">{{ $label }}</p>
                <p class="mt-1 text-lg font-bold tabular-nums">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">

        <div class="lg:col-span-2 space-y-5 min-w-0">

            {{-- Deskripsi paket --}}
            <section class="{{ $card }} p-5">
                <h2 class="font-bold text-[#0f2422]">
                    Deskripsi Paket
                </h2>

                <div class="mt-3 text-sm leading-7 text-[#4d6b68] whitespace-pre-line">
                    {{ $product->description ?: 'Belum ada deskripsi paket.' }}
                </div>
            </section>

            {{-- Harga per tipe kamar --}}
            <section class="{{ $card }} overflow-hidden">
                <div class="px-5 py-4 border-b border-[#eaf1ef]">
                    <h2 class="font-bold text-[#0f2422]">
                        Harga Paket per Tipe Kamar
                    </h2>
                    <p class="mt-1 text-xs text-[#6a827f]">
                        Harga jual dan estimasi HPP per jamaah.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm tabular-nums">
                        <thead class="bg-[#f3f7f6] text-xs text-[#4d6b68]">
                            <tr>
                                <th class="px-5 py-3 text-left">Tipe Kamar</th>
                                <th class="px-3 py-3 text-right">Kapasitas</th>
                                <th class="px-3 py-3 text-right">HPP</th>
                                <th class="px-3 py-3 text-right">Margin</th>
                                <th class="px-5 py-3 text-right">Harga Jual</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#eaf1ef]">
                            @foreach($rooms as $room)
                                <tr>
                                    <td class="px-5 py-4 font-semibold text-[#0f2422]">
                                        {{ $room['label'] }}
                                    </td>

                                    <td class="px-3 py-4 text-right">
                                        {{ $room['occupancy'] }} orang
                                    </td>

                                    <td class="px-3 py-4 text-right whitespace-nowrap">
                                        {{ $money($room['cost']) }}
                                    </td>

                                    <td class="px-3 py-4 text-right whitespace-nowrap {{ $room['margin'] > 0 ? 'text-emerald-700' : 'text-red-700' }}">
                                        {{ $money($room['margin']) }}
                                        <span class="block text-xs">
                                            {{ number_format($room['percent'], 1, ',', '.') }}%
                                        </span>
                                    </td>

                                    <td class="px-5 py-4 text-right font-bold text-[#033835] whitespace-nowrap">
                                        {{ $money($room['price']) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Komponen biaya --}}
            <section class="{{ $card }}">
                <div class="px-5 py-4 flex flex-wrap justify-between gap-2 border-b border-[#eaf1ef]">
                    <div>
                        <h2 class="font-bold text-[#0f2422]">
                            Komponen Biaya HPP
                        </h2>

                        <p class="text-xs text-[#6a827f]">
                            {{ $active->count() }} komponen aktif, diurutkan dari biaya terbesar.
                        </p>
                    </div>

                    <p class="font-bold text-[#033835]">
                        Total HPP {{ $money($hpp->hpp_total ?? 0) }}
                    </p>
                </div>

                <ul class="divide-y divide-[#eaf1ef]">
                    @forelse($active as $c)
                        @php
                            $subtotal = (float) data_get($c, 'subtotal', 0);
                            $share = $activeTotal > 0 ? ($subtotal / $activeTotal) * 100 : 0;
                        @endphp

                        <li class="px-5 py-3">
                            <div class="flex justify-between gap-3 text-sm">
                                <span class="font-semibold text-[#0f2422]">
                                    {{ data_get($c, 'component_name', '-') }}
                                </span>

                                <span class="font-semibold tabular-nums whitespace-nowrap">
                                    {{ $money($subtotal) }}
                                </span>
                            </div>

                            <div class="mt-1 flex justify-between gap-3 text-xs text-[#6a827f]">
                                <span>
                                    {{ number_format((float) data_get($c, 'quantity', 0), 2, ',', '.') }}
                                    {{ data_get($c, 'unit', '') }}
                                    ×
                                    {{ data_get($c, 'currency', 'IDR') }}
                                    {{ number_format((float) data_get($c, 'rate', 0), 2, ',', '.') }}

                                    @if(data_get($c, 'currency') !== 'IDR')
                                        (kurs {{ number_format((float) data_get($c, 'exchange_rate', 0), 0, ',', '.') }})
                                    @endif
                                </span>

                                <span class="whitespace-nowrap">
                                    {{ number_format($share, 1, ',', '.') }}%
                                </span>
                            </div>

                            <div class="mt-2 h-1.5 rounded-full bg-[#eaf1ef]" aria-hidden="true">
                                <div
                                    class="h-full rounded-full bg-[#033835]"
                                    style="width: {{ max(0, min(100, $share)) }}%"
                                ></div>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-[#6a827f]">
                            Belum ada komponen biaya aktif. Minta tim melengkapinya sebelum Anda menyetujui.
                        </li>
                    @endforelse
                </ul>

                @if($active->isNotEmpty() && abs($gap) > 1)
                    <p class="px-5 py-3 bg-amber-50 text-sm text-amber-800">
                        Total HPP berbeda {{ $money(abs($gap)) }}
                        dari jumlah komponen aktif ({{ $money($activeTotal) }}).
                        Pastikan selisih ini sudah dijelaskan.
                    </p>
                @endif

                @if($inactive->isNotEmpty())
                    <details class="px-5 py-3 border-t border-[#eaf1ef] text-sm text-[#4d6b68]">
                        <summary class="cursor-pointer">
                            {{ $inactive->count() }} komponen nonaktif
                        </summary>

                        <p class="mt-2">
                            {{ $inactive->map(fn ($c) => data_get($c, 'component_name'))->implode(', ') }}
                        </p>
                    </details>
                @endif
            </section>

            {{-- Detail pendukung --}}
            @foreach($info as $title => $rows)
                <details class="{{ $card }} px-5 py-4" @if($loop->first) open @endif>
                    <summary class="cursor-pointer font-bold text-[#0f2422]">
                        {{ $title }}
                    </summary>

                    <dl class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-x-8 text-sm">
                        @foreach($rows as $label => $value)
                            <div class="flex justify-between gap-3 py-2 border-b border-[#eaf1ef]">
                                <dt class="text-[#6a827f]">{{ $label }}</dt>
                                <dd class="font-semibold text-right">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </details>
            @endforeach

        </div>

        {{-- Panel keputusan --}}
        <aside class="{{ $card }} p-5 space-y-4 lg:sticky lg:top-4">
            <h2 class="font-bold text-[#0f2422]">
                Keputusan Direktur
            </h2>

            @if($canApprove)

                <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                    Pengajuan HPP ini menunggu keputusan Direktur.
                </div>

                @if(\Illuminate\Support\Facades\Route::has('products.approvals.approve'))
                    <form
                        method="POST"
                        action="{{ route('products.approvals.approve', $product->id) }}"
                        onsubmit="return confirm('Setujui HPP dan publikasikan paket ini ke Catalog?')"
                        class="space-y-3"
                    >
                        @csrf

                        <label class="flex gap-2 text-sm text-[#4d6b68]">
                            <input
                                type="checkbox"
                                required
                                class="mt-1 rounded border-[#cadbd7] text-[#033835] focus:ring-[#033835]"
                            >

                            <span>
                                Saya sudah memeriksa harga jual, margin, dan seluruh komponen biaya.
                            </span>
                        </label>

                        <div>
                            <label for="approval_notes" class="mb-2 block text-xs font-semibold text-[#6a827f]">
                                Catatan persetujuan (opsional)
                            </label>

                            <textarea
                                id="approval_notes"
                                name="approval_notes"
                                rows="3"
                                class="w-full rounded-lg border border-[#cadbd7] p-3 text-sm focus:border-[#033835] focus:ring-[#033835]"
                                placeholder="Catatan untuk pengajuan ini..."
                            >{{ old('approval_notes') }}</textarea>
                        </div>

                        <button
                            type="submit"
                            class="w-full px-4 py-3 rounded-lg bg-[#033835] text-white text-sm font-semibold hover:bg-[#054e4a] transition"
                        >
                            Approve & Publish Catalog
                        </button>
                    </form>
                @else
                    <p class="text-sm text-amber-700">
                        Route persetujuan belum tersedia.
                    </p>
                @endif

                @foreach([
                    'revise' => [
                        'Minta revisi',
                        'Apa yang perlu diperbaiki?',
                        'border-orange-300 text-orange-800',
                    ],
                    'reject' => [
                        'Tolak pengajuan',
                        'Mengapa ditolak?',
                        'border-red-300 text-red-700',
                    ],
                ] as $action => [$button, $question, $class])

                    @if(\Illuminate\Support\Facades\Route::has("products.approvals.$action"))
                        <details class="border-t border-[#eaf1ef] pt-3">
                            <summary class="cursor-pointer text-sm font-semibold">
                                {{ $button }}
                            </summary>

                            <form
                                method="POST"
                                action="{{ route("products.approvals.$action", $product->id) }}"
                                class="mt-3 space-y-2"
                            >
                                @csrf
                                @method('PATCH')

                                <label
                                    for="note-{{ $action }}"
                                    class="block text-xs text-[#6a827f]"
                                >
                                    {{ $question }}
                                </label>

                                <textarea
                                    id="note-{{ $action }}"
                                    name="notes"
                                    rows="3"
                                    required
                                    class="w-full rounded-lg border border-[#cadbd7] p-2 text-sm"
                                ></textarea>

                                <button
                                    type="submit"
                                    class="w-full px-4 py-2 rounded-lg border text-sm font-semibold {{ $class }}"
                                >
                                    {{ $button }}
                                </button>
                            </form>
                        </details>
                    @endif
                @endforeach

            @else

                <p class="rounded-lg border p-3 text-sm font-semibold {{ $statusClass }}">
                    {{ $statusLabel }}
                </p>

                @if($product->is_catalog_published)
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                        <p class="text-sm font-semibold text-emerald-800">
                            <span class="inline-flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                Sudah dipublikasikan ke Catalog
                            </span>
                        </p>
                    </div>
                @endif

                @if($product->approved_at)
                    <div class="text-sm text-[#58706d]">
                        <p>Disetujui pada:</p>
                        <p class="font-semibold">
                            {{ \Illuminate\Support\Carbon::parse($product->approved_at)->translatedFormat('d F Y H:i') }}
                        </p>
                    </div>
                @endif

                <p class="text-sm text-[#58706d]">
                    Tidak ada tindakan yang perlu Anda lakukan pada versi ini.
                </p>

            @endif

            <a
                href="{{ route('products.approvals.index') }}"
                class="block w-full text-center px-4 py-2.5 rounded-lg border border-[#dce8e5] text-sm font-semibold text-[#4d6b68] hover:bg-[#f3f7f6]"
            >
                Kembali ke Daftar
            </a>
        </aside>

    </div>
</div>
@endsection
