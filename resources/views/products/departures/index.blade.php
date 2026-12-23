@extends('layouts.app')

@section('title', 'Keberangkatan')
@section('breadcrumb', 'Produk / Keberangkatan')

@section('content')
    @php
        $countdown = function ($date) {
            $days = (int) today()->diffInDays($date, false);
            if ($days < 0) {
                return 'Sudah lewat';
            }
            return match ($days) {
                0 => 'Hari ini',
                1 => 'Besok',
                default => $days . ' hari lagi',
            };
        };

        $gridStart = $month->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
        $isFiltered = $selectedDate || request()->filled('month');
        $card = 'rounded-xl border border-[#dce8e5] bg-white shadow-[0_1px_2px_rgba(15,36,34,0.03)]';
    @endphp

    <div class="mx-auto max-w-7xl space-y-5">
        <header class="{{ $card }} flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#0f2422]">Keberangkatan</h1>
                <p class="mt-0.5 text-sm text-[#58706d]">
                    <strong class="font-semibold text-[#033835] tabular-nums">{{ number_format($within30Days) }}</strong>
                    paket berangkat dalam 30 hari ke depan.
                </p>
            </div>

            @if ($isFiltered)
                <a href="{{ route('products.departures.index') }}"
                   class="inline-flex items-center justify-center rounded-lg border border-[#cadbd7] bg-[#f8fbfa] px-3.5 py-2 text-xs font-semibold text-[#033835] transition hover:border-[#033835] hover:bg-[#f3f7f6]">
                    Reset filter
                </a>
            @endif
        </header>

        @if ($nearestDate)
            <section class="overflow-hidden rounded-xl bg-[#033835] text-white shadow-sm">
                <div class="grid grid-cols-1 divide-y divide-white/15 md:grid-cols-12 md:divide-x md:divide-y-0">
                    <div class="p-5 md:col-span-4 lg:col-span-3">
                        <span class="inline-flex items-center rounded-md bg-white/10 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-[#c5ded8]">
                            Keberangkatan terdekat
                        </span>
                        <p class="mt-3 text-3xl font-bold tracking-tight">{{ $countdown($nearestDate) }}</p>
                        <p class="mt-1 text-sm text-white/85">
                            {{ $nearestDate->locale('id')->translatedFormat('l, d F Y') }}
                        </p>
                    </div>

                    <ul class="max-h-56 divide-y divide-white/10 overflow-y-auto md:col-span-8 lg:col-span-9">
                        @foreach ($nearestProducts as $item)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-white/5">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded bg-white/15 px-2 py-0.5 font-mono text-[11px] font-semibold text-white">
                                            {{ $item->code }}
                                        </span>
                                        <p class="truncate font-semibold text-white">{{ $item->title }}</p>
                                    </div>
                                    <p class="mt-1 text-xs text-white/75">
                                        Dari {{ $item->departure_city ?? '-' }} &bull; {{ $item->airline ?? '-' }}
                                        @if ($item->duration_days)
                                            &bull; {{ $item->duration_days }} hari
                                        @endif
                                    </p>
                                </div>

                                @if (Route::has('products.catalog.show'))
                                    <a href="{{ route('products.catalog.show', $item->id) }}"
                                       class="shrink-0 rounded-lg bg-white px-3.5 py-1.5 text-xs font-semibold text-[#033835] transition hover:bg-[#e8f2ef]">
                                        Detail
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[340px_1fr]">
            <aside class="{{ $card }} p-4 sm:p-5 lg:sticky lg:top-4">
                <div class="mb-4 flex items-center justify-between gap-2">
                    @if ($month->gt(today()->startOfMonth()))
                        <a href="{{ route('products.departures.index', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}"
                           aria-label="Bulan sebelumnya"
                           class="grid h-9 w-9 place-items-center rounded-lg border border-[#cadbd7] text-base font-semibold text-[#0f2422] transition hover:border-[#033835] hover:bg-[#f3f7f6]">
                            &lsaquo;
                        </a>
                    @else
                        <span class="h-9 w-9"></span>
                    @endif

                    <p class="text-sm font-bold text-[#0f2422]">
                        {{ $month->locale('id')->translatedFormat('F Y') }}
                    </p>

                    <a href="{{ route('products.departures.index', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}"
                       aria-label="Bulan berikutnya"
                       class="grid h-9 w-9 place-items-center rounded-lg border border-[#cadbd7] text-base font-semibold text-[#0f2422] transition hover:border-[#033835] hover:bg-[#f3f7f6]">
                        &rsaquo;
                    </a>
                </div>

                <div class="grid grid-cols-7 gap-1 text-center text-xs">
                    @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayName)
                        <span class="py-1.5 font-semibold text-[#6a827f]">{{ $dayName }}</span>
                    @endforeach

                    @for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay())
                        @php
                            $key = $day->toDateString();
                            $count = $calendarCounts->get($key, 0);
                            $isSelected = $selectedDate && $day->isSameDay($selectedDate);
                            $ring = $day->isToday() ? 'ring-2 ring-[#033835]/60' : '';
                        @endphp

                        @if (! $day->isSameMonth($month))
                            <span class="h-11"></span>
                        @elseif ($count)
                            <a href="{{ route('products.departures.index', ['date' => $key]) }}"
                               aria-label="{{ $day->day }}: {{ $count }} paket"
                               class="flex h-11 flex-col items-center justify-center rounded-lg font-semibold tabular-nums transition {{ $ring }} {{ $isSelected ? 'bg-[#033835] text-white shadow-sm' : 'border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">
                                <span class="leading-none">{{ $day->day }}</span>
                                <span class="mt-0.5 text-[10px] font-medium leading-none {{ $isSelected ? 'text-white/85' : 'text-emerald-700' }}">
                                    {{ $count }} pkt
                                </span>
                            </a>
                        @else
                            <span class="grid h-11 place-items-center rounded-lg tabular-nums {{ $ring }} {{ $day->lt(today()) ? 'text-[#b7c8c4]' : 'text-[#4d6b68]' }}">
                                {{ $day->day }}
                            </span>
                        @endif
                    @endfor
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-[#eaf1ef] pt-3 text-[11px] text-[#6a827f]">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded border border-emerald-300 bg-emerald-100"></span>
                        Ada jadwal
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded ring-2 ring-[#033835]/60"></span>
                        Hari ini
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded bg-[#033835]"></span>
                        Dipilih
                    </span>
                </div>
            </aside>

            <section class="min-w-0 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-[#0f2422]">
                        @if ($selectedDate)
                            Berangkat {{ $selectedDate->locale('id')->translatedFormat('d F Y') }}
                        @elseif ($isFiltered)
                            Berangkat di {{ $month->locale('id')->translatedFormat('F Y') }}
                        @else
                            Semua jadwal mendatang
                        @endif
                    </h2>

                    <span class="rounded-md bg-[#f3f7f6] px-2.5 py-1 text-xs font-semibold tabular-nums text-[#4d6b68]">
                        {{ $products->total() }} jadwal
                    </span>
                </div>

                <div class="{{ $card }} divide-y divide-[#eaf1ef] overflow-hidden">
                    @forelse ($products as $product)
                        @php
                            $date = \Carbon\Carbon::parse($product->departure_date)->locale('id');
                            $price = collect([
                                $product->price_quinta, $product->price_quad,
                                $product->price_triple, $product->price_double,
                            ])->filter(fn ($value) => is_numeric($value) && $value > 0)->min();
                            $quota = (int) ($product->quota ?? 0);
                            $filled = (int) ($product->filled_slot ?? 0);
                            $rem = max(0, $quota - $filled);
                        @endphp

                        <div class="flex flex-col gap-4 p-4 transition hover:bg-[#f9fbfb] sm:flex-row sm:items-center sm:p-5">
                            <div class="flex w-full items-center gap-3 sm:w-20 sm:flex-col sm:justify-center sm:gap-0.5 sm:rounded-xl sm:border sm:border-[#dce8e5] sm:bg-[#f4f8f7] sm:py-2.5 sm:text-center">
                                <p class="text-2xl font-bold leading-none tabular-nums text-[#033835]">
                                    {{ $date->format('d') }}
                                </p>
                                <p class="text-xs font-medium text-[#58706d] sm:mt-1">
                                    {{ $date->translatedFormat('M Y') }}
                                </p>
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if (filled($product->code))
                                        <span class="rounded-md border border-[#dce8e5] bg-[#f4f8f7] px-2 py-0.5 font-mono text-[11px] font-semibold text-[#033835]">
                                            {{ $product->code }}
                                        </span>
                                    @endif
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                        {{ $countdown($date) }}
                                    </span>
                                </div>

                                <p class="mt-1.5 break-words text-base font-bold text-[#0f2422]">
                                    {{ $product->title }}
                                </p>

                                <p class="mt-1 text-xs text-[#6a827f]">
                                    Dari <strong class="font-medium text-[#4d6b68]">{{ $product->departure_city ?? '-' }}</strong>
                                    &bull; {{ $product->airline ?? '-' }}
                                    &bull; {{ $product->duration_days ?? '-' }} hari
                                    @if ($quota > 0)
                                        &bull; sisa <strong class="font-medium text-[#0f2422] tabular-nums">{{ $rem }}/{{ $quota }}</strong> seat
                                    @endif
                                </p>
                            </div>

                            <div class="flex items-center justify-between gap-4 border-t border-[#eaf1ef] pt-3 sm:border-t-0 sm:pt-0 sm:text-right">
                                <div>
                                    <p class="text-[11px] text-[#6a827f]">Mulai dari</p>
                                    <p class="text-sm font-bold tabular-nums text-[#033835]">
                                        {{ $price ? 'Rp ' . number_format($price, 0, ',', '.') : '-' }}
                                    </p>
                                </div>

                                @if (Route::has('products.catalog.show'))
                                    <a href="{{ route('products.catalog.show', $product->id) }}"
                                       class="shrink-0 rounded-lg bg-[#033835] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#054e4a]">
                                        Detail
                                    </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-12 text-center">
                            <p class="text-sm font-semibold text-[#0f2422]">
                                Belum ada keberangkatan pada periode ini
                            </p>
                            <p class="mt-1 text-xs text-[#6a827f]">
                                Coba pilih tanggal bertanda hijau di kalender atau reset filter.
                            </p>
                        </div>
                    @endforelse
                </div>

                @if ($products->hasPages())
                    <div class="pt-1">{{ $products->links() }}</div>
                @endif
            </section>
        </div>
    </div>
@endsection
