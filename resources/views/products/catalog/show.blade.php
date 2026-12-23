@extends('layouts.app')

@section('title', 'Detail Paket')
@section('breadcrumb', 'Produk / Katalog Paket / Detail')

@section('content')
    @php
        $departureDate = $product->departure_date ? \Illuminate\Support\Carbon::parse($product->departure_date) : null;
        $isFinished = $departureDate && $departureDate->lt(today());

        $rawHotels = data_get($product, 'hotels');
        if (is_string($rawHotels)) {
            $rawHotels = json_decode($rawHotels, true);
        } elseif ($rawHotels instanceof \Illuminate\Support\Collection) {
            $rawHotels = $rawHotels->toArray();
        }
        $hotels = collect(is_array($rawHotels) ? $rawHotels : [])
            ->filter(fn ($h) => is_array($h) && filled($h['nama_hotel'] ?? null))
            ->values();

        $toUrl = function ($path) {
            $path = trim((string) $path);
            if ($path === '') {
                return null;
            }
            if (preg_match('/^https?:\/\//i', $path) || str_starts_with($path, '/')) {
                return $path;
            }
            return \Illuminate\Support\Facades\Storage::url($path);
        };

        $rawImages = data_get($product, 'image_url');
        if (is_string($rawImages)) {
            $trimmed = trim($rawImages);
            $rawImages = str_starts_with($trimmed, '[') ? json_decode($trimmed, true) : [$trimmed];
        }
        $images = collect(is_array($rawImages) ? $rawImages : [])
            ->filter(fn ($img) => is_string($img) && filled(trim($img)))
            ->map(fn ($img) => $toUrl($img))
            ->filter()
            ->values();

        $rawItinerary = data_get($product, 'itinerary_url');
        $itineraryUrl = null;
        $itineraryItems = collect();

        if (is_string($rawItinerary) && filled($rawItinerary)) {
            $trimmedIt = trim($rawItinerary);
            if (str_starts_with($trimmedIt, '[') || str_starts_with($trimmedIt, '{')) {
                $decodedIt = json_decode($trimmedIt, true);
                if (is_array($decodedIt)) {
                    $itineraryItems = collect(array_is_list($decodedIt) ? $decodedIt : [$decodedIt]);
                }
            } else {
                $itineraryUrl = $toUrl($trimmedIt);
            }
        } elseif (is_array($rawItinerary)) {
            $itineraryItems = collect($rawItinerary);
        }

        $isPdfItinerary = $itineraryUrl && preg_match('/\.pdf(\?.*)?$/i', $itineraryUrl);

        // JSON rincian kursi terisi per platform (default 0 jika belum ada data)
        $rawBreakdown = data_get($product, 'filled_breakdown');
        if (is_string($rawBreakdown)) {
            $decodedBreakdown = json_decode($rawBreakdown, true);
            $rawBreakdown = is_array($decodedBreakdown) ? $decodedBreakdown : [];
        } elseif ($rawBreakdown instanceof \Illuminate\Support\Collection) {
            $rawBreakdown = $rawBreakdown->toArray();
        } elseif (!is_array($rawBreakdown)) {
            $rawBreakdown = [];
        }

        $rawChannels = data_get($rawBreakdown, 'channels', $rawBreakdown);
        $channelRows = collect();

        if (is_array($rawChannels)) {
            if (array_is_list($rawChannels)) {
                foreach ($rawChannels as $entry) {
                    if (is_array($entry) && filled($entry['channel'] ?? null)) {
                        $channelRows->push([
                            'channel' => (string) $entry['channel'],
                            'filled'  => max(0, (int) ($entry['filled'] ?? 0)),
                        ]);
                    }
                }
            } else {
                foreach ($rawChannels as $key => $val) {
                    if (in_array((string) $key, ['total_filled', 'quota', 'remaining_quota'], true)) {
                        continue;
                    }
                    if (is_array($val)) {
                        $label = (string) ($val['channel'] ?? $key);
                        $count = max(0, (int) ($val['filled'] ?? 0));
                    } else {
                        $label = (string) $key;
                        $count = max(0, (int) $val);
                    }
                    $channelRows->push(['channel' => $label, 'filled' => $count]);
                }
            }
        }

        $defaultChannels = ['Website', 'Agen', 'OTA', 'Walk-in'];
        $channels = collect($defaultChannels)->map(function ($name) use ($channelRows) {
            $found = $channelRows->first(fn ($r) => strtolower($r['channel']) === strtolower($name));
            return ['channel' => $name, 'filled' => $found ? $found['filled'] : 0];
        });

        $extraChannels = $channelRows->filter(function ($r) use ($defaultChannels) {
            return !in_array(strtolower($r['channel']), array_map('strtolower', $defaultChannels), true);
        });

        $channels = $channels->concat($extraChannels)->values();

        $quota = max(0, (int) ($product->quota ?? 0));
        $filledSlot = $product->filled_slot !== null
            ? max(0, (int) $product->filled_slot)
            : (int) data_get($rawBreakdown, 'total_filled', $channels->sum('filled'));
        $remainingSlot = max(0, $quota - $filledSlot);
        $fillPercent = $quota > 0 ? min(100, (int) round(($filledSlot / $quota) * 100)) : 0;

        $roomTypes = [
            ['Quinta', 5, $product->price_quinta],
            ['Quad', 4, $product->price_quad],
            ['Triple', 3, $product->price_triple],
            ['Double', 2, $product->price_double],
        ];

        $extraPrices = [
            'Infant (Bayi)' => $product->price_infant,
            'Perlengkapan'  => $product->price_equipment,
        ];

        $numericPrices = collect($roomTypes)
            ->pluck(2)
            ->filter(fn ($p) => is_numeric($p) && (float) $p > 0)
            ->map(fn ($p) => (float) $p);

        $minPrice = $numericPrices->min();
        $maxPrice = $numericPrices->max();

        $rupiah = fn ($v) => is_numeric($v) && (float) $v > 0
            ? 'Rp ' . number_format((float) $v, 0, ',', '.')
            : '-';

        $statusKey = strtolower((string) ($product->status ?: 'draft'));

        [$statusLabel, $statusCls, $statusDot] = match ($statusKey) {
            'submitted' => ['Menunggu HPP', 'border-amber-200 bg-amber-50 text-amber-800', 'bg-amber-500'],
            'pending'   => ['Menunggu Direktur', 'border-sky-200 bg-sky-50 text-sky-800', 'bg-sky-500'],
            'revision'  => ['Perlu Revisi', 'border-orange-200 bg-orange-50 text-orange-800', 'bg-orange-500'],
            'approved'  => ['Disetujui', 'border-emerald-200 bg-emerald-50 text-emerald-800', 'bg-emerald-500'],
            'published' => ['Dipublikasikan', 'border-teal-200 bg-teal-50 text-teal-800', 'bg-teal-500'],
            'rejected'  => ['Ditolak', 'border-red-200 bg-red-50 text-red-800', 'bg-red-500'],
            default     => [ucfirst($statusKey), 'border-slate-200 bg-slate-100 text-slate-700', 'bg-slate-400'],
        };

        $travelMeta = [
            'Maskapai'           => $product->airline,
            'Kode penerbangan'   => $product->flight_code,
            'Kota asal'          => $product->departure_city,
            'Kota tujuan'        => $product->arrival_city,
            'Tanggal berangkat'  => $departureDate?->translatedFormat('d F Y'),
            'Durasi'             => $product->duration_days ? $product->duration_days . ' hari' : null,
            'Kategori'           => $product->category,
            'Total kursi'        => number_format($quota) . ' kursi',
            'Sisa kursi'         => number_format($remainingSlot) . ' kursi',
            'Katalog publik'     => !empty($product->is_catalog_published) ? 'Dipublikasikan' : 'Belum dipublikasikan',
            'Status publikasi'   => !empty($product->published) ? 'Published' : 'Unpublished',
        ];

        $tabs = array_filter([
            'info'      => 'Informasi',
            'itinerary' => 'Itinerary',
            'hotel'     => $hotels->isNotEmpty() ? 'Hotel (' . $hotels->count() . ')' : null,
            'catatan'   => 'Catatan & Audit',
        ]);

        $card = 'rounded-xl border border-[#dce8e5] bg-white shadow-[0_1px_2px_rgba(15,36,34,0.03)]';
    @endphp

    <div class="mx-auto max-w-7xl space-y-4">
        <header class="{{ $card }} p-4 sm:p-5">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:items-center">
                <div class="min-w-0 lg:col-span-7">
                    <h1 class="break-words text-xl font-bold tracking-tight text-[#0f2422] sm:text-2xl">
                        {{ $product->title }}
                    </h1>

                    @if (filled($product->departure_city) || filled($product->arrival_city) || $departureDate)
                        <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-[#58706d]">
                            @if (filled($product->departure_city) || filled($product->arrival_city))
                                <span>
                                    <strong class="font-semibold text-[#0f2422]">{{ $product->departure_city ?: '-' }}</strong>
                                    &rarr;
                                    <strong class="font-semibold text-[#0f2422]">{{ $product->arrival_city ?: '-' }}</strong>
                                </span>
                            @endif
                            @if ($departureDate)
                                <span class="text-[#b8cbc7]">&bull;</span>
                                <span>Berangkat {{ $departureDate->translatedFormat('d M Y') }}</span>
                            @endif
                            @if ($product->duration_days)
                                <span class="text-[#b8cbc7]">&bull;</span>
                                <span>{{ $product->duration_days }} hari</span>
                            @endif
                        </p>
                    @endif
                </div>

                <div class="flex flex-col gap-2 lg:col-span-5 lg:items-end">
                    <div class="flex flex-wrap items-center gap-1.5 lg:justify-end">
                        @if (filled($product->code))
                            <span class="inline-flex items-center rounded-md border border-[#033835]/20 bg-[#f4f8f7] px-2.5 py-1 font-mono text-xs font-bold tracking-wide text-[#033835]">
                                {{ $product->code }}
                            </span>
                        @endif
                        <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold {{ $isFinished ? 'border-slate-300 bg-slate-100 text-slate-700' : 'border-emerald-200 bg-emerald-50 text-emerald-800' }}">
                            {{ $isFinished ? 'Selesai' : 'Aktif' }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 lg:justify-end">
                        <a href="{{ route('products.catalog.index') }}"
                           class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#cadbd7] bg-white px-3 py-1.5 text-xs font-semibold text-[#4d6b68] transition hover:border-[#033835] hover:bg-[#f3f7f6] hover:text-[#033835]">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
                            </svg>
                            Kembali
                        </a>

                        @if (\Illuminate\Support\Facades\Route::has('products.catalog.edit'))
                            <a href="{{ route('products.catalog.edit', $product->id) }}"
                               class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#033835]/25 bg-[#f3f7f6] px-3 py-1.5 text-xs font-semibold text-[#033835] transition hover:bg-[#e6f0ed]">
                                Edit Paket
                            </a>
                        @endif

                        @if (filled($product->code))
                            <button type="button"
                                    data-code="{{ $product->code }}"
                                    onclick="copyProductCode(this)"
                                    aria-live="polite"
                                    class="inline-flex min-w-[7rem] items-center justify-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 transition hover:border-amber-400 hover:bg-amber-100">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <rect width="14" height="14" x="8" y="8" rx="2"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>
                                </svg>
                                <span data-copy-label>Salin kode</span>
                            </button>
                        @endif

                        @if (filled($itineraryUrl))
                            <a href="{{ $itineraryUrl }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#033835] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#054e4a]">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m7 10 5 5 5-5M12 15V3"/>
                                </svg>
                                <span>Unduh Itinerary</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </header>

        <div class="grid items-start gap-4 lg:grid-cols-12">
            <aside class="{{ $card }} overflow-hidden lg:sticky lg:top-4 lg:order-2 lg:col-span-4">
                <div class="bg-[#033835] p-4 text-white">
                    <p class="text-xs text-white/70">Mulai dari, per jamaah</p>
                    <p class="mt-0.5 text-2xl font-bold tracking-tight tabular-nums">
                        {{ $minPrice ? $rupiah($minPrice) : 'Hubungi Admin' }}
                    </p>
                    @if ($minPrice && $maxPrice && $minPrice !== $maxPrice)
                        <p class="mt-0.5 text-[11px] text-white/75 tabular-nums">
                            Rentang {{ $rupiah($minPrice) }} – {{ $rupiah($maxPrice) }}
                        </p>
                    @endif

                    <div class="mb-1.5 mt-3.5 flex justify-between text-xs tabular-nums">
                        <span class="text-white/75">{{ number_format($filledSlot) }} dari {{ number_format($quota) }} terisi</span>
                        <span class="font-semibold">Sisa {{ number_format($remainingSlot) }}</span>
                    </div>
                    <div class="h-1.5 overflow-hidden rounded-full bg-white/20">
                        <div class="h-full rounded-full bg-[#f59e0b]" style="width: {{ $fillPercent }}%"></div>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2 rounded-lg bg-white/10 px-3 py-2 text-xs tabular-nums">
                        <div>
                            <p class="text-[10px] text-white/70">Sisa kursi</p>
                            <p class="text-sm font-bold text-white">{{ number_format($remainingSlot) }}</p>
                        </div>
                        <div class="border-l border-white/15 pl-2.5">
                            <p class="text-[10px] text-white/70">Total kursi</p>
                            <p class="text-sm font-bold text-white">{{ number_format($quota) }}</p>
                        </div>
                    </div>
                </div>

                {{-- Tabel rincian terisi per platform (JSON, default 0) --}}
                <div class="border-b border-[#eaf1ef] px-4 py-3">
                    <div class="mb-2 flex items-center justify-between">
                        <h2 class="text-xs font-semibold uppercase tracking-wide text-[#033835]">Terisi per Platform</h2>
                        <span class="text-[11px] font-semibold tabular-nums text-[#4d6b68]">
                            Total: {{ number_format($filledSlot) }}
                        </span>
                    </div>

                    <div class="overflow-x-auto rounded-lg border border-[#e3ece9]">
                        <table class="w-full border-collapse text-left text-xs tabular-nums">
                            <thead>
                                <tr class="border-b border-[#e3ece9] bg-[#f7faf9] text-[10px] font-semibold uppercase text-[#6a827f]">
                                    <th class="px-2.5 py-1.5">Platform</th>
                                    <th class="px-2.5 py-1.5 text-right">Terisi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#eaf1ef] bg-white">
                                @foreach ($channels as $row)
                                    <tr>
                                        <td class="px-2.5 py-1.5 font-medium text-[#0f2422]">{{ $row['channel'] }}</td>
                                        <td class="px-2.5 py-1.5 text-right font-semibold text-[#033835]">
                                            {{ number_format((int) $row['filled']) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <ul class="grid grid-cols-2 gap-2 p-3 lg:grid-cols-1 lg:gap-1.5">
                    @foreach ($roomTypes as [$room, $pax, $price])
                        <li class="flex flex-col justify-between gap-1 rounded-xl border border-[#e3ece9] bg-[#fafcfb] px-3.5 py-2.5 transition-colors hover:border-[#033835]/25 hover:bg-white lg:flex-row lg:items-center">
                            <div class="flex items-baseline gap-2">
                                <span class="text-sm font-semibold tracking-tight text-[#0f2422]">{{ $room }}</span>
                                <span class="text-[11px] font-medium text-[#7b918e]">{{ $pax }} pax</span>
                            </div>
                            <p class="text-sm font-semibold tabular-nums tracking-tight text-[#033835]">
                                {{ $rupiah($price) }}
                            </p>
                        </li>
                    @endforeach
                </ul>

                <dl class="space-y-1.5 border-t border-[#eaf1ef] px-4 py-3 text-sm">
                    @foreach ($extraPrices as $name => $price)
                        <div class="flex justify-between gap-3">
                            <dt class="text-[#6a827f]">{{ $name }}</dt>
                            <dd class="font-medium tabular-nums text-[#0f2422]">{{ $rupiah($price) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </aside>

            <div class="{{ $card }} min-w-0 overflow-hidden lg:order-1 lg:col-span-8">
                <nav class="flex gap-1 overflow-x-auto border-b border-[#eaf1ef] bg-[#fafcfb] px-2" role="tablist">
                    @foreach ($tabs as $key => $label)
                        <button type="button"
                                role="tab"
                                data-tab="{{ $key }}"
                                aria-selected="{{ $key === 'info' ? 'true' : 'false' }}"
                                class="shrink-0 whitespace-nowrap border-b-2 border-transparent px-3.5 py-2.5 text-sm font-semibold text-[#6a827f] transition hover:text-[#0f2422] aria-selected:border-[#033835] aria-selected:text-[#033835]">
                            {{ $label }}
                        </button>
                    @endforeach
                </nav>

                <section data-panel="info" role="tabpanel" class="space-y-4 p-4 sm:p-5">
                    @if ($images->isNotEmpty())
                        <div class="space-y-2">
                            <div class="relative overflow-hidden rounded-xl border border-[#dce8e5] bg-[#f3f7f6]">
                                <img id="mainPackageImage"
                                     src="{{ $images->first() }}"
                                     alt="{{ $product->title }}"
                                     class="h-60 w-full cursor-zoom-in object-contain sm:h-80"
                                     onclick="openImageLightbox(this.src)"
                                     onerror="this.closest('.relative').classList.add('hidden')">
                                <span class="pointer-events-none absolute bottom-2.5 right-2.5 rounded-lg bg-[#0f2422]/75 px-2.5 py-1 text-[11px] font-medium text-white">
                                    Klik untuk perbesar
                                </span>
                            </div>

                            @if ($images->count() > 1)
                                <div class="flex gap-2 overflow-x-auto pb-1">
                                    @foreach ($images as $i => $url)
                                        <button type="button"
                                                data-thumb
                                                onclick="selectPackageImage(this, '{{ e($url) }}')"
                                                class="h-14 w-20 shrink-0 overflow-hidden rounded-lg border-2 {{ $i === 0 ? 'border-[#033835]' : 'border-[#dce8e5]' }} bg-[#f3f7f6] transition hover:border-[#033835]">
                                            <img src="{{ $url }}" alt="Foto {{ $i + 1 }}" class="h-full w-full object-cover">
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="flex h-28 items-center justify-center rounded-xl border border-dashed border-[#cadbd7] bg-[#f3f7f6] text-sm text-[#6a827f]">
                            Belum ada gambar paket
                        </div>
                    @endif

                    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 rounded-xl border border-[#eaf1ef] bg-[#fafcfb] p-4 sm:grid-cols-3">
                        @foreach ($travelMeta as $name => $text)
                            <div class="min-w-0">
                                <dt class="text-xs text-[#6a827f]">{{ $name }}</dt>
                                <dd class="mt-0.5 break-words text-sm font-semibold text-[#0f2422]">
                                    {{ filled($text) ? $text : '-' }}
                                </dd>
                            </div>
                        @endforeach
                    </dl>

                    <div class="border-t border-[#eaf1ef] pt-4">
                        <h3 class="text-sm font-bold text-[#033835]">Deskripsi paket</h3>
                        <p class="mt-1.5 whitespace-pre-line text-sm leading-6 text-[#4d6b68]">
                            {{ filled($product->description ?? null) ? $product->description : 'Belum ada deskripsi paket.' }}
                        </p>
                    </div>
                </section>

                <section data-panel="itinerary" role="tabpanel" class="p-4 sm:p-5" hidden>
                    @if ($itineraryItems->isNotEmpty())
                        <ol class="ml-1.5 max-h-[520px] space-y-4 overflow-y-auto border-l-2 border-[#dce8e5] py-1">
                            @foreach ($itineraryItems as $i => $day)
                                <li class="relative pl-5">
                                    <span class="absolute -left-[5px] top-1.5 h-2.5 w-2.5 rounded-full bg-[#033835] ring-4 ring-white"></span>
                                    <p class="text-xs font-semibold text-[#033835]">
                                        {{ data_get($day, 'day') ?? 'Hari ke-' . ($i + 1) }}
                                        @if (filled(data_get($day, 'city') ?? data_get($day, 'kota')))
                                            <span class="font-normal text-[#6a827f]">&bull; {{ data_get($day, 'city') ?? data_get($day, 'kota') }}</span>
                                        @endif
                                    </p>
                                    <h3 class="mt-0.5 text-sm font-bold text-[#0f2422]">
                                        {{ data_get($day, 'title') ?? data_get($day, 'judul') ?? 'Agenda Perjalanan' }}
                                    </h3>
                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-[#4d6b68]">
                                        {{ data_get($day, 'description') ?? data_get($day, 'deskripsi') ?? (is_string($day) ? $day : '-') }}
                                    </p>
                                </li>
                            @endforeach
                        </ol>
                    @elseif ($isPdfItinerary)
                        <iframe src="{{ $itineraryUrl }}"
                                title="Itinerary"
                                loading="lazy"
                                class="h-[520px] w-full rounded-xl border border-[#dce8e5]"></iframe>
                    @elseif ($itineraryUrl)
                        <a href="{{ $itineraryUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 rounded-lg bg-[#033835] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#054e4a]">
                            Buka dokumen itinerary
                        </a>
                    @else
                        <div class="rounded-xl border border-dashed border-[#cadbd7] bg-[#f8fbfa] p-6 text-center text-sm text-[#6a827f]">
                            Itinerary belum dilampirkan. Tambahkan lewat form edit paket.
                        </div>
                    @endif
                </section>

                @if ($hotels->isNotEmpty())
                    <section data-panel="hotel" role="tabpanel" class="p-4 sm:p-5" hidden>
                        <ul class="grid gap-3 md:grid-cols-2">
                            @foreach ($hotels as $hotel)
                                @php $stars = max(0, min(5, (int) ($hotel['bintang'] ?? 0))); @endphp
                                <li class="rounded-xl border border-[#dce8e5] bg-[#fafcfb] p-4 text-sm">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="font-bold text-[#0f2422]">{{ $hotel['nama_hotel'] }}</p>
                                        @if ($stars)
                                            <span class="shrink-0 text-xs text-amber-500" aria-label="Bintang {{ $stars }}">
                                                {{ str_repeat('★', $stars) }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-[#4d6b68]">
                                        {{ $hotel['kota'] ?? '-' }}
                                        @if (filled($hotel['jarak'] ?? null))
                                            <span class="text-[#6a827f]">&bull; jarak {{ $hotel['jarak'] }}</span>
                                        @endif
                                    </p>
                                    <p class="mt-1 text-xs text-[#6a827f]">
                                        {{ filled($hotel['alamat'] ?? null) ? $hotel['alamat'] : 'Alamat belum dicantumkan' }}
                                    </p>
                                    @if (filled($hotel['latitude'] ?? null) && filled($hotel['longitude'] ?? null))
                                        <a href="https://www.google.com/maps?q={{ $hotel['latitude'] }},{{ $hotel['longitude'] }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="mt-2.5 inline-flex items-center gap-1 text-xs font-semibold text-[#033835] hover:underline">
                                            Lihat di Google Maps &rarr;
                                        </a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section data-panel="catatan" role="tabpanel" class="space-y-4 p-4 sm:p-5" hidden>
                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach (['Catatan internal' => $product->notes, 'Catatan approval' => $product->approval_notes] as $name => $text)
                            <div class="rounded-xl border border-[#dce8e5] bg-[#f8fbfa] p-4 text-sm">
                                <p class="text-xs font-semibold uppercase tracking-wide text-[#6a827f]">{{ $name }}</p>
                                <p class="mt-1.5 whitespace-pre-line break-words text-[#0f2422]">
                                    {{ filled($text) ? $text : '-' }}
                                </p>
                            </div>
                        @endforeach
                    </div>

                    <dl class="grid grid-cols-2 gap-3 rounded-xl border border-[#eaf1ef] bg-[#fafcfb] p-4 text-sm sm:grid-cols-3">
                        @foreach ([
                            'ID'               => $product->id,
                            'Dibuat oleh'      => $product->created_by,
                            'Disetujui oleh'   => $product->approved_by,
                            'Waktu approval' => $product->approved_at,
                            'Dibuat'           => $product->created_at,
                            'Diperbarui'       => $product->updated_at,
                        ] as $name => $text)
                            <div class="min-w-0">
                                <dt class="text-xs text-[#6a827f]">{{ $name }}</dt>
                                <dd class="mt-0.5 break-words font-semibold text-[#0f2422]">{{ $text ?? '-' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            </div>
        </div>
    </div>

    {{-- Lightbox gambar --}}
    <div id="imageLightbox"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-black/80 p-4"
         onclick="if (event.target === this) closeImageLightbox()">
        <div class="relative max-h-full max-w-5xl">
            <button type="button"
                    onclick="closeImageLightbox()"
                    class="absolute -top-10 right-0 rounded-lg bg-white/15 px-3 py-1.5 text-xs font-semibold text-white hover:bg-white/25">
                Tutup (ESC)
            </button>
            <img id="lightboxImg" src="" alt="{{ $product->title }}" class="max-h-[85vh] w-auto rounded-xl object-contain">
        </div>
    </div>

    @once
        @push('scripts')
            <script>
                document.querySelectorAll('[data-tab]').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const target = btn.dataset.tab;
                        document.querySelectorAll('[data-tab]').forEach(button => {
                            button.setAttribute('aria-selected', button === btn ? 'true' : 'false');
                        });
                        document.querySelectorAll('[data-panel]').forEach(panel => {
                            panel.hidden = panel.dataset.panel !== target;
                        });
                    });
                });

                function selectPackageImage(btn, url) {
                    const mainImg = document.getElementById('mainPackageImage');
                    if (mainImg) {
                        mainImg.src = url;
                        mainImg.closest('.relative')?.classList.remove('hidden');
                    }
                    document.querySelectorAll('[data-thumb]').forEach(el => {
                        el.classList.toggle('border-[#033835]', el === btn);
                        el.classList.toggle('border-[#dce8e5]', el !== btn);
                    });
                }

                function openImageLightbox(src) {
                    const modal = document.getElementById('imageLightbox');
                    const img = document.getElementById('lightboxImg');
                    if (!modal || !img || !src) return;
                    img.src = src;
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                }

                function closeImageLightbox() {
                    const modal = document.getElementById('imageLightbox');
                    if (!modal) return;
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }

                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') closeImageLightbox();
                });

                function copyProductCode(btn) {
                    const code = btn.dataset.code || '';
                    const label = btn.querySelector('[data-copy-label]') || btn;

                    const setFeedback = (text) => {
                        label.textContent = text;
                        clearTimeout(btn._copyTimer);
                        btn._copyTimer = setTimeout(() => {
                            label.textContent = 'Salin kode';
                        }, 1800);
                    };

                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(code)
                            .then(() => setFeedback('Kode disalin'))
                            .catch(() => fallbackCopy(code, setFeedback));
                    } else {
                        fallbackCopy(code, setFeedback);
                    }

                    function fallbackCopy(text, done) {
                        const ta = document.createElement('textarea');
                        ta.value = text;
                        ta.setAttribute('readonly', '');
                        ta.style.position = 'fixed';
                        ta.style.opacity = '0';
                        document.body.appendChild(ta);
                        ta.select();
                        try {
                            document.execCommand('copy');
                            done('Kode disalin');
                        } catch {
                            done('Gagal menyalin');
                        } finally {
                            document.body.removeChild(ta);
                        }
                    }
                }
            </script>
        @endpush
    @endonce
@endsection
