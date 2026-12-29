@extends('layouts.app')

@section('title', 'Pendaftaran Jamaah')
@section('breadcrumb', 'Penjualan & Jamaah / Pendaftaran Jamaah')

@section('content')
@php
    $jamaahs = old('jamaahs', [
        [
            'type' => 'Dewasa',
            'name' => '',
            'phone' => '',
            'gender' => 'L',
        ],
    ]);

    if (!is_array($jamaahs) || count($jamaahs) === 0) {
        $jamaahs = [
            [
                'type' => 'Dewasa',
                'name' => '',
                'phone' => '',
                'gender' => 'L',
            ],
        ];
    }

    $jamaahs = array_slice($jamaahs, 0, 50);
@endphp

<div class="space-y-6">

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-[#0f2422]">
                Formulir Pendaftaran Jamaah
            </h1>
            <p class="mt-1 text-sm text-[#6a827f]">
                Lengkapi informasi pemesan, paket keberangkatan, dan data seluruh jamaah.
            </p>
        </div>

        <a href="{{ route('customers.bookings.index') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#dce8e5] bg-white px-4 py-2.5 text-sm font-semibold text-[#31534e] transition hover:bg-[#f3f7f6]">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4">
            <div class="flex gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                <div>
                    <p class="text-sm font-semibold text-red-800">
                        Terdapat data yang belum sesuai.
                    </p>
                    <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <form action="{{ route('customers.bookings.store') }}" method="POST" id="bookingForm">
        @csrf

        <div class="space-y-6">

            <section class="overflow-hidden rounded-2xl border border-[#dce8e5] bg-white shadow-sm">
                <div class="border-b border-[#e8efed] px-5 py-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#eaf3f0] text-[#033835]">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-bold text-[#0f2422]">Informasi Pemesan</h2>
                            <p class="text-xs text-[#6a827f]">Informasi kontak penanggung jawab pendaftaran.</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">

                    <div class="sm:col-span-2">
                        <label for="customer_name" class="mb-2 block text-sm font-semibold text-[#294641]">
                            Nama Pemesan <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="customer_name"
                            id="customer_name"
                            value="{{ old('customer_name') }}"
                            required
                            placeholder="Masukkan nama lengkap pemesan"
                            class="w-full rounded-xl border border-[#dce8e5] px-4 py-3 text-sm outline-none transition focus:border-[#033835] focus:ring-2 focus:ring-[#033835]/10"
                        >
                    </div>

                    <div>
                        <label for="customer_gender" class="mb-2 block text-sm font-semibold text-[#294641]">
                            Jenis Kelamin <span class="text-red-500">*</span>
                        </label>
                        <select
                            name="customer_gender"
                            id="customer_gender"
                            required
                            class="w-full rounded-xl border border-[#dce8e5] bg-white px-4 py-3 text-sm outline-none focus:border-[#033835] focus:ring-2 focus:ring-[#033835]/10"
                        >
                            <option value="L" @selected(old('customer_gender', 'L') === 'L')>Laki-Laki</option>
                            <option value="P" @selected(old('customer_gender') === 'P')>Perempuan</option>
                        </select>
                    </div>

                    <div>
                        <label for="customer_email" class="mb-2 block text-sm font-semibold text-[#294641]">
                            Email
                        </label>
                        <input
                            type="email"
                            name="customer_email"
                            id="customer_email"
                            value="{{ old('customer_email') }}"
                            placeholder="nama@email.com"
                            class="w-full rounded-xl border border-[#dce8e5] px-4 py-3 text-sm outline-none focus:border-[#033835] focus:ring-2 focus:ring-[#033835]/10"
                        >
                    </div>

                    <div>
                        <label for="phone_country_code" class="mb-2 block text-sm font-semibold text-[#294641]">
                            Kode Negara <span class="text-red-500">*</span>
                        </label>
                        <select
                            name="phone_country_code"
                            id="phone_country_code"
                            required
                            class="w-full rounded-xl border border-[#dce8e5] bg-white px-4 py-3 text-sm outline-none focus:border-[#033835] focus:ring-2 focus:ring-[#033835]/10"
                        >
                            <option value="+62" @selected(old('phone_country_code', '+62') === '+62')>Indonesia (+62)</option>
                            <option value="+60" @selected(old('phone_country_code') === '+60')>Malaysia (+60)</option>
                            <option value="+65" @selected(old('phone_country_code') === '+65')>Singapura (+65)</option>
                            <option value="+966" @selected(old('phone_country_code') === '+966')>Arab Saudi (+966)</option>
                        </select>
                    </div>

                    <div>
                        <label for="customer_phone" class="mb-2 block text-sm font-semibold text-[#294641]">
                            Nomor WhatsApp <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="tel"
                            name="customer_phone"
                            id="customer_phone"
                            value="{{ old('customer_phone') }}"
                            required
                            placeholder="812xxxxxxxx"
                            class="w-full rounded-xl border border-[#dce8e5] px-4 py-3 text-sm outline-none focus:border-[#033835] focus:ring-2 focus:ring-[#033835]/10"
                        >
                    </div>

                    <div class="sm:col-span-2">
                        <label for="marketing_partner_ref" class="mb-2 block text-sm font-semibold text-[#294641]">
                            Referensi Marketing Partner
                        </label>
                        <input
                            type="text"
                            name="marketing_partner_ref"
                            id="marketing_partner_ref"
                            value="{{ old('marketing_partner_ref') }}"
                            placeholder="Masukkan kode referensi marketing partner jika ada"
                            class="w-full rounded-xl border border-[#dce8e5] px-4 py-3 text-sm outline-none focus:border-[#033835] focus:ring-2 focus:ring-[#033835]/10"
                        >
                    </div>

                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-[#dce8e5] bg-white shadow-sm">
                <div class="border-b border-[#e8efed] px-5 py-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#eaf3f0] text-[#033835]">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-bold text-[#0f2422]">Paket dan Tipe Kamar</h2>
                            <p class="text-xs text-[#6a827f]">Pilih paket keberangkatan dan kategori kamar jamaah.</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-5 p-5 sm:p-6">

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div>
                            <label for="product_id" class="mb-2 block text-sm font-semibold text-[#294641]">
                                Paket Keberangkatan <span class="text-red-500">*</span>
                            </label>
                            <select
                                name="product_id"
                                id="product_id"
                                required
                                class="w-full rounded-xl border border-[#dce8e5] bg-white px-4 py-3 text-sm outline-none focus:border-[#033835] focus:ring-2 focus:ring-[#033835]/10"
                            >
                                <option value="">Pilih Paket</option>
                                @foreach ($products as $product)
                                    <option
                                        value="{{ $product->id }}"
                                        data-code="{{ $product->code }}"
                                        data-date="{{ $product->departure_date?->format('d/m/Y') }}"
                                        data-airline="{{ $product->airline }}"
                                        data-route="{{ $product->departure_city }} - {{ $product->arrival_city }}"
                                        data-quota="{{ $product->quota }}"
                                        data-filled="{{ $product->filled_slot }}"
                                        data-quinta="{{ $product->price_quinta }}"
                                        data-quad="{{ $product->price_quad }}"
                                        data-triple="{{ $product->price_triple }}"
                                        data-double="{{ $product->price_double }}"
                                        @selected(old('product_id') == $product->id)
                                    >
                                        {{ $product->code }} - {{ $product->title }}
                                    </option>
                                @endforeach
                            </select>

                            @if ($products->isEmpty())
                                <p class="mt-2 text-xs text-red-600">
                                    Belum ada paket yang tersedia untuk pendaftaran.
                                </p>
                            @endif
                        </div>

                        <div>
                            <label for="room_type" class="mb-2 block text-sm font-semibold text-[#294641]">
                                Tipe Kamar <span class="text-red-500">*</span>
                            </label>
                            <select
                                name="room_type"
                                id="room_type"
                                required
                                class="w-full rounded-xl border border-[#dce8e5] bg-white px-4 py-3 text-sm outline-none focus:border-[#033835] focus:ring-2 focus:ring-[#033835]/10"
                            >
                                <option value="">Pilih Tipe Kamar</option>
                                <option value="QUINTA" @selected(old('room_type') === 'QUINTA')>QUINTA - 5 Orang</option>
                                <option value="QUAD" @selected(old('room_type') === 'QUAD')>QUAD - 4 Orang</option>
                                <option value="TRIPLE" @selected(old('room_type') === 'TRIPLE')>TRIPLE - 3 Orang</option>
                                <option value="DOUBLE" @selected(old('room_type') === 'DOUBLE')>DOUBLE - 2 Orang</option>
                            </select>
                        </div>
                    </div>

                    <div id="product-info" class="hidden rounded-xl border border-[#dce8e5] bg-[#f3f7f6] p-4">
                        <div class="mb-4 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-[#6a827f]">Informasi Paket</p>
                                <p id="info-code" class="mt-1 font-bold text-[#033835]">-</p>
                            </div>
                            <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-[#31534e]">
                                Detail Keberangkatan
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                            <div>
                                <p class="text-xs text-[#6a827f]">Tanggal Berangkat</p>
                                <p id="info-date" class="mt-1 text-sm font-semibold text-[#033835]">-</p>
                            </div>
                            <div>
                                <p class="text-xs text-[#6a827f]">Maskapai</p>
                                <p id="info-airline" class="mt-1 text-sm font-semibold text-[#033835]">-</p>
                            </div>
                            <div>
                                <p class="text-xs text-[#6a827f]">Rute</p>
                                <p id="info-route" class="mt-1 text-sm font-semibold text-[#033835]">-</p>
                            </div>
                            <div>
                                <p class="text-xs text-[#6a827f]">Sisa Kuota</p>
                                <p id="info-quota" class="mt-1 text-sm font-semibold text-[#033835]">-</p>
                            </div>
                        </div>
                    </div>

                    <div id="price-info" class="hidden rounded-xl border border-[#dce8e5] bg-white p-4">
                        <p class="mb-3 text-sm font-bold text-[#033835]">Harga Berdasarkan Tipe Kamar</p>
                        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                            <div class="rounded-lg bg-[#f3f7f6] p-3">
                                <p class="text-xs text-[#6a827f]">QUINTA</p>
                                <p id="price-quinta" class="mt-1 text-sm font-bold text-[#033835]">-</p>
                            </div>
                            <div class="rounded-lg bg-[#f3f7f6] p-3">
                                <p class="text-xs text-[#6a827f]">QUAD</p>
                                <p id="price-quad" class="mt-1 text-sm font-bold text-[#033835]">-</p>
                            </div>
                            <div class="rounded-lg bg-[#f3f7f6] p-3">
                                <p class="text-xs text-[#6a827f]">TRIPLE</p>
                                <p id="price-triple" class="mt-1 text-sm font-bold text-[#033835]">-</p>
                            </div>
                            <div class="rounded-lg bg-[#f3f7f6] p-3">
                                <p class="text-xs text-[#6a827f]">DOUBLE</p>
                                <p id="price-double" class="mt-1 text-sm font-bold text-[#033835]">-</p>
                            </div>
                        </div>
                    </div>

                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-[#dce8e5] bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-3 border-b border-[#e8efed] px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#eaf3f0] text-[#033835]">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-bold text-[#0f2422]">Data Jamaah</h2>
                            <p class="text-xs text-[#6a827f]">Tambahkan seluruh jamaah yang terdaftar dalam booking ini.</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        id="addJamaah"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#033835] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#07534d]"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Tambah Jamaah
                    </button>
                </div>

                <div class="space-y-4 p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#f3f7f6] px-4 py-3">
                        <div>
                            <p class="text-sm font-semibold text-[#294641]">Jumlah Jamaah</p>
                            <p class="text-xs text-[#6a827f]">Jumlah otomatis mengikuti data jamaah.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span id="paxDisplay" class="text-2xl font-bold text-[#033835]">{{ count($jamaahs) }}</span>
                            <span class="text-sm text-[#6a827f]">Orang</span>
                        </div>
                    </div>

                    <input type="hidden" name="pax" id="pax" value="{{ count($jamaahs) }}">

                    <div id="jamaahContainer" class="space-y-4">
                        @foreach ($jamaahs as $index => $jamaah)
                            <div class="jamaah-card rounded-xl border border-[#dce8e5] p-4 sm:p-5" data-index="{{ $index }}">
                                <div class="mb-4 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="jamaah-number flex h-9 w-9 items-center justify-center rounded-lg bg-[#eaf3f0] text-sm font-bold text-[#033835]">
                                            {{ $loop->iteration }}
                                        </div>
                                        <div>
                                            <p class="jamaah-title text-sm font-bold text-[#0f2422]">Jamaah {{ $loop->iteration }}</p>
                                            <p class="text-xs text-[#6a827f]">Informasi identitas jamaah</p>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        class="remove-jamaah inline-flex items-center gap-1 rounded-lg px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                                        @disabled(count($jamaahs) === 1)
                                    >
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                        Hapus
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                                    <div>
                                        <label class="mb-2 block text-xs font-semibold text-[#294641]">Kategori Jamaah <span class="text-red-500">*</span></label>
                                        <select
                                            name="jamaahs[{{ $index }}][type]"
                                            required
                                            class="w-full rounded-lg border border-[#dce8e5] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#033835]"
                                        >
                                            <option value="Dewasa" @selected(($jamaah['type'] ?? 'Dewasa') === 'Dewasa')>Dewasa</option>
                                            <option value="Anak" @selected(($jamaah['type'] ?? '') === 'Anak')>Anak</option>
                                            <option value="Bayi" @selected(($jamaah['type'] ?? '') === 'Bayi')>Bayi</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-xs font-semibold text-[#294641]">Nama Lengkap <span class="text-red-500">*</span></label>
                                        <input
                                            type="text"
                                            name="jamaahs[{{ $index }}][name]"
                                            value="{{ $jamaah['name'] ?? '' }}"
                                            required
                                            maxlength="150"
                                            placeholder="Nama sesuai paspor"
                                            class="w-full rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm outline-none focus:border-[#033835]"
                                        >
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-xs font-semibold text-[#294641]">
                                            Nomor WhatsApp <span class="text-red-500">*</span>
                                        </label>
                                        <input
                                            type="tel"
                                            name="jamaahs[{{ $index }}][phone]"
                                            value="{{ $jamaah['phone'] ?? '' }}"
                                            required
                                            maxlength="20"
                                            placeholder="08xxxxxxxxxx"
                                            class="w-full rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm outline-none focus:border-[#033835]"
                                        >
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-xs font-semibold text-[#294641]">Jenis Kelamin <span class="text-red-500">*</span></label>
                                        <select
                                            name="jamaahs[{{ $index }}][gender]"
                                            required
                                            class="w-full rounded-lg border border-[#dce8e5] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#033835]"
                                        >
                                            <option value="L" @selected(($jamaah['gender'] ?? 'L') === 'L')>Laki-Laki</option>
                                            <option value="P" @selected(($jamaah['gender'] ?? '') === 'P')>Perempuan</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div id="jamaahLimit" class="hidden rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        Maksimal pendaftaran adalah 50 jamaah.
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-[#dce8e5] bg-white shadow-sm">
                <div class="border-b border-[#e8efed] px-5 py-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#eaf3f0] text-[#033835]">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-bold text-[#0f2422]">Catatan Pendaftaran</h2>
                            <p class="text-xs text-[#6a827f]">Informasi tambahan jika diperlukan.</p>
                        </div>
                    </div>
                </div>

                <div class="p-5 sm:p-6">
                    <label for="notes" class="mb-2 block text-sm font-semibold text-[#294641]">
                        Catatan
                    </label>
                    <textarea
                        name="notes"
                        id="notes"
                        rows="3"
                        placeholder="Masukkan catatan tambahan..."
                        class="w-full rounded-xl border border-[#dce8e5] px-4 py-3 text-sm outline-none focus:border-[#033835] focus:ring-2 focus:ring-[#033835]/10"
                    >{{ old('notes') }}</textarea>
                </div>
            </section>

            <div class="flex flex-col justify-between gap-4 rounded-2xl border border-[#dce8e5] bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:px-6">
                <div>
                    <p class="text-xs text-[#6a827f]">Estimasi Total Pembayaran</p>
                    <p id="totalAmount" class="text-xl font-bold text-[#033835]">Rp 0</p>
                    <p id="totalDescription" class="text-xs text-[#6a827f]">Pilih paket dan tipe kamar terlebih dahulu.</p>
                </div>

                <div class="flex gap-3">
                    <a
                        href="{{ route('customers.bookings.index') }}"
                        class="inline-flex flex-1 items-center justify-center rounded-xl border border-[#dce8e5] px-5 py-3 text-sm font-semibold text-[#31534e] transition hover:bg-[#f3f7f6] sm:flex-none"
                    >
                        Batal
                    </a>

                    <button
                        type="submit"
                        id="submitBooking"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#033835] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#07534d] disabled:cursor-not-allowed disabled:opacity-50 sm:flex-none"
                        @disabled($products->isEmpty())
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        Simpan Pendaftaran
                    </button>
                </div>
            </div>

        </div>
    </form>
</div>

<template id="jamaahTemplate">
    <div class="jamaah-card rounded-xl border border-[#dce8e5] p-4 sm:p-5">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="jamaah-number flex h-9 w-9 items-center justify-center rounded-lg bg-[#eaf3f0] text-sm font-bold text-[#033835]"></div>
                <div>
                    <p class="jamaah-title text-sm font-bold text-[#0f2422]"></p>
                    <p class="text-xs text-[#6a827f]">Informasi identitas jamaah</p>
                </div>
            </div>

            <button
                type="button"
                class="remove-jamaah inline-flex items-center gap-1 rounded-lg px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                </svg>
                Hapus
            </button>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="mb-2 block text-xs font-semibold text-[#294641]">Kategori Jamaah <span class="text-red-500">*</span></label>
                <select name="jamaahs[__INDEX__][type]" required class="w-full rounded-lg border border-[#dce8e5] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#033835]">
                    <option value="Dewasa">Dewasa</option>
                    <option value="Anak">Anak</option>
                    <option value="Bayi">Bayi</option>
                </select>
            </div>

            <div>
                <label class="mb-2 block text-xs font-semibold text-[#294641]">Nama Lengkap <span class="text-red-500">*</span></label>
                <input type="text" name="jamaahs[__INDEX__][name]" required maxlength="150" placeholder="Nama sesuai paspor" class="w-full rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm outline-none focus:border-[#033835]">
            </div>

            <div>
                <label class="mb-2 block text-xs font-semibold text-[#294641]">
                    Nomor WhatsApp <span class="text-red-500">*</span>
                </label>
                <input
                    type="tel"
                    name="jamaahs[__INDEX__][phone]"
                    required
                    maxlength="20"
                    placeholder="08xxxxxxxxxx"
                    class="w-full rounded-lg border border-[#dce8e5] px-3 py-2.5 text-sm outline-none focus:border-[#033835]"
                >
            </div>

            <div>
                <label class="mb-2 block text-xs font-semibold text-[#294641]">Jenis Kelamin <span class="text-red-500">*</span></label>
                <select name="jamaahs[__INDEX__][gender]" required class="w-full rounded-lg border border-[#dce8e5] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#033835]">
                    <option value="L">Laki-Laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </div>
        </div>
    </div>
</template>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const productSelect = document.getElementById('product_id');
    const roomSelect = document.getElementById('room_type');
    const productInfo = document.getElementById('product-info');
    const priceInfo = document.getElementById('price-info');
    const jamaahContainer = document.getElementById('jamaahContainer');
    const jamaahTemplate = document.getElementById('jamaahTemplate');
    const addJamaahButton = document.getElementById('addJamaah');
    const paxInput = document.getElementById('pax');
    const paxDisplay = document.getElementById('paxDisplay');
    const totalAmount = document.getElementById('totalAmount');
    const totalDescription = document.getElementById('totalDescription');
    const jamaahLimit = document.getElementById('jamaahLimit');
    const bookingForm = document.getElementById('bookingForm');

    const money = value => 'Rp ' + Number(value || 0).toLocaleString('id-ID');

    function getSelectedProduct() {
        const option = productSelect.options[productSelect.selectedIndex];

        if (!option || !option.value) {
            return null;
        }

        return option;
    }

    function getUnitPrice() {
        const product = getSelectedProduct();

        if (!product || !roomSelect.value) {
            return 0;
        }

        const priceKey = roomSelect.value.toLowerCase();

        return Number(product.dataset[priceKey] || 0);
    }

    function updateProductInfo() {
        const product = getSelectedProduct();

        if (!product) {
            productInfo.classList.add('hidden');
            priceInfo.classList.add('hidden');
            updateTotal();
            return;
        }

        productInfo.classList.remove('hidden');
        priceInfo.classList.remove('hidden');

        document.getElementById('info-code').textContent = product.dataset.code || '-';
        document.getElementById('info-date').textContent = product.dataset.date || '-';
        document.getElementById('info-airline').textContent = product.dataset.airline || '-';
        document.getElementById('info-route').textContent = product.dataset.route || '-';

        const quota = Number(product.dataset.quota || 0);
        const filled = Number(product.dataset.filled || 0);
        const remaining = Math.max(0, quota - filled);

        document.getElementById('info-quota').textContent =
            quota > 0 ? remaining + ' / ' + quota + ' tersedia' : 'Tidak dibatasi';

        document.getElementById('price-quinta').textContent = money(product.dataset.quinta);
        document.getElementById('price-quad').textContent = money(product.dataset.quad);
        document.getElementById('price-triple').textContent = money(product.dataset.triple);
        document.getElementById('price-double').textContent = money(product.dataset.double);

        updateTotal();
    }

    function updateTotal() {
        const pax = jamaahContainer.querySelectorAll('.jamaah-card').length;
        const price = getUnitPrice();
        const total = pax * price;

        paxInput.value = pax;
        paxDisplay.textContent = pax;
        totalAmount.textContent = money(total);

        if (!productSelect.value || !roomSelect.value) {
            totalDescription.textContent = 'Pilih paket dan tipe kamar terlebih dahulu.';
        } else {
            totalDescription.textContent = money(price) + ' × ' + pax + ' jamaah';
        }
    }

    function updateJamaahCards() {
        const cards = [...jamaahContainer.querySelectorAll('.jamaah-card')];
        const count = cards.length;

        cards.forEach((card, index) => {
            card.dataset.index = index;

            card.querySelector('.jamaah-number').textContent = index + 1;
            card.querySelector('.jamaah-title').textContent = 'Jamaah ' + (index + 1);

            card.querySelectorAll('[name]').forEach(input => {
                input.name = input.name.replace(
                    /jamaahs\[\d+\]/,
                    'jamaahs[' + index + ']'
                );
            });

            const removeButton = card.querySelector('.remove-jamaah');
            removeButton.disabled = count <= 1;
            removeButton.classList.toggle('opacity-40', count <= 1);
            removeButton.classList.toggle('cursor-not-allowed', count <= 1);
        });

        paxInput.value = count;
        paxDisplay.textContent = count;

        addJamaahButton.disabled = count >= 50;
        addJamaahButton.classList.toggle('opacity-50', count >= 50);
        addJamaahButton.classList.toggle('cursor-not-allowed', count >= 50);

        jamaahLimit.classList.toggle('hidden', count < 50);

        updateTotal();
    }

    function addJamaah() {
        const count = jamaahContainer.querySelectorAll('.jamaah-card').length;

        if (count >= 50) {
            jamaahLimit.classList.remove('hidden');
            return;
        }

        const html = jamaahTemplate.innerHTML.replaceAll('__INDEX__', count);
        jamaahContainer.insertAdjacentHTML('beforeend', html);

        updateJamaahCards();
    }

    addJamaahButton.addEventListener('click', addJamaah);

    jamaahContainer.addEventListener('click', function (event) {
        const button = event.target.closest('.remove-jamaah');

        if (!button || button.disabled) {
            return;
        }

        const cards = jamaahContainer.querySelectorAll('.jamaah-card');

        if (cards.length <= 1) {
            return;
        }

        button.closest('.jamaah-card').remove();
        updateJamaahCards();
    });

    productSelect.addEventListener('change', updateProductInfo);
    roomSelect.addEventListener('change', updateTotal);

    bookingForm.addEventListener('submit', function (event) {
        const cards = jamaahContainer.querySelectorAll('.jamaah-card');

        if (cards.length < 1) {
            event.preventDefault();
            alert('Tambahkan minimal satu jamaah.');
            return;
        }

        if (cards.length > 50) {
            event.preventDefault();
            alert('Maksimal 50 jamaah dalam satu booking.');
            return;
        }

        if (!productSelect.value) {
            event.preventDefault();
            alert('Silakan pilih paket keberangkatan.');
            productSelect.focus();
            return;
        }

        if (!roomSelect.value) {
            event.preventDefault();
            alert('Silakan pilih tipe kamar.');
            roomSelect.focus();
            return;
        }

        paxInput.value = cards.length;
    });

    updateJamaahCards();
    updateProductInfo();
});
</script>
@endpush
@endsection
