@extends('layouts.app')

@section('title', 'Detail Paket')
@section('breadcrumb', 'Produk & Keberangkatan / Catalog Paket / Detail')

@section('content')
    @php
        $departureDate = $product->departure_date
            ? \Illuminate\Support\Carbon::parse($product->departure_date)
            : null;
        $isFinished = $departureDate && $departureDate->lt(today());

        // Hotels (JSON string / array / Collection)
        $rawHotels = data_get($product, 'hotels');
        if (is_string($rawHotels)) {
            $rawHotels = json_decode($rawHotels, true);
        } elseif ($rawHotels instanceof \Illuminate\Support\Collection) {
            $rawHotels = $rawHotels->toArray();
        }
        $hotels = collect(is_array($rawHotels) ? $rawHotels : [])
            ->filter(fn ($h) => is_array($h) && filled($h['nama_hotel'] ?? null))
            ->values();

        // Path storage diubah jadi URL publik
        $toUrl = fn ($path) => (preg_match('/^https?:\/\//i', $path) || str_starts_with($path, '/'))
            ? $path
            : \Illuminate\Support\Facades\Storage::url($path);

        // Gambar (string path/URL atau JSON array)
        $rawImages = data_get($product, 'image_url');
        if (is_string($rawImages)) {
            $trimmed = trim($rawImages);
            $rawImages = str_starts_with($trimmed, '[') ? json_decode($trimmed, true) : [$trimmed];
        }
        $images = collect(is_array($rawImages) ? $rawImages : [])
            ->filter(fn ($img) => is_string($img) && filled(trim($img)))
            ->map(fn ($img) => $toUrl(trim($img)))
            ->values();

        // Itinerary (URL/path file atau JSON array hari)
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

        // Kuota
        $quota = (int) ($product->quota ?? 0);
        $filledSlot = (int) ($product->filled_slot ?? 0);
        $remainingSlot = max(0, $quota - $filledSlot);
        $fillPercent = $quota > 0 ? min(100, round(($filledSlot / $quota) * 100)) : 0;

        // Harga
        $roomTypes = [
            ['label' => 'Quinta', 'desc' => '5 jamaah / kamar', 'price' => $product->price_quinta],
            ['label' => 'Quad',   'desc' => '4 jamaah / kamar', 'price' => $product->price_quad],
            ['label' => 'Triple', 'desc' => '3 jamaah / kamar', 'price' => $product->price_triple],
            ['label' => 'Double', 'desc' => '2 jamaah / kamar', 'price' => $product->price_double],
        ];
        $extraPrices = [
            ['label' => 'Infant (Bayi)', 'price' => $product->price_infant],
            ['label' => 'Perlengkapan', 'price' => $product->price_equipment],
        ];
        $validRoomPrices = collect($roomTypes)
            ->pluck('price')
            ->filter(fn ($p) => is_numeric($p) && (float) $p > 0)
            ->map(fn ($p) => (float) $p);
        $minPrice = isset($prices) && $prices->isNotEmpty()
            ? $prices->min()
            : $validRoomPrices->min();

        // Status
        $statusKey = strtolower((string) ($product->status ?? 'draft'));
        $statusBadge = match ($statusKey) {
            'approved', 'published' => ['label' => 'Disetujui', 'cls' => 'bg-emerald-50 text-emerald-700'],
            'pending'  => ['label' => 'Menunggu Persetujuan', 'cls' => 'bg-amber-50 text-amber-700'],
            'rejected' => ['label' => 'Ditolak', 'cls' => 'bg-rose-50 text-rose-700'],
            default    => ['label' => ucfirst($statusKey ?: 'Draft'), 'cls' => 'bg-slate-100 text-slate-600'],
        };

        $travelMeta = [
            ['label' => 'Maskapai', 'value' => $product->airline],
            ['label' => 'Kode Penerbangan', 'value' => $product->flight_code],
            ['label' => 'Kota Keberangkatan', 'value' => $product->departure_city],
            ['label' => 'Kota Tujuan', 'value' => $product->arrival_city],
            ['label' => 'Tanggal Keberangkatan', 'value' => $departureDate?->translatedFormat('d F Y')],
            ['label' => 'Durasi Perjalanan', 'value' => $product->duration_days ? $product->duration_days . ' Hari' : null],
            ['label' => 'Kategori', 'value' => $product->category],
            ['label' => 'Katalog Publik', 'value' => !empty($product->is_catalog_published) ? 'Dipublikasikan' : 'Belum Dipublikasikan'],
            ['label' => 'Status Publikasi', 'value' => !empty($product->published) ? 'Published' : 'Unpublished'],
        ];

        $card = 'scroll-mt-6 rounded-2xl bg-white p-4 sm:p-5 ring-1 ring-slate-200/70';
        $h2 = 'text-lg font-semibold tracking-tight text-slate-900';
        $btn = 'inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#033835]';
        $rupiah = fn ($v) => is_numeric($v) && $v > 0 ? 'Rp ' . number_format($v, 0, ',', '.') : '-';
    @endphp

    <div class="mx-auto max-w-7xl space-y-4">
        {{-- Header --}}
        <header class="space-y-2">
            <a href="{{ route('products.catalog.index') }}" class="text-sm text-slate-500 hover:text-[#033835]">&larr; Katalog Paket</a>

            <div class="flex flex-wrap items-center gap-4">
                <div class="min-w-0 flex-1 basis-64 space-y-1">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-medium">
                        <span class="rounded-full px-2.5 py-1 {{ $statusBadge['cls'] }}">{{ $statusBadge['label'] }}</span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-600">{{ $isFinished ? 'Selesai' : 'Aktif' }}</span>
                        <span class="text-slate-500">{{ $product->code }}, {{ $product->category ?? 'Paket Perjalanan' }}</span>
                    </div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 ">{{ $product->title }}</h1>
                    <p class="text-sm text-slate-500">{{ $product->departure_city ?? '-' }} ke {{ $product->arrival_city ?? '-' }}, {{ $departureDate?->translatedFormat('d M Y') ?? 'tanggal belum diisi' }}</p>
                </div>

                <div class="flex gap-2">
                    <button type="button" data-code="{{ $product->code }}"
                            onclick="navigator.clipboard.writeText(this.dataset.code); this.textContent='Kode disalin'; setTimeout(() => this.textContent='Salin kode', 1800)"
                            class="{{ $btn }} bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50">Salin kode</button>
                    @if($itineraryUrl)
                        <a href="{{ $itineraryUrl }}" target="_blank" rel="noopener" class="{{ $btn }} bg-[#033835] text-white hover:bg-[#054e4a]">Unduh itinerary</a>
                    @endif
                </div>
            </div>
        </header>

        <div class="grid items-start gap-4 lg:grid-cols-12">
            <div class="min-w-0 lg:col-span-8">
                <nav class="mb-3 flex gap-1 overflow-x-auto rounded-xl bg-slate-100 p-1">
                    @foreach(array_filter(['info' => 'Informasi', 'itinerary' => 'Itinerary', 'hotel' => $hotels->isNotEmpty() ? 'Hotel (' . $hotels->count() . ')' : null, 'catatan' => 'Catatan']) as $key => $label)
                        <button type="button" data-tab="{{ $key }}" aria-pressed="{{ $key === 'info' ? 'true' : 'false' }}"
                                class="flex-1 whitespace-nowrap rounded-lg px-4 py-2 text-sm font-medium text-slate-500 aria-pressed:bg-white aria-pressed:text-[#033835] aria-pressed:shadow-sm">{{ $label }}</button>
                    @endforeach
                </nav>
                <section data-panel="info" class="{{ $card }}">
                <div class="mb-4">
                    @if($images->isNotEmpty())
                        <img id="mainPackageImage" src="{{ $images->first() }}" alt="{{ $product->title }}"
                             class="h-56 w-full rounded-2xl bg-slate-100 object-contain sm:h-72">
                        @if($images->count() > 1)
                            <div class="mt-2 flex gap-2 overflow-x-auto">
                                @foreach($images as $i => $url)
                                    <button type="button" onclick="document.getElementById('mainPackageImage').src = this.firstElementChild.src"
                                            class="h-14 w-20 shrink-0 overflow-hidden rounded-lg ring-1 ring-slate-200">
                                        <img src="{{ $url }}" alt="Foto {{ $i + 1 }}" class="h-full w-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <div class="flex h-32 items-center justify-center rounded-2xl bg-slate-100 text-sm text-slate-500">Belum ada gambar paket</div>
                    @endif
                </div>
                    <dl class="grid gap-x-6 sm:grid-cols-2">
                        @foreach($travelMeta as $item)
                            <div class="flex justify-between gap-4 border-b border-slate-100 py-2 text-sm">
                                <dt class="text-slate-500">{{ $item['label'] }}</dt>
                                <dd class="text-right font-medium text-slate-900">{{ filled($item['value']) ? $item['value'] : '-' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    @if(filled($product->description ?? null))
                        <h3 class="mt-6 font-semibold text-slate-900">Deskripsi paket</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-600">{{ $product->description }}</p>
                    @endif
                </section>

                <section data-panel="itinerary" class="{{ $card }}" hidden>
                    @if($itineraryItems->isNotEmpty())
                        <ol class="ml-1.5 max-h-[460px] overflow-y-auto border-l border-slate-200">
                            @foreach($itineraryItems as $i => $day)
                                <li class="relative pb-4 pl-6 last:pb-0">
                                    <span class="absolute left-0 top-1.5 h-2.5 w-2.5 rounded-full bg-[#033835]"></span>
                                    <p class="text-xs text-slate-500">{{ data_get($day, 'day') ?? 'Hari ke-' . ($i + 1) }} {{ data_get($day, 'city') ?? data_get($day, 'kota') }}</p>
                                    <h3 class="font-semibold text-slate-900">{{ data_get($day, 'title') ?? data_get($day, 'judul') ?? 'Agenda Perjalanan' }}</h3>
                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ data_get($day, 'description') ?? data_get($day, 'deskripsi') ?? (is_string($day) ? $day : '-') }}</p>
                                </li>
                            @endforeach
                        </ol>
                    @elseif($isPdfItinerary)
                        <iframe src="{{ $itineraryUrl }}" title="Itinerary" loading="lazy" class="h-[460px] w-full rounded-xl ring-1 ring-slate-200"></iframe>
                    @elseif($itineraryUrl)
                        <a href="{{ $itineraryUrl }}" target="_blank" rel="noopener" class="{{ $btn }} mt-4 bg-slate-100 text-[#033835]">Buka dokumen itinerary</a>
                    @else
                        <p class="mt-3 text-sm text-slate-500">Itinerary belum dilampirkan. Tambahkan lewat form edit paket.</p>
                    @endif
                </section>

                @if($hotels->isNotEmpty())
                    <section data-panel="hotel" class="{{ $card }}" hidden>
                        <ul class="grid gap-x-6 md:grid-cols-2">
                            @foreach($hotels as $hotel)
                                @php $stars = max(0, min(5, (int) ($hotel['bintang'] ?? 0))); @endphp
                                <li class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 py-3">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900">{{ $hotel['nama_hotel'] }}
                                            @if($stars)<span class="ml-1 text-sm text-amber-500" aria-label="Bintang {{ $stars }}">{{ str_repeat('★', $stars) }}</span>@endif
                                        </p>
                                        <p class="text-sm text-slate-600">{{ $hotel['kota'] ?? '-' }}@if(filled($hotel['jarak'] ?? null)), jarak {{ $hotel['jarak'] }}@endif</p>
                                        <p class="text-sm text-slate-500">{{ filled($hotel['alamat'] ?? null) ? $hotel['alamat'] : 'Alamat belum dicantumkan' }}</p>
                                    </div>
                                    @if(filled($hotel['latitude'] ?? null) && filled($hotel['longitude'] ?? null))
                                        <a href="https://www.google.com/maps?q={{ $hotel['latitude'] }},{{ $hotel['longitude'] }}" target="_blank" rel="noopener" class="text-sm font-medium text-[#033835] hover:underline">Lihat peta</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section data-panel="catatan" class="{{ $card }}" hidden>
                    <div class="mt-4 grid gap-4 md:grid-cols-2">
                        @foreach(['Catatan internal' => $product->notes, 'Catatan approval' => $product->approval_notes] as $label => $text)
                            <div class="rounded-xl bg-slate-50 p-4 text-sm">
                                <p class="text-slate-500">{{ $label }}</p>
                                <p class="mt-1 whitespace-pre-line text-slate-900">{{ filled($text) ? $text : '-' }}</p>
                            </div>
                        @endforeach
                    </div>
                    <dl class="mt-5 grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                        @foreach(['ID' => $product->id, 'Dibuat oleh' => $product->created_by, 'Disetujui oleh' => $product->approved_by, 'Waktu approval' => $product->approved_at, 'Dibuat' => $product->created_at, 'Diperbarui' => $product->updated_at] as $label => $value)
                            <div>
                                <dt class="text-slate-500">{{ $label }}</dt>
                                <dd class="font-medium text-slate-900">{{ $value ?? '-' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            </div>

            {{-- Harga --}}
            <aside class="lg:sticky lg:top-4 lg:col-span-4">
                <div class="{{ $card }}">
                    <p class="text-sm text-slate-500">Mulai dari, per jamaah</p>
                    <p class="text-2xl font-bold tracking-tight text-[#033835]">{{ $minPrice ? $rupiah($minPrice) : 'Hubungi Admin' }}</p>

                    <div class="mt-3">
                        <div class="mb-2 flex justify-between text-sm">
                            <span class="text-slate-500">{{ $filledSlot }} dari {{ $quota }} terisi</span>
                            <span class="font-semibold text-slate-900">Sisa {{ $remainingSlot }}</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-[#033835]" style="width: {{ $fillPercent }}%"></div>
                        </div>
                    </div>

                    <ul class="mt-3 divide-y divide-slate-100">
                        @foreach($roomTypes as $room)
                            @php $cheapest = $minPrice && (float) $room['price'] === (float) $minPrice; @endphp
                            <li class="flex items-center justify-between rounded-lg px-2 py-2 {{ $cheapest ? 'bg-emerald-50' : '' }}">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">{{ $room['label'] }}</p>
                                    <p class="text-xs text-slate-500">{{ $room['desc'] }}</p>
                                </div>
                                <p class="text-sm font-semibold tabular-nums text-slate-900">{{ $rupiah($room['price']) }}</p>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="space-y-1 border-t border-slate-100 px-2 pt-3 text-sm">
                        @foreach($extraPrices as $extra)
                            <div class="flex justify-between">
                                <dt class="text-slate-500">{{ $extra['label'] }}</dt>
                                <dd class="font-medium tabular-nums text-slate-900">{{ $rupiah($extra['price']) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </aside>
        </div>
    </div>
    <script>
        document.querySelectorAll('[data-tab]').forEach(btn => btn.addEventListener('click', () => {
            document.querySelectorAll('[data-tab]').forEach(b => b.setAttribute('aria-pressed', b === btn));
            document.querySelectorAll('[data-panel]').forEach(p => p.hidden = p.dataset.panel !== btn.dataset.tab);
        }));
    </script>
@endsection
