
@extends('layouts.app')

@section('title', ($isEdit ?? false) ? 'Edit Produk' : 'Ajukan Produk')
@section('breadcrumb', 'Produk & Keberangkatan / Pengajuan Produk')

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

        $input = 'w-full rounded-lg border border-[#cadbd7] bg-white px-3 py-2 text-sm text-[#0f2422] focus:border-[#033835] focus:ring-1 focus:ring-[#033835]';
        $label = 'block text-sm font-medium text-[#0f2422] mb-1';
        $section = 'grid gap-4 p-5 sm:p-6 lg:grid-cols-[200px_1fr] lg:gap-8';
        $heading = 'font-semibold text-[#033835]';
        $hint = 'mt-1 text-xs text-[#58706d]';

        $published = old('published', $product->published_decoded ?? []);
    @endphp

    <div class="max-w-7xl mx-auto">
        <div class="mb-5">
            <h1 class="text-2xl font-bold text-[#0f2422]">
                {{ $isEdit ? 'Edit produk' : 'Ajukan produk baru' }}
            </h1>
            <p class="text-sm text-[#58706d]">
                {{ $isEdit ? 'Perbarui informasi produk.' : 'Simpan sebagai draft terlebih dahulu.' }}
            </p>

            @if ($isEdit)
                <p class="mt-2 text-xs text-[#58706d]">
                    Kode produk: <strong>{{ $product->code }}</strong>
                </p>
            @endif
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ $isEdit ? route('products.proposals.update', $product->id) : route('products.proposals.store') }}"
            enctype="multipart/form-data"
        >
            @csrf

            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="rounded-xl border border-[#dce8e5] bg-white divide-y divide-[#dce8e5]">
                <section class="{{ $section }}">
                    <h2 class="{{ $heading }}">Paket</h2>

                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-6">
                        <div class="col-span-2 sm:col-span-4">
                            <label class="{{ $label }}" for="title">Nama paket</label>
                            <input id="title" name="title" value="{{ $value('title') }}" required placeholder="Umrah Reguler 9 Hari" class="{{ $input }}">
                        </div>

                        <div class="col-span-2">
                            <label class="{{ $label }}" for="category">Tipe paket</label>
                            <select id="category" name="category" required class="{{ $input }}">
                                <option value="">Pilih tipe</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category }}" @selected($value('category', 'Umrah') === $category)>{{ $category }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-span-2">
                            <label class="{{ $label }}" for="departure_date">Tanggal berangkat</label>
                            <input id="departure_date" name="departure_date" type="date" value="{{ $value('departure_date') }}" class="{{ $input }}">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="{{ $label }}" for="duration_days">Jumlah hari</label>
                            <input id="duration_days" name="duration_days" type="number" min="1" max="60" value="{{ $value('duration_days', 9) }}" required class="{{ $input }}">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="{{ $label }}" for="quota">Total kursi</label>
                            <input id="quota" name="quota" type="number" min="1" max="5000" value="{{ $value('quota', 30) }}" required class="{{ $input }}">
                        </div>
                    </div>
                </section>

                <section class="{{ $section }}">
                    <h2 class="{{ $heading }}">Penerbangan</h2>

                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ([
                            ['airline', 'Maskapai', $airlines],
                            ['flight_code', 'Nomor penerbangan', null],
                            ['departure_city', 'Kota keberangkatan', $departures],
                            ['arrival_city', 'Kota tujuan', $destinations],
                        ] as [$name, $text, $options])
                            <div>
                                <label class="{{ $label }}" for="{{ $name }}">{{ $text }}</label>

                                @if ($options === null)
                                    <input id="{{ $name }}" name="{{ $name }}" value="{{ $value($name) }}" placeholder="SV823" class="{{ $input }}">
                                @else
                                    <select id="{{ $name }}" name="{{ $name }}" class="{{ $input }}">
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

                <section class="{{ $section }}">
                    <div>
                        <h2 class="{{ $heading }}">Hotel</h2>
                        <p class="{{ $hint }}">Makkah, Madinah, dan Jeddah boleh dikosongkan. Hotel tambahan bebas di kota mana saja.</p>
                    </div>

                    <div>
                        <div id="hotel_rows" class="space-y-3"></div>
                        <button type="button" id="add_hotel" class="mt-3 w-full rounded-lg border border-dashed border-[#9dbab4] py-2 text-sm font-medium text-[#033835] hover:bg-[#f3f7f6]">Tambah hotel</button>
                        <input type="hidden" name="hotels" id="hotels_json">
                    </div>
                </section>

                <section class="{{ $section }}">
                    <h2 class="{{ $heading }}">Media dan deskripsi</h2>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="{{ $label }}" for="image">Gambar paket</label>
                            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="{{ $input }}">
                            <p class="{{ $hint }}">JPG, PNG, WebP. Maksimal 2 MB.</p>

                            <img
                                id="image_preview"
                                src="{{ $product->image_url ?? '' }}"
                                alt="Pratinjau gambar paket"
                                class="mt-2 h-40 w-full rounded-lg object-cover {{ !empty($product?->image_url) ? '' : 'hidden' }}"
                            >
                        </div>

                        <div>
                            <label class="{{ $label }}" for="itinerary">Itinerary</label>
                            <input id="itinerary" name="itinerary" type="file" accept="application/pdf" class="{{ $input }}">
                            <p class="{{ $hint }}">PDF. Maksimal 5 MB.</p>

                            @if (!empty($product?->itinerary_url))
                                <a href="{{ $product->itinerary_url }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-sm text-[#033835] underline">Lihat itinerary saat ini</a>
                            @endif
                        </div>

                        <div class="sm:col-span-2">
                            <label class="{{ $label }}" for="notes">Deskripsi / Catatan</label>
                            <textarea id="notes" name="notes" rows="3" class="{{ $input }}">{{ $value('notes') }}</textarea>
                        </div>
                    </div>
                </section>
            </div>

            <div class="sticky bottom-0 mt-4 flex justify-end gap-2 border-t border-[#dce8e5] bg-white/95 px-4 py-3">
                <a href="{{ route('products.proposals.index') }}" class="rounded-lg border border-[#cadbd7] px-4 py-2 text-sm font-medium text-[#0f2422] hover:bg-[#f3f7f6]">Batal</a>

                <button type="submit" class="rounded-lg bg-[#033835] px-5 py-2 text-sm font-medium text-white hover:bg-[#054e4a]">
                    {{ $isEdit ? 'Simpan perubahan' : 'Simpan draft' }}
                </button>
            </div>
        </form>
    </div>

    <template id="hotel_template">
        <div class="hotel-row grid gap-2 sm:grid-cols-[1fr_2fr_5rem]">
            <select data-city aria-label="Kota hotel" class="{{ $input }}"></select>
            <div>
                <select data-hotel aria-label="Nama hotel" class="{{ $input }}"></select>
                <p class="{{ $hint }}" data-info></p>
            </div>
            <button type="button" data-remove class="self-start rounded-lg px-3 py-2 text-sm text-red-700 hover:bg-red-50">Hapus</button>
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

            const same = (a, b) => (a || '').toLowerCase() === (b || '').toLowerCase();
            const allCities = [...new Set([...cityNames, ...master.map(h => h.kota)])];

            function fillHotels(row, selectedId) {
                const city = row.querySelector('[data-city]').value;
                const select = row.querySelector('[data-hotel]');
                const list = master.filter(h => city && same(h.kota, city));

                const empty = !city
                    ? 'Pilih kota dulu'
                    : list.length
                        ? 'Pilih hotel ' + city
                        : 'Belum ada hotel di ' + city;

                select.replaceChildren(
                    new Option(empty, ''),
                    ...list.map(h => new Option(
                        h.nama_hotel + (h.bintang ? ' (' + h.bintang + ' bintang)' : ''),
                        h.id
                    ))
                );

                if (list.some(h => String(h.id) === String(selectedId))) {
                    select.value = selectedId;
                }
            }

            function sync() {
                const selected = [];

                rows.querySelectorAll('.hotel-row').forEach(row => {
                    const id = row.querySelector('[data-hotel]').value;
                    const hotel = master.find(h => String(h.id) === String(id));

                    row.querySelector('[data-info]').textContent =
                        hotel ? 'Jarak: ' + (hotel.jarak || '-') + ' | ' + (hotel.alamat || '') : '';

                    if (hotel) selected.push(hotel);
                });

                json.value = JSON.stringify(selected);
            }

            function addRow({ city = '', id = '', fixed = false } = {}) {
                const row = template.content.firstElementChild.cloneNode(true);
                const citySelect = row.querySelector('[data-city]');

                if (!fixed) {
                    citySelect.add(new Option('Pilih kota', ''));
                }

                allCities.forEach(name => citySelect.add(new Option(name, name)));

                citySelect.value = allCities.find(name => same(name, city)) || '';
                citySelect.disabled = fixed;

                if (fixed) {
                    row.querySelector('[data-remove]').classList.add('invisible');
                }

                rows.appendChild(row);
                fillHotels(row, id);
            }

            rows.addEventListener('change', event => {
                if (event.target.matches('[data-city]')) {
                    fillHotels(event.target.closest('.hotel-row'));
                }

                sync();
            });

            rows.addEventListener('click', event => {
                if (!event.target.matches('[data-remove]')) return;

                event.target.closest('.hotel-row').remove();
                sync();
            });

            document.getElementById('add_hotel').addEventListener('click', () => addRow());

            const extra = [...saved];

            ['Makkah', 'Madinah', 'Jeddah'].forEach(city => {
                const index = extra.findIndex(h => same(h.kota, city));
                const found = index >= 0 ? extra.splice(index, 1)[0] : null;

                addRow({
                    city,
                    id: found ? found.id : '',
                    fixed: true
                });
            });

            extra.forEach(h => addRow({
                city: h.kota,
                id: h.id
            }));

            sync();

            document.getElementById('image').addEventListener('change', event => {
                const file = event.target.files[0];
                const preview = document.getElementById('image_preview');

                if (!file) return;

                preview.src = URL.createObjectURL(file);
                preview.classList.remove('hidden');
            });
        });
    </script>
@endsection
