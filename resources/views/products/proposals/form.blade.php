@extends('layouts.app')

@section('title', ($isEdit ?? false) ? 'Edit Produk' : 'Ajukan Produk')
@section('breadcrumb', 'Produk / Pengajuan Produk')

@section('content')
    @php
        $isEdit = $isEdit ?? false;
        $product = $product ?? null;

        $value = fn ($key, $default = '') => old($key, $product->{$key} ?? $default);

        $oldHotels = old('hotels', $product->hotels_decoded ?? []);

        if (is_string($oldHotels)) {
            $oldHotels = json_decode($oldHotels, true) ?: [];
        }

        $hotelMaster = collect($hotels ?? [])
            ->map(fn ($h) => [
                'id' => $h->id,
                'nama_hotel' => $h->name,
                'kota' => $h->city_name,
                'jarak' => $h->distance,
                'bintang' => $h->star,
                'alamat' => $h->address,
                'latitude' => $h->latitude,
                'longitude' => $h->longitude,
            ])->values();

        $input = 'w-full min-w-0 rounded-lg border border-[#dce8e5] bg-[#f9fcfb] px-3 py-1.5 text-base sm:text-sm text-[#0f2422] focus:border-[#033835] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#033835] disabled:bg-[#eaf1ef] disabled:text-[#4d6b68]';
        $label = 'mb-1 block text-xs font-semibold text-[#4d6b68]';
        $card = 'rounded-xl border border-[#dce8e5] bg-white p-4 shadow-sm';
        $heading = 'mb-3 text-sm font-bold text-[#033835]';
        $hint = 'mt-1 text-xs text-[#6a827f]';
        $file = 'block w-full text-xs text-[#4d6b68] file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#e6efed] file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#033835]';
        $req = '<span class="text-red-500" aria-hidden="true">*</span>';
    @endphp

    <div class="mx-auto max-w-7xl">
        <div class="mb-4">
            <h1 class="text-xl font-bold tracking-tight text-[#0f2422] sm:text-2xl">
                {{ $isEdit ? 'Edit produk' : 'Ajukan produk baru' }}
            </h1>
            <p class="text-sm text-[#58706d]">
                {{ $isEdit ? 'Perbarui informasi produk.' : 'Simpan sebagai draft terlebih dahulu.' }}
                @if ($isEdit)
                    <span class="ml-1 inline-block rounded-md bg-[#e6efed] px-2 py-0.5 font-mono text-xs text-[#033835]">{{ $product->code }}</span>
                @endif
            </p>
            <p class="mt-1 text-xs text-[#6a827f]">
                Kolom bertanda <span class="text-red-500">*</span> wajib diisi.
            </p>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST"
              action="{{ $isEdit ? route('products.proposals.update', $product->id) : route('products.proposals.store') }}"
              enctype="multipart/form-data">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid items-start gap-3 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                <div class="min-w-0 space-y-3">
                    <section class="{{ $card }}">
                        <h2 class="{{ $heading }}">Paket</h2>

                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-6">
                            <div class="col-span-2 sm:col-span-4">
                                <label class="{{ $label }}" for="title">Nama paket {!! $req !!}</label>
                                <input id="title" name="title" value="{{ $value('title') }}" required placeholder="Umrah Reguler 9 Hari" class="{{ $input }}">
                            </div>

                            <div class="col-span-2">
                                <label class="{{ $label }}" for="category">Tipe paket {!! $req !!}</label>
                                <select id="category" name="category" required class="{{ $input }}">
                                    <option value="">Pilih tipe</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category }}" @selected($value('category', 'Umrah') === $category)>{{ $category }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-span-2">
                                <label class="{{ $label }}" for="departure_date">Tanggal berangkat {!! $req !!}</label>
                                <input id="departure_date" name="departure_date" type="date" value="{{ $value('departure_date') }}" required class="{{ $input }}">
                            </div>

                            <div class="sm:col-span-2">
                                <label class="{{ $label }}" for="duration_days">Jumlah hari {!! $req !!}</label>
                                <input id="duration_days" name="duration_days" type="number" min="1" max="120" value="{{ $value('duration_days', 0) }}" required class="{{ $input }}">
                            </div>

                            <div class="sm:col-span-2">
                                <label class="{{ $label }}" for="quota">Total kursi {!! $req !!}</label>
                                <input id="quota" name="quota" type="number" min="1" max="5000" value="{{ $value('quota', 30) }}" required class="{{ $input }}">
                            </div>
                        </div>
                    </section>

                    <section class="{{ $card }}">
                        <h2 class="{{ $heading }}">Penerbangan</h2>

                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ([
                                ['airline', 'Maskapai', $airlines],
                                ['flight_code', 'Nomor penerbangan', null],
                                ['departure_city', 'Kota keberangkatan', $departures],
                                ['arrival_city', 'Kota tujuan', $destinations],
                            ] as [$name, $text, $options])
                                <div>
                                    <label class="{{ $label }}" for="{{ $name }}">{{ $text }} {!! $req !!}</label>

                                    @if ($options === null)
                                        <input id="{{ $name }}" name="{{ $name }}" value="{{ $value($name) }}" required placeholder="SV823" class="{{ $input }}">
                                    @else
                                        <select id="{{ $name }}" name="{{ $name }}" required class="{{ $input }}">
                                            <option value="">Pilih {{ strtolower($text) }}</option>
                                            @foreach ($options as $option)
                                                <option value="{{ $option->name }}" @selected($value($name) === $option->name)>{{ $option->name }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section class="{{ $card }}">
                        <h2 class="text-sm font-bold text-[#033835]">Hotel</h2>
                        <p class="{{ $hint }} mb-3">Makkah, Madinah, dan Jeddah boleh dikosongkan. Hotel tambahan bebas di kota mana saja.</p>

                        <div id="hotel_rows" class="divide-y divide-[#eaf1ef]"></div>
                        <button type="button" id="add_hotel" class="mt-2 w-full rounded-lg border border-dashed border-[#9dbab4] py-2 text-sm font-semibold text-[#033835] hover:bg-[#f3f7f6]">+ Tambah hotel</button>
                        <input type="hidden" name="hotels" id="hotels_json">
                    </section>
                </div>

                <section class="{{ $card }} min-w-0 space-y-4">
                    <h2 class="text-sm font-bold text-[#033835]">Media dan deskripsi</h2>

                    <div>
                        <label class="{{ $label }}" for="image">
                            Gambar paket
                            @if (empty($product?->image_url))
                                {!! $req !!}
                            @endif
                        </label>
                        <img id="image_preview" src="{{ $product->image_url ?? '' }}" alt="Pratinjau gambar paket"
                             class="mb-2 aspect-video w-full rounded-lg object-cover {{ !empty($product?->image_url) ? '' : 'hidden' }}">
                        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                               @required(empty($product?->image_url)) class="{{ $file }}">
                        <p class="{{ $hint }}">JPG, PNG, WebP. Maksimal 2 MB.</p>
                    </div>

                    <div>
                        <label class="{{ $label }}" for="itinerary">
                            Itinerary
                            @if (empty($product?->itinerary_url))
                                {!! $req !!}
                            @endif
                        </label>
                        <input id="itinerary" name="itinerary" type="file" accept="application/pdf"
                               @required(empty($product?->itinerary_url)) class="{{ $file }}">
                        <p class="{{ $hint }}">PDF. Maksimal 5 MB.</p>

                        @if (!empty($product?->itinerary_url))
                            <a href="{{ $product->itinerary_url }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-block text-xs font-semibold text-[#033835] underline">Lihat itinerary saat ini</a>
                        @endif
                    </div>

                    <div>
                        <label class="{{ $label }}" for="notes">Deskripsi / Catatan</label>
                        <textarea id="notes" name="notes" rows="4" class="{{ $input }}">{{ $value('notes') }}</textarea>
                    </div>
                </section>
            </div>

            <div class="sticky bottom-0 z-10 mt-3 flex gap-2 rounded-t-xl border border-[#dce8e5] bg-white/95 p-3 backdrop-blur sm:justify-end">
                <a href="{{ route('products.proposals.index') }}" class="flex-1 rounded-lg border border-[#cadbd7] px-4 py-2 text-center text-sm font-semibold text-[#0f2422] hover:bg-[#f3f7f6] sm:flex-none">Batal</a>
                <button type="submit" class="flex-1 rounded-lg bg-[#033835] px-5 py-2 text-sm font-semibold text-white hover:bg-[#054e4a] sm:flex-none">
                    {{ $isEdit ? 'Simpan perubahan' : 'Simpan draft' }}
                </button>
            </div>
        </form>
    </div>

    <template id="hotel_template">
    <div class="hotel-row grid grid-cols-[minmax(0,1fr)_2.25rem] items-start gap-2 py-3 sm:grid-cols-[9rem_minmax(0,1fr)_2.25rem]">
        <select data-city aria-label="Kota hotel" class="{{ $input }}"></select>

        <div class="col-span-2 row-start-2 min-w-0 sm:col-span-1 sm:col-start-2 sm:row-start-1">
            <select data-hotel aria-label="Nama hotel" class="{{ $input }}"></select>
            <p data-info class="mt-1 text-xs text-[#6a827f]"></p>
        </div>

        <button
            type="button"
            data-remove
            aria-label="Hapus hotel"
            title="Hapus hotel"
            class="col-start-2 row-start-1 h-9 rounded-lg text-xl leading-none text-red-600 hover:bg-red-50 sm:col-start-3"
            >&times;</button>
        </div>
    </template>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const master = @json($hotelMaster);
            const cityNames = @json(collect($cities ?? [])->pluck('name')->values());
            const saved = @json(array_values($oldHotels));

            const rows = document.getElementById('hotel_rows');
            const template = document.getElementById('hotel_template');
            const json = document.getElementById('hotels_json');
            const addButton = document.getElementById('add_hotel');

            const same = (a, b) =>
                String(a || '').trim().toLowerCase() ===
                String(b || '').trim().toLowerCase();

            const allCities = [
                ...new Set([
                    ...cityNames,
                    ...master.map(h => h.kota)
                ].filter(Boolean))
            ];

            function fillHotels(row, selectedId = '') {
                const citySelect = row.querySelector('[data-city]');
                const hotelSelect = row.querySelector('[data-hotel]');
                const info = row.querySelector('[data-info]');

                const city = citySelect.value;

                const list = master.filter(h => same(h.kota, city));

                hotelSelect.replaceChildren(
                    new Option(
                        !city
                            ? 'Pilih kota terlebih dahulu'
                            : list.length
                                ? 'Pilih hotel ' + city
                                : 'Belum ada hotel di ' + city,
                        ''
                    )
                );

                list.forEach(hotel => {
                    const label = hotel.nama_hotel +
                        (hotel.bintang ? ' (' + hotel.bintang + ' bintang)' : '');

                    hotelSelect.add(new Option(label, hotel.id));
                });

                if (selectedId && list.some(h => String(h.id) === String(selectedId))) {
                    hotelSelect.value = String(selectedId);
                }

                updateInfo(row);
            }

            function updateInfo(row) {
                const id = row.querySelector('[data-hotel]').value;
                const info = row.querySelector('[data-info]');

                const hotel = master.find(h => String(h.id) === String(id));

                if (!hotel) {
                    info.textContent = '';
                    return;
                }

                const details = [];

                if (hotel.jarak) {
                    details.push('Jarak: ' + hotel.jarak);
                }

                if (hotel.alamat) {
                    details.push(hotel.alamat);
                }

                info.textContent = details.join(' | ');
            }

            function sync() {
                const selected = [];

                rows.querySelectorAll('.hotel-row').forEach(row => {
                    const id = row.querySelector('[data-hotel]').value;

                    const hotel = master.find(h => String(h.id) === String(id));

                    if (hotel) {
                        selected.push({
                            id: hotel.id,
                            nama_hotel: hotel.nama_hotel,
                            kota: hotel.kota,
                            jarak: hotel.jarak,
                            bintang: hotel.bintang,
                            alamat: hotel.alamat,
                            latitude: hotel.latitude,
                            longitude: hotel.longitude
                        });
                    }
                });

                json.value = JSON.stringify(selected);
            }

            function addRow({ city = '', id = '', fixed = false } = {}) {
                const row = template.content.firstElementChild.cloneNode(true);

                const citySelect = row.querySelector('[data-city]');
                const removeButton = row.querySelector('[data-remove]');

                if (!fixed) {
                    citySelect.add(new Option('Pilih kota', ''));
                }

                allCities.forEach(name => {
                    citySelect.add(new Option(name, name));
                });

                const selectedCity = allCities.find(name => same(name, city));

                citySelect.value = selectedCity || '';

                if (fixed) {
                    citySelect.disabled = true;
                    removeButton.classList.add('invisible');
                }

                rows.appendChild(row);

                fillHotels(row, id);
            }

            rows.addEventListener('change', function (event) {
                const row = event.target.closest('.hotel-row');

                if (!row) return;

                if (event.target.matches('[data-city]')) {
                    fillHotels(row);
                }

                if (event.target.matches('[data-hotel]')) {
                    updateInfo(row);
                }

                sync();
            });

            rows.addEventListener('click', function (event) {
                const button = event.target.closest('[data-remove]');

                if (!button) return;

                button.closest('.hotel-row').remove();

                sync();
            });

            addButton.addEventListener('click', function () {
                addRow();
                sync();
            });

            const extra = [...saved];

            ['Makkah', 'Madinah', 'Jeddah'].forEach(city => {
                const index = extra.findIndex(h => same(h.kota, city));

                const found = index >= 0
                    ? extra.splice(index, 1)[0]
                    : null;

                addRow({
                    city,
                    id: found?.id || '',
                    fixed: true
                });
            });

            extra.forEach(hotel => {
                addRow({
                    city: hotel.kota || '',
                    id: hotel.id || ''
                });
            });

            sync();

            document.getElementById('image').addEventListener('change', function (event) {
                const file = event.target.files?.[0];

                const preview = document.getElementById('image_preview');

                if (!file) return;

                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                    alert('Format gambar harus JPG, PNG, atau WebP.');

                    event.target.value = '';

                    return;
                }

                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran gambar maksimal 2 MB.');

                    event.target.value = '';

                    return;
                }

                if (preview.dataset.objectUrl) {
                    URL.revokeObjectURL(preview.dataset.objectUrl);
                }

                const objectUrl = URL.createObjectURL(file);

                preview.src = objectUrl;
                preview.dataset.objectUrl = objectUrl;
                preview.classList.remove('hidden');
            });
        });
        </script>
@endsection
