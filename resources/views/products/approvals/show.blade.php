@extends('layouts.app')

@section('title', 'Detail Pengajuan HPP')
@section('breadcrumb', 'Produk / Detail Pengajuan HPP')

@section('content')
@php
    $status = $hpp->status ?? 'pending';

    [$statusLabel, $statusClass, $statusDot] = [
        'pending'  => ['Menunggu keputusan Anda', 'bg-amber-50 text-amber-800 border-amber-200', 'bg-amber-500'],
        'approved' => ['Disetujui', 'bg-emerald-50 text-emerald-700 border-emerald-200', 'bg-emerald-500'],
        'revision' => ['Perlu revisi', 'bg-orange-50 text-orange-800 border-orange-200', 'bg-orange-500'],
        'rejected' => ['Ditolak', 'bg-red-50 text-red-700 border-red-200', 'bg-red-500'],
    ][$status] ?? [ucfirst((string) $status), 'bg-slate-100 text-slate-700 border-slate-200', 'bg-slate-400'];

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
            $roomKey = strtolower((string) (
                data_get($r, 'code')
                ?? data_get($r, 'key')
                ?? data_get($r, 'label')
                ?? ''
            ));

            return $roomKey === $key;
        });

        $cost = (float) (
            data_get($detail, 'hpp')
            ?? $hpp->estimated_hpp
            ?? 0
        );

        $price = (float) (
            data_get($detail, 'publish_price')
            ?? $hpp->{'price_'.$key}
            ?? 0
        );

        $margin = (float) (
            data_get($detail, 'margin')
            ?? ($price - $cost)
        );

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

    $totalMargin = (float) $rooms->avg('margin') * $pax;

    $info = [
        'Perjalanan' => [
            'Keberangkatan'     => $product->departure_date
                ? \Illuminate\Support\Carbon::parse($product->departure_date)->translatedFormat('d F Y')
                : '-',
            'Kota asal'         => $product->departure_city ?? '-',
            'Kota tujuan'       => $product->arrival_city ?? '-',
            'Maskapai'          => $product->airline ?? '-',
            'Durasi'            => ($product->duration_days ?? 0) . ' hari',
            'Malam Madinah'     => $nightsMadinah . ' malam',
            'Malam Makkah'      => $nightsMakkah . ' malam',
            'Total malam hotel' => ($nightsMadinah + $nightsMakkah) . ' malam',
            'Target jamaah'     => number_format($pax, 0, ',', '.') . ' orang',
        ],
        'Asumsi perhitungan' => [
            'Kurs SAR'          => $money($hpp->kurs_sar ?? 0),
            'Kurs USD'          => $money($hpp->kurs_usd ?? 0),
            'Tour leader'       => ($hpp->tl_count ?? 0) . ' orang, biaya ' . $money($hpp->tl_fee ?? 0),
            'Pembimbing'        => ($hpp->guide_count ?? 0) . ' orang, biaya ' . $money($hpp->guide_fee ?? 0),
            'Pembulatan harga'  => $money($hpp->rounding_step ?? 0),
        ],
    ];

    $card = 'bg-white rounded-xl border border-[#dce8e5] shadow-[0_1px_2px_rgba(15,36,34,0.03)]';
    $input = 'w-full rounded-lg border border-[#cadbd7] bg-white px-3 py-2.5 text-sm text-[#0f2422] placeholder:text-[#8aa19e] transition focus:border-[#033835] focus:outline-none focus:ring-2 focus:ring-[#033835]/15';
    $canApprove = $product->status === 'pending' && $hpp->status === 'pending';

    $minPrice = $rooms->min('price');
    $maxPrice = $rooms->max('price');
    $priceRange = $minPrice === $maxPrice ? $money($minPrice) : $money($minPrice) . ' – ' . $money($maxPrice);

    $summaryItems = [
        'Harga jual per jamaah' => $priceRange,
        'Estimasi HPP per jamaah' => $money($hpp->estimated_hpp ?? 0),
        'Margin per jamaah' => $money($rooms->avg('margin') ?? 0),
        'Estimasi total margin (' . number_format($pax, 0, ',', '.') . ' jamaah)' => $money($totalMargin),
    ];

    $kpiSize = function (string $text): string {
        $len = mb_strlen($text);
        if ($len >= 34) {
            return 'text-xs sm:text-sm xl:text-[15px]';
        }
        if ($len >= 26) {
            return 'text-sm sm:text-base xl:text-base';
        }
        if ($len >= 20) {
            return 'text-base sm:text-lg xl:text-[17px]';
        }
        return 'text-lg xl:text-xl';
    };
@endphp

<div class="space-y-5">

    {{-- Header + Ringkasan harga dalam 1 card --}}
    <section class="{{ $card }} overflow-hidden">
        <div class="p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold tracking-tight text-[#0f2422]">
                        {{ $product->title }}
                    </h1>

                    <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-[#58706d]">
                        <span>Kode <strong class="font-semibold text-[#0f2422]">{{ $product->code }}</strong></span>
                        <span class="text-[#b8cbc7]">&bull;</span>
                        <span>HPP versi <strong class="font-semibold text-[#0f2422]">{{ $hpp->version ?? '-' }}</strong></span>
                        @if($product->category)
                            <span class="text-[#b8cbc7]">&bull;</span>
                            <span>Kategori {{ $product->category }}</span>
                        @endif
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-sm font-semibold {{ $statusClass }}">
                        <span class="h-2 w-2 rounded-full {{ $statusDot }}" aria-hidden="true"></span>
                        {{ $statusLabel }}
                    </span>

                    <a href="{{ route('products.approvals.index') }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-[#dce8e5] bg-white px-3.5 py-1.5 text-sm font-semibold text-[#4d6b68] transition hover:bg-[#f3f7f6] hover:text-[#0f2422]">
                        <span aria-hidden="true">&larr;</span>
                        Kembali
                    </a>
                </div>
            </div>
        </div>

        {{-- Ringkasan keputusan (hijau menyatu dalam card) --}}
        <div class="grid grid-cols-1 gap-4 border-t border-[#064a46] bg-[#033835] p-5 text-white sm:grid-cols-2 xl:grid-cols-4 xl:divide-x xl:divide-white/15">
            @foreach($summaryItems as $label => $value)
                <div class="min-w-0 {{ $loop->first ? '' : 'xl:pl-5' }}">
                    <p class="truncate text-xs font-medium text-[#c5ded8]" title="{{ $label }}">{{ $label }}</p>
                    <p class="mt-1.5 font-bold leading-snug tracking-tight tabular-nums whitespace-nowrap {{ $kpiSize($value) }}" title="{{ $value }}">
                        {{ $value }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>

    @foreach([
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'error'   => 'border-red-200 bg-red-50 text-red-700',
    ] as $key => $class)
        @if(session($key))
            <div role="alert" class="rounded-xl border px-4 py-3 text-sm font-medium {{ $class }}">
                {{ session($key) }}
            </div>
        @endif
    @endforeach

    @if($errors->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">

        <div class="min-w-0 space-y-5 lg:col-span-2">

            {{-- Deskripsi paket --}}
            <section class="{{ $card }} p-5">
                <h2 class="text-base font-bold text-[#0f2422]">Deskripsi Paket</h2>
                <div class="mt-3 whitespace-pre-line text-sm leading-7 text-[#4d6b68]">
                    {{ $product->description ?: 'Belum ada deskripsi paket.' }}
                </div>
            </section>

            {{-- Harga per tipe kamar --}}
            <section class="{{ $card }} overflow-hidden">
                <div class="border-b border-[#eaf1ef] px-5 py-4">
                    <h2 class="text-base font-bold text-[#0f2422]">Harga Paket per Tipe Kamar</h2>
                    <p class="mt-0.5 text-xs text-[#6a827f]">Harga jual dan estimasi HPP per jamaah.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm tabular-nums">
                        <thead class="border-b border-[#dce8e5] bg-[#f4f8f7] text-xs font-semibold text-[#4d6b68]">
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
                                <tr class="transition hover:bg-[#f9fbfb]">
                                    <td class="px-5 py-3.5 font-semibold text-[#0f2422]">{{ $room['label'] }}</td>
                                    <td class="px-3 py-3.5 text-right text-[#4d6b68]">{{ $room['occupancy'] }} orang</td>
                                    <td class="px-3 py-3.5 text-right whitespace-nowrap text-[#0f2422]">{{ $money($room['cost']) }}</td>
                                    <td class="px-3 py-3.5 text-right whitespace-nowrap {{ $room['margin'] > 0 ? 'text-emerald-700' : 'text-red-700' }}">
                                        <span class="font-semibold">{{ $money($room['margin']) }}</span>
                                        <span class="block text-[11px] opacity-85">
                                            {{ number_format($room['percent'], 1, ',', '.') }}%
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-bold whitespace-nowrap text-[#033835]">{{ $money($room['price']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Komponen biaya --}}
            <section class="{{ $card }} overflow-hidden">
                <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-[#eaf1ef] px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold text-[#0f2422]">Komponen Biaya HPP</h2>
                        <p class="mt-0.5 text-xs text-[#6a827f]">
                            {{ $active->count() }} komponen aktif, diurutkan dari biaya terbesar.
                        </p>
                    </div>

                    <p class="text-sm font-bold tabular-nums text-[#033835]">
                        Total HPP {{ $money($hpp->hpp_total ?? 0) }}
                    </p>
                </div>

                <ul class="divide-y divide-[#eaf1ef]">
                    @forelse($active as $c)
                        @php
                            $subtotal = (float) data_get($c, 'subtotal', 0);
                            $share = $activeTotal > 0 ? ($subtotal / $activeTotal) * 100 : 0;
                        @endphp

                        <li class="px-5 py-3.5 transition hover:bg-[#f9fbfb]">
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="font-semibold text-[#0f2422]">{{ data_get($c, 'component_name', '-') }}</span>
                                <span class="font-semibold whitespace-nowrap tabular-nums text-[#0f2422]">{{ $money($subtotal) }}</span>
                            </div>

                            <div class="mt-1 flex items-center justify-between gap-3 text-xs text-[#6a827f]">
                                <span class="tabular-nums">
                                    {{ number_format((float) data_get($c, 'quantity', 0), 2, ',', '.') }}
                                    {{ data_get($c, 'unit', '') }}
                                    &times;
                                    {{ data_get($c, 'currency', 'IDR') }}
                                    {{ number_format((float) data_get($c, 'rate', 0), 2, ',', '.') }}
                                    @if(data_get($c, 'currency') !== 'IDR')
                                        (kurs {{ number_format((float) data_get($c, 'exchange_rate', 0), 0, ',', '.') }})
                                    @endif
                                </span>

                                <span class="whitespace-nowrap font-medium tabular-nums">
                                    {{ number_format($share, 1, ',', '.') }}%
                                </span>
                            </div>

                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-[#eaf1ef]" aria-hidden="true">
                                <div class="h-full rounded-full bg-[#033835]" style="width: {{ max(0, min(100, $share)) }}%"></div>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-[#6a827f]">
                            Belum ada komponen biaya aktif. Minta tim melengkapinya sebelum Anda menyetujui.
                        </li>
                    @endforelse
                </ul>

                @if($active->isNotEmpty() && abs($gap) > 1)
                    <div class="border-t border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-800">
                        Total HPP berbeda <strong class="tabular-nums">{{ $money(abs($gap)) }}</strong>
                        dari jumlah komponen aktif (<span class="tabular-nums">{{ $money($activeTotal) }}</span>).
                        Pastikan selisih ini sudah dijelaskan.
                    </div>
                @endif

                @if($inactive->isNotEmpty())
                    <details class="border-t border-[#eaf1ef] px-5 py-3 text-sm text-[#4d6b68]">
                        <summary class="cursor-pointer select-none font-medium">
                            {{ $inactive->count() }} komponen nonaktif
                        </summary>
                        <p class="mt-2 text-xs leading-6 text-[#6a827f]">
                            {{ $inactive->map(fn ($c) => data_get($c, 'component_name'))->implode(', ') }}
                        </p>
                    </details>
                @endif
            </section>

            {{-- Detail pendukung --}}
            @foreach($info as $title => $rows)
                <details class="{{ $card }} overflow-hidden">
                    <summary class="cursor-pointer select-none px-5 py-4 text-base font-bold text-[#0f2422] transition hover:bg-[#f9fbfb]">
                        {{ $title }}
                    </summary>

                    <dl class="grid grid-cols-1 gap-x-8 border-t border-[#eaf1ef] px-5 py-2 text-sm sm:grid-cols-2">
                        @foreach($rows as $label => $value)
                            <div class="flex items-baseline justify-between gap-3 border-b border-[#eaf1ef] py-2.5 last:border-b-0 sm:[&:nth-last-child(2)]:border-b-0">
                                <dt class="text-[#6a827f]">{{ $label }}</dt>
                                <dd class="text-right font-semibold tabular-nums text-[#0f2422]">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </details>
            @endforeach

        </div>

        {{-- Panel keputusan (tidak sticky) --}}
        <aside class="{{ $card }} space-y-4 p-5">
            <div class="flex items-center justify-between gap-2 border-b border-[#eaf1ef] pb-3">
                <h2 class="text-base font-bold text-[#0f2422]">Keputusan Direktur</h2>
                <span class="rounded-md bg-[#f3f7f6] px-2 py-0.5 text-[11px] font-semibold text-[#4d6b68]">
                    v{{ $hpp->version ?? '-' }}
                </span>
            </div>

            @if($canApprove)
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-800">
                    Pengajuan HPP ini menunggu keputusan Direktur.
                </div>

                @if(\Illuminate\Support\Facades\Route::has('products.approvals.approve'))
                    <form method="POST"
                          action="{{ route('products.approvals.approve', $product->id) }}"
                          onsubmit="return confirm('Setujui HPP dan publikasikan paket ini ke Catalog?')"
                          class="space-y-3">
                        @csrf
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-[#dce8e5] bg-[#f8fbfa] p-3 text-xs leading-5 text-[#4d6b68]">
                            <input type="checkbox"
                                   name="confirmed"
                                   value="1"
                                   required
                                   class="mt-0.5 rounded border-[#cadbd7] text-[#033835] focus:ring-[#033835]">
                            <span>Saya sudah memeriksa harga jual, margin, dan seluruh komponen biaya.</span>
                        </label>

                        <div>
                            <label for="approval_notes" class="mb-1.5 block text-xs font-semibold text-[#4d6b68]">
                                Catatan persetujuan (opsional)
                            </label>
                            <textarea id="approval_notes"
                                      name="approval_notes"
                                      rows="3"
                                      class="{{ $input }}"
                                      placeholder="Catatan untuk pengajuan ini...">{{ old('approval_notes') }}</textarea>
                        </div>

                        <button type="submit"
                                class="w-full rounded-lg bg-[#033835] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#054e4a]">
                            Approve &amp; Publish Catalog
                        </button>
                    </form>
                @endif

                @if(\Illuminate\Support\Facades\Route::has('products.approvals.revision'))
                    <details class="rounded-lg border border-[#dce8e5] p-3" @if(old('decision_type') === 'revision') open @endif>
                        <summary class="cursor-pointer select-none text-sm font-semibold text-orange-800">
                            Minta Revisi
                        </summary>
                        <form method="POST"
                              action="{{ route('products.approvals.revision', $product->id) }}"
                              onsubmit="return confirm('Kembalikan pengajuan HPP ini untuk diperbaiki?')"
                              class="mt-3 space-y-2.5">
                            @csrf
                            <input type="hidden" name="decision_type" value="revision">
                            <label for="revision_notes" class="block text-xs text-[#6a827f]">
                                Apa yang perlu diperbaiki?
                            </label>
                            <textarea id="revision_notes"
                                      name="notes"
                                      rows="3"
                                      required
                                      minlength="5"
                                      maxlength="2000"
                                      class="{{ $input }} focus:border-orange-500 focus:ring-orange-500/15"
                                      placeholder="Tuliskan bagian yang perlu diperbaiki...">{{ old('decision_type') === 'revision' ? old('notes') : '' }}</textarea>
                            <button type="submit"
                                    class="w-full rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-700">
                                Kirim Permintaan Revisi
                            </button>
                        </form>
                    </details>
                @endif

                @if(\Illuminate\Support\Facades\Route::has('products.approvals.reject'))
                    <details class="rounded-lg border border-[#dce8e5] p-3" @if(old('decision_type') === 'reject') open @endif>
                        <summary class="cursor-pointer select-none text-sm font-semibold text-red-700">
                            Tolak Pengajuan
                        </summary>
                        <form method="POST"
                              action="{{ route('products.approvals.reject', $product->id) }}"
                              onsubmit="return confirm('Yakin ingin menolak pengajuan HPP ini?')"
                              class="mt-3 space-y-2.5">
                            @csrf
                            <input type="hidden" name="decision_type" value="reject">
                            <label for="reject_notes" class="block text-xs text-[#6a827f]">
                                Alasan penolakan
                            </label>
                            <textarea id="reject_notes"
                                      name="notes"
                                      rows="3"
                                      required
                                      minlength="5"
                                      maxlength="2000"
                                      class="{{ $input }} focus:border-red-600 focus:ring-red-600/15"
                                      placeholder="Tuliskan alasan penolakan...">{{ old('decision_type') === 'reject' ? old('notes') : '' }}</textarea>
                            <button type="submit"
                                    class="w-full rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-700">
                                Tolak Pengajuan
                            </button>
                        </form>
                    </details>
                @endif
            @else
                <div class="rounded-lg border px-3.5 py-2.5 text-sm font-semibold {{ $statusClass }}">
                    {{ $statusLabel }}
                </div>

                @if($product->is_catalog_published)
                    <div class="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm font-semibold text-emerald-800">
                        <span class="h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        Sudah dipublikasikan ke Catalog
                    </div>
                @endif

                @if($product->approved_at)
                    <div class="rounded-lg border border-[#eaf1ef] bg-[#f8fbfa] px-3.5 py-2.5 text-sm">
                        <p class="text-xs text-[#6a827f]">Disetujui pada</p>
                        <p class="mt-0.5 font-semibold tabular-nums text-[#0f2422]">
                            {{ \Illuminate\Support\Carbon::parse($product->approved_at)->translatedFormat('d F Y H:i') }}
                        </p>
                    </div>
                @endif

                @if($product->approval_notes)
                    <div class="rounded-lg border border-[#dce8e5] bg-[#f8fbfa] p-3.5">
                        <p class="mb-1 text-[11px] font-semibold uppercase tracking-wide text-[#6a827f]">
                            Catatan Keputusan
                        </p>
                        <p class="whitespace-pre-line text-sm leading-relaxed text-[#4d6b68]">
                            {{ $product->approval_notes }}
                        </p>
                    </div>
                @endif

                <p class="text-xs leading-relaxed text-[#6a827f]">
                    Tidak ada tindakan yang perlu Anda lakukan pada versi ini.
                </p>
            @endif
        </aside>
    </div>
</div>
@endsection
