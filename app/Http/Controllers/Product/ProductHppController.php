<?php

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductHppController extends Controller
{

    public function index(Request $request)
    {
        $statuses = [
            'submitted',
            'pending',
        ];

        $query = Product::query()
            ->whereIn('status', $statuses);

        if ($request->filled('q')) {
            $q = $request->input('q');

            $query->where(function ($sub) use ($q) {
                $sub->where('code', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status') && in_array($request->status, $statuses, true)) {
            $query->where('status', $request->status);
        }

        $countsQuery = Product::query()
            ->whereIn('status', $statuses);

        if ($request->filled('q')) {
            $q = $request->input('q');

            $countsQuery->where(function ($sub) use ($q) {
                $sub->where('code', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%");
            });
        }

        $counts = [
            'all' => (clone $countsQuery)->count(),
        ];

        foreach ($statuses as $status) {
            $counts[$status] = (clone $countsQuery)
                ->where('status', $status)
                ->count();
        }

        $proposals = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('products.hpp.index', compact('proposals', 'counts'));
    }


    public function edit(Product $proposal)
    {
        $hpp = DB::table('product_hpps')
            ->where('product_id', $proposal->id)
            ->orderByDesc('version')
            ->first();

        $breakdown = $this->decodeArray($hpp->hpp_breakdown ?? null);
        $savedComponents = $breakdown['components'] ?? $breakdown;

        $hotels = $this->decodeArray($proposal->hotels);

        $getHotelInfo = function (string $destination) use ($hotels) {
            $result = [];

            foreach ($hotels as $hotel) {
                if (!is_array($hotel)) {
                    continue;
                }

                $hotelName = $hotel['nama_hotel'] ?? $hotel['name'] ?? '-';

                $location = strtolower(implode(' ', array_filter([
                    $hotel['kota'] ?? null,
                    $hotel['nama_kota'] ?? null,
                    $hotel['city'] ?? null,
                    $hotel['lokasi'] ?? null,
                    $hotel['area'] ?? null,
                    $hotel['wilayah'] ?? null,
                    $hotel['tipe'] ?? null,
                    $hotel['jenis'] ?? null,
                    $hotelName,
                ])));

                if (str_contains($location, strtolower($destination))) {
                    $result[] = $hotelName;
                }
            }

            return array_values(array_unique($result));
        };

        $hotelMadinah = $getHotelInfo('madinah');
        $hotelMakkah = $getHotelInfo('makkah');

        $descriptions = [
            'tiket_pesawat' => $proposal->airline
                ? 'Maskapai: '.$proposal->airline
                : null,
            'hotel_madinah' => count($hotelMadinah)
                ? 'Hotel: '.implode(', ', $hotelMadinah)
                : null,
            'hotel_makkah' => count($hotelMakkah)
                ? 'Hotel: '.implode(', ', $hotelMakkah)
                : null,
        ];

        $masterComponents = DB::table('master_hpp')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $components = $masterComponents->map(function ($comp) use ($savedComponents, $descriptions) {
            $fromDb = $savedComponents[$comp->code] ?? [];

            $currencies = $this->decodeArray($comp->allowed_currencies);

            if (!$currencies) {
                $currencies = ['IDR', 'SAR', 'USD'];
            }

            $description = $descriptions[$comp->code] ?? null;

            $defaultCurrency = in_array('IDR', $currencies)
                ? 'IDR'
                : ($currencies[0] ?? 'IDR');

            return [
                'key' => $comp->code,
                'label' => $comp->name,
                'sub' => $comp->category,
                'basis' => $comp->unit,
                'description' => $description,
                'currencies' => $currencies,
                'currency' => $fromDb['currency'] ?? $defaultCurrency,
                'active' => (bool) ($fromDb['active'] ?? ($description !== null)),
                'rate' => (float) ($fromDb['rate'] ?? 0),
            ];
        })->all();

        $roomTypes = $this->buildRoomTypes($proposal, $hpp, $breakdown);

        return view('products.hpp.form', [
            'proposal' => $proposal,
            'components' => $components,
            'roomTypes' => $roomTypes,
            'hpp' => $hpp,
        ]);
    }

    public function update(Request $request, Product $proposal)
    {
        Log::info('HPP UPDATE: REQUEST MASUK', [
            'proposal_id' => $proposal->id,
            'current_status' => $proposal->status,
            'action' => $request->input('action'),
            'user_id' => auth()->id(),
        ]);

        try {
            $data = $request->validate([
                'target_pax' => ['required', 'integer', 'min:1'],
                'nights_madinah' => ['nullable', 'integer', 'min:0'],
                'nights_makkah' => ['nullable', 'integer', 'min:0'],
                'duration_days' => ['nullable', 'integer', 'min:1'],
                'departure_city' => ['nullable', 'string', 'max:100'],
                'departure_date' => ['nullable', 'date'],
                'kurs_sar' => ['required', 'numeric', 'min:1'],
                'kurs_usd' => ['required', 'numeric', 'min:1'],
                'tl_count' => ['nullable', 'integer', 'min:0'],
                'tl_fee' => ['nullable', 'numeric', 'min:0'],
                'guide_count' => ['nullable', 'integer', 'min:0'],
                'guide_fee' => ['nullable', 'numeric', 'min:0'],
                'target_margin' => ['nullable', 'numeric', 'min:0'],
                'rounding_step' => ['nullable', 'integer', 'min:1'],
                'components' => ['required', 'array'],
                'components.*.key' => ['required', 'string'],
                'components.*.basis' => ['required', 'string'],
                'components.*.currency' => ['required', 'in:IDR,SAR,USD'],
                'components.*.rate' => ['nullable', 'numeric', 'min:0'],
                'components.*.quantity' => ['nullable', 'numeric', 'min:0'],
                'components.*.active' => ['nullable', 'boolean'],
                'action' => ['required', 'in:save_hpp,submit_director'],
            ]);

            if (!in_array($proposal->status, ['submitted', 'revision'], true)) {
                return back()->with('error', 'Produk tidak dapat diproses pada status saat ini.');
            }

            $pax = (int) $data['target_pax'];
            $nightsMadinah = (int) ($data['nights_madinah'] ?? 0);
            $nightsMakkah = (int) ($data['nights_makkah'] ?? 0);
            $durationDays = (int) ($data['duration_days'] ?? $proposal->duration_days);

            $kursSar = (float) $data['kurs_sar'];
            $kursUsd = (float) $data['kurs_usd'];
            $margin = (float) ($data['target_margin'] ?? 0);
            $step = (int) ($data['rounding_step'] ?? 10000);

            $occupancies = [
                'QUNTA' => 5,
                'QUAD' => 4,
                'TRIPLE' => 3,
                'DOUBLE' => 2,
            ];

            $masterComponents = DB::table('master_hpp')
                ->get()
                ->keyBy('code');

            $componentsMap = [];
            $totalCostIdr = 0;

            foreach ($data['components'] as $row) {
                $key = $row['key'];

                $master = $masterComponents->get($key);

                if (!$master) {
                    throw new \RuntimeException("Komponen HPP {$key} tidak ditemukan.");
                }

                $active = filter_var(
                    $row['active'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                );

                $rate = (float) ($row['rate'] ?? 0);
                $currency = $row['currency'];

                $quantity = $this->getComponentQuantity(
                    $key,
                    $row['basis'],
                    $pax,
                    $nightsMadinah,
                    $nightsMakkah,
                    $durationDays
                );

                $multiplier = match ($currency) {
                    'SAR' => $kursSar,
                    'USD' => $kursUsd,
                    default => 1,
                };

                $subtotal = $active
                    ? $rate * $multiplier * $quantity
                    : 0;

                $componentsMap[$key] = [
                    'active' => $active,
                    'basis' => $row['basis'],
                    'currency' => $currency,
                    'rate' => $rate,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];

                if ($active) {
                    $totalCostIdr += $subtotal;
                }
            }

            $tlCount = (int) ($data['tl_count'] ?? 0);
            $tlFee = (float) ($data['tl_fee'] ?? 0);
            $guideCount = (int) ($data['guide_count'] ?? 0);
            $guideFee = (float) ($data['guide_fee'] ?? 0);

            $tlTotal = $tlCount * $tlFee;
            $guideTotal = $guideCount * $guideFee;

            $totalCostIdr += $tlTotal + $guideTotal;

            $hppPerPax = (int) round($totalCostIdr / $pax);

            $roomSummary = collect($occupancies)->mapWithKeys(function ($occupancy, $code) use (
                $componentsMap,
                $pax,
                $nightsMadinah,
                $nightsMakkah,
                $kursSar,
                $kursUsd,
                $tlTotal,
                $guideTotal,
                $margin,
                $step
            ) {
                $total = 0;

                foreach ($componentsMap as $key => $component) {
                    if (!$component['active']) {
                        continue;
                    }

                    $quantity = $component['quantity'];

                    if ($key === 'hotel_madinah') {
                        $quantity = (int) ceil($pax / $occupancy) * $nightsMadinah;
                    } elseif ($key === 'hotel_makkah') {
                        $quantity = (int) ceil($pax / $occupancy) * $nightsMakkah;
                    }

                    $multiplier = match ($component['currency']) {
                        'SAR' => $kursSar,
                        'USD' => $kursUsd,
                        default => 1,
                    };

                    $total += $component['rate'] * $multiplier * $quantity;
                }

                $total += $tlTotal + $guideTotal;

                $hpp = (int) round($total / $pax);
                $price = (int) (ceil(($hpp + $margin) / $step) * $step);

                return [
                    $code => [
                        'hpp' => $hpp,
                        'margin' => (int) round($margin),
                        'publish_price' => $price,
                        'occupancy' => $occupancy,
                    ],
                ];
            })->all();

            $submitToDirector = $data['action'] === 'submit_director';

            $nextProductStatus = $submitToDirector
                ? 'pending'
                : 'submitted';

            $nextHppStatus = $submitToDirector
                ? 'pending'
                : 'draft';

            $breakdown = [
                'components' => $componentsMap,
                'room_summary' => $roomSummary,
            ];

            DB::transaction(function () use (
                $proposal,
                $data,
                $componentsMap,
                $breakdown,
                $roomSummary,
                $totalCostIdr,
                $hppPerPax,
                $pax,
                $nightsMadinah,
                $nightsMakkah,
                $kursSar,
                $kursUsd,
                $tlCount,
                $tlFee,
                $guideCount,
                $guideFee,
                $margin,
                $step,
                $nextProductStatus,
                $nextHppStatus,
                $submitToDirector,
                $masterComponents
            ) {
                $latestHpp = DB::table('product_hpps')
                    ->where('product_id', $proposal->id)
                    ->orderByDesc('version')
                    ->first();

                if ($latestHpp && in_array($latestHpp->status, ['draft', 'revision'], true)) {
                    $hppId = $latestHpp->id;

                    DB::table('product_hpps')
                        ->where('id', $hppId)
                        ->update([
                            'target_pax' => $pax,
                            'nights_madinah' => $nightsMadinah,
                            'nights_makkah' => $nightsMakkah,
                            'kurs_sar' => $kursSar,
                            'kurs_usd' => $kursUsd,
                            'tl_count' => $tlCount,
                            'tl_fee' => $tlFee,
                            'guide_count' => $guideCount,
                            'guide_fee' => $guideFee,
                            'target_margin' => $margin,
                            'rounding_step' => $step,
                            'hpp_total' => $totalCostIdr,
                            'estimated_hpp' => $hppPerPax,
                            'price_quinta' => $roomSummary['QUNTA']['publish_price'],
                            'price_quad' => $roomSummary['QUAD']['publish_price'],
                            'price_triple' => $roomSummary['TRIPLE']['publish_price'],
                            'price_double' => $roomSummary['DOUBLE']['publish_price'],
                            'hpp_breakdown' => json_encode($breakdown),
                            'status' => $nextHppStatus,
                            'updated_at' => now(),
                        ]);
                } else {
                    $version = ((int) DB::table('product_hpps')
                        ->where('product_id', $proposal->id)
                        ->max('version')) + 1;

                    $hppId = DB::table('product_hpps')->insertGetId([
                        'product_id' => $proposal->id,
                        'version' => $version,
                        'target_pax' => $pax,
                        'nights_madinah' => $nightsMadinah,
                        'nights_makkah' => $nightsMakkah,
                        'kurs_sar' => $kursSar,
                        'kurs_usd' => $kursUsd,
                        'tl_count' => $tlCount,
                        'tl_fee' => $tlFee,
                        'guide_count' => $guideCount,
                        'guide_fee' => $guideFee,
                        'target_margin' => $margin,
                        'rounding_step' => $step,
                        'hpp_total' => $totalCostIdr,
                        'estimated_hpp' => $hppPerPax,
                        'price_quinta' => $roomSummary['QUNTA']['publish_price'],
                        'price_quad' => $roomSummary['QUAD']['publish_price'],
                        'price_triple' => $roomSummary['TRIPLE']['publish_price'],
                        'price_double' => $roomSummary['DOUBLE']['publish_price'],
                        'hpp_breakdown' => json_encode($breakdown),
                        'status' => $nextHppStatus,
                        'created_by' => auth()->id(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('product_hpp_components')
                    ->where('product_hpp_id', $hppId)
                    ->delete();

                $componentRows = [];

                foreach ($componentsMap as $key => $component) {
                    $master = $masterComponents->get($key);

                    $componentRows[] = [
                        'product_hpp_id' => $hppId,
                        'master_hpp_id' => $master->id,
                        'component_code' => $key,
                        'component_name' => $master->name,
                        'quantity' => $component['quantity'],
                        'unit' => $component['basis'],
                        'rate' => $component['rate'],
                        'currency' => $component['currency'],
                        'exchange_rate' => match ($component['currency']) {
                            'SAR' => $kursSar,
                            'USD' => $kursUsd,
                            default => 1,
                        },
                        'subtotal' => $component['subtotal'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if ($componentRows) {
                    DB::table('product_hpp_components')->insert($componentRows);
                }

                DB::table('products')
                    ->where('id', $proposal->id)
                    ->update([
                        'quota' => $pax,
                        'duration_days' => (int) ($data['duration_days'] ?? $proposal->duration_days),
                        'departure_city' => $data['departure_city'] ?? $proposal->departure_city,
                        'departure_date' => $data['departure_date'] ?? $proposal->departure_date,
                        'price_quinta' => $roomSummary['QUNTA']['publish_price'],
                        'price_quad' => $roomSummary['QUAD']['publish_price'],
                        'price_triple' => $roomSummary['TRIPLE']['publish_price'],
                        'price_double' => $roomSummary['DOUBLE']['publish_price'],
                        'status' => $nextProductStatus,
                        'updated_at' => now(),
                    ]);
            });

            Log::info('HPP UPDATE: BERHASIL', [
                'proposal_id' => $proposal->id,
                'action' => $data['action'],
                'product_status' => $nextProductStatus,
                'hpp_status' => $nextHppStatus,
            ]);

            return redirect()
                ->route('products.hpp.index')
                ->with(
                    'success',
                    $submitToDirector
                        ? 'Perhitungan HPP berhasil disimpan dan dikirim ke Direktur.'
                        : 'Perhitungan HPP berhasil disimpan.'
                );

        } catch (\Throwable $e) {
            Log::error('HPP UPDATE: TERJADI ERROR', [
                'proposal_id' => $proposal->id,
                'action' => $request->input('action'),
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            throw $e;
        }
    }

    private function getComponentQuantity(
        string $key,
        string $basis,
        int $pax,
        int $nightsMadinah,
        int $nightsMakkah,
        int $durationDays
    ): float {
        return match ($key) {
            'hotel_madinah' => $nightsMadinah,
            'hotel_makkah' => $nightsMakkah,
            'muthowwif' => $durationDays,
            'tambahan_bus_city_tour',
            'transport_lokal',
            'hotel_transit_bandara' => 1,
            default => match (strtolower(trim($basis))) {
                'pax' => $pax,
                'hari' => $durationDays,
                'group' => 1,
                default => 1,
            },
        };
    }

    private function buildRoomTypes(
        Product $proposal,
        $hpp = null,
        array $breakdown = []
    ): array {
        $summary = $breakdown['room_summary'] ?? [];

        $occupancies = [
            'QUNTA' => 5,
            'QUAD' => 4,
            'TRIPLE' => 3,
            'DOUBLE' => 2,
        ];

        return collect($occupancies)->map(function ($occupancy, $code) use (
            $summary,
            $proposal,
            $hpp
        ) {
            $fallbackPublish = match ($code) {
                'QUNTA' => $hpp->price_quinta ?? $proposal->price_quinta ?? 0,
                'QUAD' => $hpp->price_quad ?? $proposal->price_quad ?? 0,
                'TRIPLE' => $hpp->price_triple ?? $proposal->price_triple ?? 0,
                'DOUBLE' => $hpp->price_double ?? $proposal->price_double ?? 0,
                default => 0,
            };

            return [
                'code' => $code,
                'occupancy' => $occupancy,
                'hpp' => $summary[$code]['hpp'] ?? ($hpp->estimated_hpp ?? 0),
                'margin' => $summary[$code]['margin'] ?? ($hpp->target_margin ?? 0),
                'publish_price' => $summary[$code]['publish_price'] ?? $fallbackPublish,
            ];
        })->values()->all();
    }

    private function decodeArray($value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_object($value)) {
            return (array) $value;
        }

        if (is_string($value)) {
            return json_decode($value, true) ?: [];
        }

        return [];
    }

    private function defaultComponents(): array
    {
        return [
            ['key' => 'tiket_pesawat', 'label' => 'Tiket Pesawat', 'sub' => 'Tiket Pesawat', 'basis' => 'Pax', 'currency' => 'IDR', 'active' => true, 'rate' => 0],
            ['key' => 'hotel_madinah', 'label' => 'Hotel Madinah', 'sub' => 'Hotel Madinah', 'basis' => 'Kamar / malam', 'currency' => 'SAR', 'active' => true, 'rate' => 0],
            ['key' => 'hotel_makkah', 'label' => 'Hotel Makkah', 'sub' => 'Hotel Makkah', 'basis' => 'Kamar / malam', 'currency' => 'SAR', 'active' => true, 'rate' => 0],
            ['key' => 'visa_only', 'label' => 'Visa Only', 'sub' => 'Visa Only', 'basis' => 'Pax', 'currency' => 'USD', 'active' => true, 'rate' => 0],
            ['key' => 'perlengkapan', 'label' => 'Perlengkapan Jamaah', 'sub' => 'Perlengkapan', 'basis' => 'Pax', 'currency' => 'IDR', 'active' => true, 'rate' => 0],
        ];
    }
}
