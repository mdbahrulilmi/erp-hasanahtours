@extends('layouts.app')

@section('title', 'Keberangkatan')
@section('breadcrumb', 'Produk & Keberangkatan / Keberangkatan')

@section('content')
    @php
        $countdown = function ($date) {
            $days = (int) today()->diffInDays($date);
            return match ($days) { 0 => 'Hari ini', 1 => 'Besok', default => $days . ' hari lagi' };
        };

        $gridStart = $month->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
        $isFiltered = $selectedDate || request()->filled('month');
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-[#0f2422] tracking-tight">Keberangkatan</h1>
        <p class="text-sm text-[#58706d] mt-0.5">
            {{ number_format($within30Days) }} paket berangkat dalam 30 hari ke depan.
        </p>
    </div>

    {{-- Keberangkatan terdekat --}}
    @if ($nearestDate)
        <div class="bg-[#033835] text-white rounded-xl p-5 mb-5 flex flex-col md:flex-row gap-5">
            <div class="md:w-56 shrink-0">
                <p class="text-sm text-white/70">Keberangkatan terdekat</p>
                <p class="text-3xl font-bold mt-1">{{ $countdown($nearestDate) }}</p>
                <p class="text-sm mt-1">{{ $nearestDate->locale('id')->translatedFormat('l, d F Y') }}</p>
            </div>

            <ul class="flex-1 divide-y divide-white/15 max-h-40 overflow-y-auto">
                @foreach ($nearestProducts as $item)
                    <li class="flex items-center justify-between gap-3 py-2">
                        <div class="min-w-0">
                            <p class="font-semibold break-words">{{ $item->title }}</p>
                            <p class="text-xs text-white/70">
                                {{ $item->code }}, dari {{ $item->departure_city ?? '-' }},
                                {{ $item->airline ?? '-' }}
                            </p>
                        </div>
                        @if (Route::has('products.catalog.show'))
                            <a href="{{ route('products.catalog.show', $item->id) }}"
                               class="shrink-0 rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-[#033835]">
                                Detail
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-[320px_1fr] gap-5 items-start">
        {{-- Widget kalender --}}
        <div class="bg-white rounded-xl border border-[#dce8e5] p-4">
            <div class="flex items-center justify-between mb-3">
                @if ($month->gt(today()->startOfMonth()))
                    <a href="{{ route('products.departures.index', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}"
                       aria-label="Bulan sebelumnya"
                       class="w-8 h-8 grid place-items-center rounded-lg border border-[#cadbd7] hover:bg-[#f3f7f6]">&lsaquo;</a>
                @else
                    <span class="w-8 h-8"></span>
                @endif

                <p class="font-semibold text-[#0f2422]">
                    {{ $month->locale('id')->translatedFormat('F Y') }}
                </p>

                <a href="{{ route('products.departures.index', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}"
                   aria-label="Bulan berikutnya"
                   class="w-8 h-8 grid place-items-center rounded-lg border border-[#cadbd7] hover:bg-[#f3f7f6]">&rsaquo;</a>
            </div>

            <div class="grid grid-cols-7 gap-1 text-center text-xs">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayName)
                    <span class="py-1 font-medium text-[#6a827f]">{{ $dayName }}</span>
                @endforeach

                @for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay())
                    @php
                        $key = $day->toDateString();
                        $count = $calendarCounts->get($key, 0);
                        $isSelected = $selectedDate && $day->isSameDay($selectedDate);
                        $ring = $day->isToday() ? 'ring-1 ring-[#033835]' : '';
                    @endphp

                    @if (! $day->isSameMonth($month))
                        <span></span>
                    @elseif ($count)
                        <a href="{{ route('products.departures.index', ['date' => $key]) }}"
                           aria-label="{{ $day->day }}: {{ $count }} paket"
                           class="h-10 rounded-lg flex flex-col items-center justify-center font-semibold {{ $ring }} {{ $isSelected ? 'bg-[#033835] text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">
                            {{ $day->day }}
                            <span class="text-[10px] leading-none font-normal">{{ $count }} pkt</span>
                        </a>
                    @else
                        <span class="h-10 rounded-lg grid place-items-center {{ $ring }} {{ $day->lt(today()) ? 'text-[#b7c8c4]' : 'text-[#4d6b68]' }}">
                            {{ $day->day }}
                        </span>
                    @endif
                @endfor
            </div>
        </div>

        {{-- Daftar keberangkatan --}}
        <div>
            <div class="flex items-center justify-between gap-3 mb-3">
                <h2 class="font-semibold text-[#0f2422]">
                    @if ($selectedDate)
                        Berangkat {{ $selectedDate->locale('id')->translatedFormat('d F Y') }}
                    @elseif ($isFiltered)
                        Berangkat di {{ $month->locale('id')->translatedFormat('F Y') }}
                    @else
                        Semua jadwal mendatang
                    @endif
                </h2>
                @if ($isFiltered)
                    <a href="{{ route('products.departures.index') }}"
                       class="text-xs font-medium text-[#033835] underline">Tampilkan semua</a>
                @endif
            </div>

            <div class="bg-white rounded-xl border border-[#dce8e5] divide-y divide-[#eaf1ef]">
                @forelse ($products as $product)
                    @php
                        $date = \Carbon\Carbon::parse($product->departure_date)->locale('id');
                        $price = collect([
                            $product->price_quinta, $product->price_quad,
                            $product->price_triple, $product->price_double,
                        ])->filter(fn ($value) => $value > 0)->min();
                    @endphp

                    <div class="flex flex-wrap items-center gap-4 p-4">
                        <div class="w-14 text-center">
                            <p class="text-2xl font-bold text-[#033835] leading-none">{{ $date->format('d') }}</p>
                            <p class="text-xs text-[#6a827f] mt-1">{{ $date->translatedFormat('M Y') }}</p>
                        </div>

                        <div class="flex-1 min-w-48">
                            <p class="font-semibold text-[#0f2422] break-words">{{ $product->title }}</p>
                            <p class="text-xs text-[#6a827f]">
                                {{ $product->code }}, dari {{ $product->departure_city ?? '-' }},
                                {{ $product->airline ?? '-' }}, {{ $product->duration_days ?? '-' }} hari
                            </p>
                        </div>

                        <div class="text-right text-xs">
                            <p class="font-medium text-emerald-700">{{ $countdown($date) }}</p>
                            <p class="font-semibold text-[#0f2422]">
                                {{ $price ? 'Rp ' . number_format($price, 0, ',', '.') : '-' }}
                            </p>
                        </div>

                        @if (Route::has('products.catalog.show'))
                            <a href="{{ route('products.catalog.show', $product->id) }}"
                               class="rounded-lg px-3 py-1.5 text-xs font-semibold bg-[#033835] text-white hover:bg-[#054e4a]">
                                Detail
                            </a>
                        @endif
                    </div>
                @empty
                    <p class="px-4 py-10 text-center text-sm text-[#6a827f]">
                        Belum ada keberangkatan pada periode ini. Pilih bulan lain di kalender.
                    </p>
                @endforelse
            </div>

            <div class="mt-4">{{ $products->links() }}</div>
        </div>
    </div>
@endsection
