@extends('layouts.app')

@section('content')
@php
    $isLockedForDirector = in_array($proposal->status, ['pending', 'approved', 'published'], true);
    $oldOr = fn($key, $default = null) => old($key, $default);
    $settings = $settings ?? [];
    $breakdown = $breakdown ?? [];
    $roomSummary = $breakdown['room_summary'] ?? [];
    $savedComponents = $breakdown['components'] ?? [];
    $hasSavedCalculation = !empty($roomSummary);
    $focPax = $oldOr('foc_pax', $settings['foc_pax'] ?? 0);
    $durationDays = $oldOr('duration_days', $proposal->duration_days ?? 9);
    $muthawwifDays = $oldOr('muthawwif_days', $settings['muthawwif_days'] ?? 0);
    $marginPercent = $oldOr('gross_margin_percent', $settings['gross_margin_percent'] ?? ($hpp->gross_margin_percent ?? 20));
    $hppRounding = $oldOr('hpp_profit_rounding', $settings['hpp_profit_rounding'] ?? ($hpp->hpp_profit_rounding ?? 10000));
    $publishRounding = $oldOr('publish_rounding', $settings['publish_rounding'] ?? ($hpp->publish_rounding ?? 10000));
    $roomLabels = ['QUINTA' => 'Quinta', 'QUAD' => 'Quad', 'TRIPLE' => 'Triple', 'DOUBLE' => 'Double'];
    $occupancies = ['QUINTA' => 5, 'QUAD' => 4, 'TRIPLE' => 3, 'DOUBLE' => 2];
    $hotelMadinah = $hotelMadinah ?? '';
    $hotelMakkah = $hotelMakkah ?? '';
@endphp

<div class="space-y-3.5">
    @if(session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2 text-xs text-red-800">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-800">
            <p class="mb-1 font-semibold">Periksa kembali data berikut:</p>
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Integrated Management System</span>
                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">{{ strtoupper($proposal->status ?? '-') }}</span>
            </div>
            <h1 class="text-base font-bold text-slate-900">
                HPP &amp; Pengajuan Produk —
                <span class="font-semibold text-slate-700">{{ $proposal->code ?? '-' }}</span>
                <span class="font-normal text-slate-500">({{ $proposal->title ?? '-' }})</span>
            </h1>
        </div>
        <a href="{{ route('products.hpp.index') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Kembali</a>
    </div>

    @if($isLockedForDirector)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs text-amber-800">
            Paket ini sedang dalam proses persetujuan atau sudah disetujui. Perubahan HPP tidak dapat dilakukan.
        </div>
    @endif

    <form id="hppForm" method="POST" action="{{ route('products.hpp.store', $proposal->id) }}" class="space-y-3.5">
        @csrf
        <section class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 space-y-2.5">
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wide text-emerald-900">
                    Gunakan HPP Tersimpan
                </h2>
                <p class="mt-1 text-[11px] text-slate-500">
                    Ambil komponen dan pengaturan dari perhitungan HPP produk lain.
                    Data produk sumber tidak akan berubah.
                </p>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row">
                <select
                    id="hpp_template"
                    class="form-input min-w-0 flex-1"
                    data-list-url="{{ route('products.hpp.templates', $proposal->id) }}"
                    data-detail-url="{{ route('products.hpp.template', [$proposal->id, '__HPP_ID__']) }}"
                    @disabled($isLockedForDirector)
                >
                    <option value="">Memuat HPP tersimpan...</option>
                </select>

                <button
                    type="button"
                    id="btnApplyTemplate"
                    @disabled($isLockedForDirector)
                    class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Gunakan HPP
                </button>
            </div>

            <p id="templateMessage" class="text-[11px] text-slate-500" aria-live="polite"></p>
        </section>
        <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-xs font-bold uppercase tracking-wide text-slate-800">Identitas Paket &amp; Parameter</h2>
                <span class="text-[11px] text-slate-400">Data dasar dari proposal Marketing</span>
            </div>
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5">
                <div class="sm:col-span-2">
                    <label class="form-label">Nama / Kode Paket</label>
                    <input type="text" value="{{ $proposal->code }} - {{ $proposal->title }}" readonly class="form-input bg-slate-50">
                </div>
                <div>
                    <label class="form-label">Request By</label>
                    <input type="text" value="{{ $proposal->created_by_name ?? auth()->user()->name }}" readonly class="form-input bg-slate-50">
                </div>
                <div>
                    <label class="form-label">Tgl Keberangkatan</label>
                    <input type="date" name="departure_date" value="{{ $oldOr('departure_date', $proposal->departure_date ? \Illuminate\Support\Carbon::parse($proposal->departure_date)->format('Y-m-d') : '') }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">Kota Keberangkatan</label>
                    <input type="text" name="departure_city" value="{{ $oldOr('departure_city', $proposal->departure_city) }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">Target Jamaah</label>
                    <input type="number" id="target_pax" name="target_pax" min="1" value="{{ $oldOr('target_pax', $hpp->target_pax ?? $proposal->quota ?? 35) }}" class="form-input" required>
                </div>
                <div>
                    <label class="form-label">FOC (Pax)</label>
                    <input type="number" id="foc_pax" name="foc_pax" min="0" value="{{ $focPax }}" class="form-input">
                    <p class="form-hint">Dikecualikan dari pembagi</p>
                </div>
                <div>
                    <label class="form-label">Kurs USD → IDR</label>
                    <input type="number" id="kurs_usd" name="kurs_usd" min="1" step="0.01" value="{{ $oldOr('kurs_usd', $hpp->kurs_usd ?? 16000) }}" class="form-input" required>
                </div>
                <div>
                    <label class="form-label">Kurs SAR → IDR</label>
                    <input type="number" id="kurs_sar" name="kurs_sar" min="1" step="0.01" value="{{ $oldOr('kurs_sar', $hpp->kurs_sar ?? 4300) }}" class="form-input" required>
                </div>
                <div>
                    <label class="form-label">Durasi (Hari)</label>
                    <input type="number" id="duration_days" name="duration_days" min="1" value="{{ $durationDays }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">Madinah (Malam)</label>
                    <input type="number" id="nights_madinah" name="nights_madinah" min="0" value="{{ $oldOr('nights_madinah', $hpp->nights_madinah ?? 3) }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">Makkah (Malam)</label>
                    <input type="number" id="nights_makkah" name="nights_makkah" min="0" value="{{ $oldOr('nights_makkah', $hpp->nights_makkah ?? 4) }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">Hari Muthowwif</label>
                    <input type="number" id="muthawwif_days" name="muthawwif_days" min="0" value="{{ $muthawwifDays }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">Hotel Madinah</label>
                    <input type="text" value="{{ $hotelMadinah ?: 'Belum dicantumkan' }}" readonly class="form-input bg-slate-50">
                </div>
                <div>
                    <label class="form-label">Hotel Makkah</label>
                    <input type="text" value="{{ $hotelMakkah ?: 'Belum dicantumkan' }}" readonly class="form-input bg-slate-50">
                </div>
                <div class="sm:col-span-2 lg:col-span-1">
                    <label class="form-label">Maskapai</label>
                    <input type="text" value="{{ $proposal->airline ?: 'Belum dicantumkan' }}" readonly class="form-input bg-slate-50">
                </div>
            </div>
        </section>

        <section class="space-y-2.5 rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-800">Komponen Biaya Paket</h2>
                    <p class="text-[11px] text-slate-400">Biaya hotel dihitung berdasarkan jumlah kamar dan malam menginap.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600">{{ count($components) }} Komponen</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-[11px] text-slate-500">
                            <th class="w-12 py-1.5">Aktif</th>
                            <th class="px-2 py-1.5">Komponen</th>
                            <th class="w-24 px-2 py-1.5">Satuan</th>
                            <th class="w-24 px-2 py-1.5">Mata Uang</th>
                            <th class="w-36 py-1.5 pl-2 text-right">Tarif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($components as $idx => $comp)
                            @php
                                $saved = $savedComponents[$comp['key']] ?? [];
                                $isActive = old("components.{$idx}.active", $saved['active'] ?? $comp['active']);
                                $currency = old("components.{$idx}.currency", $saved['currency'] ?? $comp['currency']);
                                $rate = old("components.{$idx}.rate", $saved['rate'] ?? $comp['rate']);
                            @endphp
                            <tr class="hover:bg-slate-50" data-component-key="{{ strtolower($comp['key']) }}" data-component-basis="{{ strtolower($comp['basis']) }}">
                                <td class="py-1.5">
                                    <input type="hidden" name="components[{{ $idx }}][key]" value="{{ $comp['key'] }}">
                                    <input type="checkbox" name="components[{{ $idx }}][active]" value="1" @checked($isActive) class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                </td>
                                <td class="px-2 py-1.5">
                                    <div class="font-semibold text-slate-800">{{ $comp['label'] }}</div>
                                    <div class="text-[10px] leading-tight text-slate-400">
                                        {{ $comp['category'] }}
                                        @if(!empty($comp['description']))
                                            <span class="ml-1 font-medium text-emerald-700">· {{ $comp['description'] }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-2 py-1.5 text-[11px] text-slate-600">{{ $comp['unit'] }}</td>
                                <td class="px-2 py-1.5">
                                    <select name="components[{{ $idx }}][currency]" class="w-full rounded-md border border-slate-300 px-1.5 py-1 text-xs">
                                        @foreach($comp['currencies'] as $curr)
                                            <option value="{{ $curr }}" @selected($currency === $curr)>{{ $curr }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="py-1.5 pl-2">
                                    <input type="number" name="components[{{ $idx }}][rate]" value="{{ $rate }}" min="0" step="0.01" class="hpp-rate w-full rounded-md border border-slate-300 px-2 py-1 text-right text-xs">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-3.5 lg:grid-cols-2">
            <section class="space-y-2.5 rounded-xl border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-800">Tour Leader (TL)</h2>
                    <span id="tl_total_preview_card" class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-800">Rp 0</span>
                </div>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                    <div>
                        <label class="form-label">Jumlah TL</label>
                        <input type="number" id="tl_count" name="tl_count" min="0" value="{{ $oldOr('tl_count', $hpp->tl_count ?? 1) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Biaya / Orang (Rp)</label>
                        <input type="number" id="tl_fee" name="tl_fee" min="0" value="{{ $oldOr('tl_fee', $hpp->tl_fee ?? 0) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Uang Saku (Rp)</label>
                        <input type="number" id="tl_allowance" name="tl_allowance" min="0" value="{{ $oldOr('tl_allowance', $settings['tl_allowance'] ?? 0) }}" class="form-input">
                    </div>
                </div>
            </section>
            <section class="space-y-2.5 rounded-xl border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-800">Pembimbing</h2>
                    <span id="guide_total_preview_card" class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-800">Rp 0</span>
                </div>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                    <div>
                        <label class="form-label">Jumlah</label>
                        <input type="number" id="guide_count" name="guide_count" min="0" value="{{ $oldOr('guide_count', $hpp->guide_count ?? 1) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Biaya / Orang (Rp)</label>
                        <input type="number" id="guide_fee" name="guide_fee" min="0" value="{{ $oldOr('guide_fee', $hpp->guide_fee ?? 0) }}" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Uang Saku (Rp)</label>
                        <input type="number" id="guide_allowance" name="guide_allowance" min="0" value="{{ $oldOr('guide_allowance', $settings['guide_allowance'] ?? 0) }}" class="form-input">
                    </div>
                </div>
            </section>
        </div>

        <section class="space-y-2.5 rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="text-xs font-bold uppercase tracking-wide text-slate-800">Pengaturan Harga Publish</h2>
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                <div>
                    <label class="form-label">Margin Laba Kotor (%)</label>
                    <input type="number" id="gross_margin_percent" name="gross_margin_percent" min="0" max="99.99" step="0.01" value="{{ $marginPercent }}" class="form-input" required>
                </div>
                <div>
                    <label class="form-label">Pembulatan HPP &amp; Laba (Rp)</label>
                    <input type="number" id="hpp_profit_rounding" name="hpp_profit_rounding" min="1" value="{{ $hppRounding }}" class="form-input" required>
                </div>
                <div>
                    <label class="form-label">Pembulatan Publish (Rp)</label>
                    <input type="number" id="publish_rounding" name="publish_rounding" min="1" value="{{ $publishRounding }}" class="form-input" required>
                </div>
            </div>
        </section>

        <button type="button" id="btnHitungSemua" class="w-full rounded-xl bg-amber-500 py-3 text-xs font-bold uppercase tracking-wider text-white transition hover:bg-amber-600">
            Hitung HPP Semua Tipe Kamar
        </button>

        <section id="hppResultSection" class="{{ $hasSavedCalculation ? '' : 'hidden' }} scroll-mt-4 space-y-2.5 rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xs font-bold uppercase tracking-wide text-slate-800">Ringkasan HPP &amp; Harga Publish</h2>
                <span id="calcStatusBadge" class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-semibold text-emerald-700">Terhitung</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-[11px] text-slate-500">
                            <th class="py-1.5">Tipe Kamar</th>
                            <th class="py-1.5">Occupancy</th>
                            <th class="py-1.5 text-right">HPP / Pax</th>
                            <th class="py-1.5 text-right">Laba Kotor / Pax</th>
                            <th class="py-1.5 text-right">Harga Publish</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($roomLabels as $code => $label)
                            <tr data-room="{{ $code }}">
                                <td class="py-1.5 font-semibold text-slate-800">{{ $label }}</td>
                                <td class="py-1.5 text-slate-500">{{ $occupancies[$code] }} pax</td>
                                <td class="room-hpp py-1.5 text-right text-slate-700">{{ isset($roomSummary[$code]['hpp']) ? 'Rp '.number_format($roomSummary[$code]['hpp'], 0, ',', '.') : '-' }}</td>
                                <td class="room-margin py-1.5 text-right text-slate-700">{{ isset($roomSummary[$code]['margin']) ? 'Rp '.number_format($roomSummary[$code]['margin'], 0, ',', '.') : '-' }}</td>
                                <td class="room-publish py-1.5 text-right font-bold text-emerald-700">{{ isset($roomSummary[$code]['publish_price']) ? 'Rp '.number_format($roomSummary[$code]['publish_price'], 0, ',', '.') : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                <div class="rounded-lg bg-slate-50 px-3 py-2">
                    <div class="text-[10px] text-slate-500">Total Biaya Tour Leader</div>
                    <div id="tl_total_preview" class="text-xs font-bold text-slate-800">Rp {{ number_format($settings['tl_total'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="rounded-lg bg-slate-50 px-3 py-2">
                    <div class="text-[10px] text-slate-500">Total Biaya Pembimbing</div>
                    <div id="guide_total_preview" class="text-xs font-bold text-slate-800">Rp {{ number_format($settings['guide_total'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="rounded-lg bg-slate-50 px-3 py-2">
                    <div class="text-[10px] text-slate-500">Jamaah Pembayar</div>
                    <div id="paid_pax_preview" class="text-xs font-bold text-slate-800">{{ $settings['paid_pax'] ?? 0 }} Pax</div>
                </div>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-2.5 rounded-xl border border-slate-200 bg-white px-4 py-3">
            <a href="{{ route('products.hpp.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" id="btnSubmitDirector" name="action" value="submit_director" @disabled($isLockedForDirector) class="{{ $hasSavedCalculation ? '' : 'hidden' }} rounded-lg bg-[#033835] px-4 py-2 text-xs font-semibold text-white hover:bg-[#054e4a] disabled:cursor-not-allowed disabled:opacity-50" onclick="return confirm('Kirim perhitungan HPP ini ke Direktur untuk persetujuan?')">
                    Kirim ke Persetujuan Direktur
                </button>
            </div>
        </div>
    </form>
</div>

<style>
    .form-label{display:block;margin-bottom:3px;font-size:10.5px;font-weight:500;color:#64748b}
    .form-hint{margin-top:2px;font-size:9.5px;color:#94a3b8}
    .form-input{width:100%;border:1px solid #cbd5e1;border-radius:7px;padding:6px 9px;font-size:12px;line-height:1.25;color:#334155;background-color:white}
    .form-input:focus{outline:none;border-color:#0f766e;box-shadow:0 0 0 2px rgba(15,118,110,.1)}
    .form-input:read-only{cursor:not-allowed}
    input[type="number"]::-webkit-inner-spin-button,
    input[type="number"]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    input[type="number"] {
        -moz-appearance: textfield;
        appearance: textfield;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('hppForm');
    const btnHitung = document.getElementById('btnHitungSemua');
    const btnSubmitDirector = document.getElementById('btnSubmitDirector');
    const resultSection = document.getElementById('hppResultSection');

    const templateSelect = document.getElementById('hpp_template');
    const btnApplyTemplate = document.getElementById('btnApplyTemplate');
    const templateMessage = document.getElementById('templateMessage');

    async function loadHppTemplates() {
        if (!templateSelect) return;

        try {
            const response = await fetch(templateSelect.dataset.listUrl, {
                headers: {
                    Accept: 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Gagal mengambil daftar HPP tersimpan.');
            }

            const result = await response.json();

            templateSelect.replaceChildren(
                new Option('Pilih HPP tersimpan', ''),
                ...result.data.map(item => new Option(
                    `${item.product_code} - ${item.product_title} (Versi ${item.version})`,
                    item.id
                ))
            );

            if (!result.data.length) {
                templateSelect.replaceChildren(
                    new Option('Belum ada HPP tersimpan dari produk lain', '')
                );
            }
        } catch (error) {
            templateSelect.replaceChildren(
                new Option('Gagal memuat HPP tersimpan', '')
            );

            templateMessage.textContent = error.message;
        }
    }

    function setFieldValue(id, value) {
        const field = document.getElementById(id);

        if (field && value !== null && value !== undefined) {
            field.value = value;
        }
    }

    async function applyHppTemplate() {
        const hppId = templateSelect?.value;

        if (!hppId) {
            alert('Pilih HPP tersimpan terlebih dahulu.');
            return;
        }

        btnApplyTemplate.disabled = true;
        btnApplyTemplate.textContent = 'Memuat...';
        templateMessage.textContent = '';

        try {
            const url = templateSelect.dataset.detailUrl.replace(
                '__HPP_ID__',
                encodeURIComponent(hppId)
            );

            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json'
                }
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Gagal mengambil detail HPP.');
            }

            const data = result.data;
            const settings = data.settings;

            const fields = [
                'foc_pax',
                'kurs_usd',
                'kurs_sar',
                'nights_madinah',
                'nights_makkah',
                'muthawwif_days',
                'tl_count',
                'tl_fee',
                'tl_allowance',
                'guide_count',
                'guide_fee',
                'guide_allowance',
                'gross_margin_percent',
                'hpp_profit_rounding',
                'publish_rounding'
            ];

            fields.forEach(key => {
                setFieldValue(key, settings[key]);
            });

            const componentRows = form.querySelectorAll(
                'tbody tr[data-component-key]'
            );

            componentRows.forEach(row => {
                const key = row.dataset.componentKey;
                const saved = Object.entries(data.components).find(
                    ([savedKey]) => savedKey.toLowerCase() === key.toLowerCase()
                )?.[1];

                if (!saved) return;

                const checkbox = row.querySelector('input[type="checkbox"]');
                const currency = row.querySelector('select');
                const rate = row.querySelector('.hpp-rate');

                if (checkbox) checkbox.checked = saved.active;
                if (currency) {
                    const optionExists = [...currency.options].some(
                        option => option.value === saved.currency
                    );

                    if (optionExists) {
                        currency.value = saved.currency;
                    }
                }

                if (rate) rate.value = saved.rate;
            });

            setCalculatedState(false);
            updateStaffPreviews();

            templateMessage.textContent =
                `HPP dari ${data.source.package_code || ''} - ${data.source.package_name || ''} versi ${data.source.version} berhasil diterapkan. Silakan hitung ulang.`;

        } catch (error) {
            templateMessage.textContent = error.message;
            alert(error.message);
        } finally {
            btnApplyTemplate.disabled = false;
            btnApplyTemplate.textContent = 'Gunakan HPP';
        }
    }

    btnApplyTemplate?.addEventListener('click', applyHppTemplate);

    loadHppTemplates();

    const get = id => Number(document.getElementById(id)?.value || 0);
    const format = value => 'Rp ' + Math.round(value).toLocaleString('id-ID');
    const roundUp = (value, step) => Math.ceil(value / step) * step;

    const roomTypes = {
        QUINTA: 5,
        QUAD: 4,
        TRIPLE: 3,
        DOUBLE: 2
    };

    function setCalculatedState(calculated) {
        resultSection?.classList.toggle('hidden', !calculated);
        btnSubmitDirector?.classList.toggle('hidden', !calculated);
    }

    function getQuantity(basis, pax, occupancy, nightsMadinah, nightsMakkah, duration, muthawwifDays) {
        const rooms = Math.ceil(pax / occupancy);

        switch (basis) {
            case 'pax':
            case 'jamaah':
            case 'orang':
                return pax;
            case 'group':
            case 'grup':
            case 'paket':
                return 1;
            case 'room':
            case 'kamar':
                return rooms;
            case 'room_night':
            case 'kamar_malam':
                return rooms * (nightsMadinah + nightsMakkah);
            case 'room_night_madinah':
            case 'kamar_malam_madinah':
                return rooms * nightsMadinah;
            case 'room_night_makkah':
            case 'kamar_malam_makkah':
                return rooms * nightsMakkah;
            case 'night_madinah':
            case 'malam_madinah':
                return nightsMadinah;
            case 'night_makkah':
            case 'malam_makkah':
                return nightsMakkah;
            case 'muthawwif_day':
            case 'hari_muthawwif':
                return muthawwifDays;
            case 'day':
            case 'hari':
            case 'duration_day':
                return duration;
            default:
                return 1;
        }
    }

    function getComponentQuantity(component, pax, occupancy, nightsMadinah, nightsMakkah, duration, muthawwifDays) {
        const key = component.key.replace(/[^a-z0-9]/g, '');
        const isHotel = key.includes('hotel') || key.includes('akomodasi') || key.includes('penginapan');
        const isMadinah = key.includes('madinah') || key.includes('medina');
        const isMakkah = key.includes('makkah') || key.includes('mekah') || key.includes('mecca');

        const rooms = Math.ceil(pax / occupancy);

        if (isHotel && isMadinah) return rooms * nightsMadinah;
        if (isHotel && isMakkah) return rooms * nightsMakkah;

        return getQuantity(
            component.basis,
            pax,
            occupancy,
            nightsMadinah,
            nightsMakkah,
            duration,
            muthawwifDays
        );
    }

    function updateStaffPreviews() {
        const tlTotal = get('tl_count') * (get('tl_fee') + get('tl_allowance'));
        const guideTotal = get('guide_count') * (get('guide_fee') + get('guide_allowance'));
        const paidPax = Math.max(0, get('target_pax') - get('foc_pax'));

        document.getElementById('tl_total_preview').textContent = format(tlTotal);
        document.getElementById('guide_total_preview').textContent = format(guideTotal);
        document.getElementById('tl_total_preview_card').textContent = format(tlTotal);
        document.getElementById('guide_total_preview_card').textContent = format(guideTotal);
        document.getElementById('paid_pax_preview').textContent = paidPax + ' Pax';
    }

    function calculateHpp() {
        const pax = get('target_pax');
        const foc = get('foc_pax');
        const paidPax = pax - foc;

        if (pax <= 0 || foc < 0 || paidPax < 1) {
            alert('Jumlah FOC harus lebih kecil dari target jamaah.');
            return false;
        }

        const sar = get('kurs_sar');
        const usd = get('kurs_usd');

        if (sar <= 0 || usd <= 0) {
            alert('Kurs SAR dan USD harus lebih besar dari nol.');
            return false;
        }

        const marginPercent = get('gross_margin_percent');
        const hppStep = get('hpp_profit_rounding');
        const publishStep = get('publish_rounding');

        if (marginPercent < 0 || marginPercent >= 100 || hppStep <= 0 || publishStep <= 0) {
            alert('Periksa margin dan pembulatan harga.');
            return false;
        }

        const nightsMadinah = get('nights_madinah');
        const nightsMakkah = get('nights_makkah');
        const duration = get('duration_days');
        const muthawwifDays = get('muthawwif_days');

        if (nightsMadinah < 0 || nightsMakkah < 0 || duration <= 0 || muthawwifDays < 0) {
            alert('Periksa durasi dan jumlah malam.');
            return false;
        }

        const tlTotal = get('tl_count') * (get('tl_fee') + get('tl_allowance'));
        const guideTotal = get('guide_count') * (get('guide_fee') + get('guide_allowance'));

        updateStaffPreviews();

        const components = [];

        form.querySelectorAll('tbody tr[data-component-key]').forEach(row => {
            const checkbox = row.querySelector('input[type="checkbox"]');

            if (!checkbox?.checked) return;

            const currency = row.querySelector('select')?.value || 'IDR';
            const rate = Number(row.querySelector('.hpp-rate')?.value || 0);
            const exchangeRate = currency === 'SAR' ? sar : currency === 'USD' ? usd : 1;

            components.push({
                key: row.dataset.componentKey,
                basis: row.dataset.componentBasis,
                rate: rate * exchangeRate
            });
        });

        if (!components.length && tlTotal === 0 && guideTotal === 0) {
            alert('Aktifkan minimal satu komponen biaya atau masukkan biaya TL/Pembimbing.');
            return false;
        }

        Object.entries(roomTypes).forEach(([code, occupancy]) => {
            let totalCost = tlTotal + guideTotal;

            components.forEach(component => {
                const quantity = getComponentQuantity(
                    component,
                    pax,
                    occupancy,
                    nightsMadinah,
                    nightsMakkah,
                    duration,
                    muthawwifDays
                );

                totalCost += component.rate * quantity;
            });

            const rawHpp = totalCost / paidPax;
            const hpp = roundUp(rawHpp, hppStep);

            const profit = roundUp(
                hpp * (marginPercent / (100 - marginPercent)),
                hppStep
            );

            const publishPrice = roundUp(hpp + profit, publishStep);

            const row = resultSection.querySelector(`tr[data-room="${code}"]`);

            if (!row) return;

            row.querySelector('.room-hpp').textContent = format(hpp);
            row.querySelector('.room-margin').textContent = format(profit);
            row.querySelector('.room-publish').textContent = format(publishPrice);
        });

        setCalculatedState(true);
        resultSection.scrollIntoView({ behavior: 'smooth', block: 'start' });

        return true;
    }

    btnHitung?.addEventListener('click', calculateHpp);

    form?.addEventListener('input', function (event) {
        if (event.target.closest('#hppResultSection')) return;
        setCalculatedState(false);
    });

    form?.addEventListener('change', function (event) {
        if (event.target.closest('#hppResultSection')) return;
        setCalculatedState(false);
    });

    updateStaffPreviews();
});
</script>
@endsection
