<?php

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ProductHppController extends Controller
{
    private const ROOM_TYPES = [
        'QUINTA' => 5,
        'QUAD' => 4,
        'TRIPLE' => 3,
        'DOUBLE' => 2,
    ];

    public function index(Request $request)
    {
        $statuses = ['submitted', 'pending'];

        $query = Product::query()->whereIn('status', $statuses);
        $countsQuery = Product::query()->whereIn('status', $statuses);

        if ($request->filled('q')) {
            $search = $request->string('q')->toString();

            foreach ([$query, $countsQuery] as $builder) {
                $builder->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            }
        }

        if ($request->filled('status') && in_array($request->status, $statuses, true)) {
            $query->where('status', $request->status);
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
        $savedComponents = $breakdown['components'] ?? [];

        $hotels = $this->decodeArray($proposal->hotels);

        $hotelMadinah = $this->extractHotels($hotels, 'madinah');
        $hotelMakkah = $this->extractHotels($hotels, 'makkah');

        $descriptions = [
            'tiket_pesawat' => $proposal->airline
                ? 'Maskapai dari paket: '.$proposal->airline
                : null,
            'hotel_madinah' => $hotelMadinah
                ? 'Hotel paket: '.$hotelMadinah
                : null,
            'hotel_makkah' => $hotelMakkah
                ? 'Hotel paket: '.$hotelMakkah
                : null,
        ];

        $masterComponents = DB::table('master_hpp')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $components = $masterComponents->map(function ($comp) use ($savedComponents, $descriptions) {
            $saved = $savedComponents[$comp->code] ?? [];
            $currencies = $this->decodeArray($comp->allowed_currencies);

            if (!$currencies) {
                $currencies = ['IDR', 'SAR', 'USD'];
            }

            $defaultCurrency = in_array('IDR', $currencies, true)
                ? 'IDR'
                : ($currencies[0] ?? 'IDR');

            return [
                'key' => $comp->code,
                'label' => $comp->name,
                'sub' => $comp->category,
                'basis' => $comp->unit,
                'description' => $descriptions[$comp->code] ?? null,
                'currencies' => $currencies,
                'currency' => $saved['currency'] ?? $defaultCurrency,
                'active' => (bool) ($saved['active'] ?? false),
                'rate' => (float) ($saved['rate'] ?? 0),
            ];
        })->values()->all();

        $settings = $breakdown['settings'] ?? [];

        $roomTypes = $this->buildRoomTypes($proposal, $hpp, $breakdown);

        return view('products.hpp.form', [
            'proposal' => $proposal,
            'components' => $components,
            'roomTypes' => $roomTypes,
            'hpp' => $hpp,
            'breakdown' => $breakdown,
            'settings' => $settings,
            'hotelMadinah' => $hotelMadinah,
            'hotelMakkah' => $hotelMakkah,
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
                'foc_pax' => ['nullable', 'integer', 'min:0'],
                'nights_madinah' => ['nullable', 'integer', 'min:0'],
                'nights_makkah' => ['nullable', 'integer', 'min:0'],
                'duration_days' => ['nullable', 'integer', 'min:1'],
                'muthawwif_days' => ['nullable', 'integer', 'min:0'],
                'departure_city' => ['nullable', 'string', 'max:100'],
                'departure_date' => ['nullable', 'date'],
                'kurs_sar' => ['required', 'numeric', 'min:1'],
                'kurs_usd' => ['required', 'numeric', 'min:1'],
                'tl_count' => ['nullable', 'integer', 'min:0'],
                'tl_fee' => ['nullable', 'numeric', 'min:0'],
                'tl_allowance' => ['nullable', 'numeric', 'min:0'],
                'guide_count' => ['nullable', 'integer', 'min:0'],
                'guide_fee' => ['nullable', 'numeric', 'min:0'],
                'guide_allowance' => ['nullable', 'numeric', 'min:0'],
                'gross_margin_percent' => ['required', 'numeric', 'min:0', 'lt:100'],
                'hpp_profit_rounding' => ['required', 'integer', 'min:1'],
                'publish_rounding' => ['required', 'integer', 'min:1'],
                'components' => ['required', 'array'],
                'components.*.key' => ['required', 'string', 'max:100'],
                'components.*.basis' => ['required', 'string', 'max:100'],
                'components.*.currency' => ['required', 'in:IDR,SAR,USD'],
                'components.*.rate' => ['nullable', 'numeric', 'min:0'],
                'components.*.active' => ['nullable', 'boolean'],
                'action' => ['required', 'in:save_hpp,submit_director'],
            ]);

            if (!in_array($proposal->status, ['submitted', 'revision'], true)) {
                return back()
                    ->withInput()
                    ->with('error', 'Produk tidak dapat diproses pada status saat ini.');
            }

            $pax = (int) $data['target_pax'];
            $foc = (int) ($data['foc_pax'] ?? 0);
            $paidPax = $pax - $foc;

            if ($paidPax < 1) {
                throw ValidationException::withMessages([
                    'foc_pax' => 'Jumlah FOC harus lebih kecil dari target jamaah.',
                ]);
            }

            $nightsMadinah = (int) ($data['nights_madinah'] ?? 0);
            $nightsMakkah = (int) ($data['nights_makkah'] ?? 0);
            $durationDays = (int) ($data['duration_days'] ?? $proposal->duration_days ?? 1);
            $muthawwifDays = (int) ($data['muthawwif_days'] ?? 0);

            $kursSar = (float) $data['kurs_sar'];
            $kursUsd = (float) $data['kurs_usd'];

            $marginPercent = (float) $data['gross_margin_percent'];
            $hppProfitRounding = (int) $data['hpp_profit_rounding'];
            $publishRounding = (int) $data['publish_rounding'];

            $masterComponents = DB::table('master_hpp')
                ->where('is_active', true)
                ->get()
                ->keyBy('code');

            $componentsMap = [];
            $totalCostIdr = 0;

            foreach ($data['components'] as $row) {
                $key = $row['key'];

                $master = $masterComponents->get($key);

                if (!$master) {
                    throw ValidationException::withMessages([
                        'components' => "Komponen {$key} tidak ditemukan atau sudah tidak aktif.",
                    ]);
                }

                $active = filter_var(
                    $row['active'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                );

                $rate = (float) ($row['rate'] ?? 0);
                $currency = $row['currency'];

                $exchangeRate = match ($currency) {
                    'SAR' => $kursSar,
                    'USD' => $kursUsd,
                    default => 1,
                };

                $quantity = $this->getComponentQuantity(
                    $key,
                    $row['basis'],
                    $pax,
                    $nightsMadinah,
                    $nightsMakkah,
                    $durationDays,
                    $muthawwifDays
                );

                $subtotal = $active
                    ? $rate * $exchangeRate * $quantity
                    : 0;

                $componentsMap[$key] = [
                    'active' => $active,
                    'basis' => $row['basis'],
                    'currency' => $currency,
                    'rate' => $rate,
                    'exchange_rate' => $exchangeRate,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];

                $totalCostIdr += $subtotal;
            }

            $tlCount = (int) ($data['tl_count'] ?? 0);
            $tlFee = (float) ($data['tl_fee'] ?? 0);
            $tlAllowance = (float) ($data['tl_allowance'] ?? 0);

            $guideCount = (int) ($data['guide_count'] ?? 0);
            $guideFee = (float) ($data['guide_fee'] ?? 0);
            $guideAllowance = (float) ($data['guide_allowance'] ?? 0);

            $tlTotal = $tlCount * ($tlFee + $tlAllowance);
            $guideTotal = $guideCount * ($guideFee + $guideAllowance);

            $totalCostIdr += $tlTotal + $guideTotal;

            $roomSummary = [];

            foreach (self::ROOM_TYPES as $code => $occupancy) {
                $roomTotal = $tlTotal + $guideTotal;
                $roomComponentDetails = [];

                foreach ($componentsMap as $key => $component) {
                    if (!$component['active']) {
                        continue;
                    }

                    $quantity = $this->getRoomComponentQuantity(
                        $key,
                        $component['basis'],
                        $pax,
                        $occupancy,
                        $nightsMadinah,
                        $nightsMakkah,
                        $durationDays,
                        $muthawwifDays
                    );

                    $subtotal = $component['rate']
                        * $component['exchange_rate']
                        * $quantity;

                    $roomTotal += $subtotal;

                    $roomComponentDetails[$key] = [
                        'quantity' => $quantity,
                        'subtotal' => $subtotal,
                    ];
                }

                $rawHpp = $roomTotal / $paidPax;
                $hppPerPax = $this->roundUp($rawHpp, $hppProfitRounding);

                $grossProfit = $this->roundUp(
                    $hppPerPax * ($marginPercent / 100),
                    $hppProfitRounding
                );

                $publishPrice = $this->roundUp(
                    $hppPerPax + $grossProfit,
                    $publishRounding
                );

                $roomSummary[$code] = [
                    'occupancy' => $occupancy,
                    'total_cost' => $roomTotal,
                    'paid_pax' => $paidPax,
                    'hpp_raw' => $rawHpp,
                    'hpp' => $hppPerPax,
                    'margin_percent' => $marginPercent,
                    'margin' => $grossProfit,
                    'publish_price' => $publishPrice,
                    'components' => $roomComponentDetails,
                ];
            }

            $submitToDirector = $data['action'] === 'submit_director';

            $nextProductStatus = $submitToDirector ? 'pending' : 'submitted';
            $nextHppStatus = $submitToDirector ? 'pending' : 'draft';

            $settings = [
                'foc_pax' => $foc,
                'paid_pax' => $paidPax,
                'duration_days' => $durationDays,
                'muthawwif_days' => $muthawwifDays,
                'tl_allowance' => $tlAllowance,
                'guide_allowance' => $guideAllowance,
                'tl_total' => $tlTotal,
                'guide_total' => $guideTotal,
                'gross_margin_percent' => $marginPercent,
                'hpp_profit_rounding' => $hppProfitRounding,
                'publish_rounding' => $publishRounding,
                'hotel_madinah' => $this->extractHotels(
                    $this->decodeArray($proposal->hotels),
                    'madinah'
                ),
                'hotel_makkah' => $this->extractHotels(
                    $this->decodeArray($proposal->hotels),
                    'makkah'
                ),
                'airline' => $proposal->airline,
            ];

            $breakdown = [
                'components' => $componentsMap,
                'room_summary' => $roomSummary,
                'settings' => $settings,
                'general' => [
                    'target_pax' => $pax,
                    'total_cost' => $totalCostIdr,
                    'kurs_sar' => $kursSar,
                    'kurs_usd' => $kursUsd,
                ],
            ];

            DB::transaction(function () use (
                $proposal,
                $componentsMap,
                $breakdown,
                $roomSummary,
                $totalCostIdr,
                $pax,
                $nightsMadinah,
                $nightsMakkah,
                $kursSar,
                $kursUsd,
                $tlCount,
                $tlFee,
                $guideCount,
                $guideFee,
                $marginPercent,
                $hppProfitRounding,
                $nextProductStatus,
                $nextHppStatus,
                $masterComponents
            ) {
                $latestHpp = DB::table('product_hpps')
                    ->where('product_id', $proposal->id)
                    ->orderByDesc('version')
                    ->first();

                $canUpdate = $latestHpp
                    && in_array($latestHpp->status, ['draft', 'revision'], true);

                $hppValues = [
                    'target_pax' => $pax,
                    'nights_madinah' => $nightsMadinah,
                    'nights_makkah' => $nightsMakkah,
                    'kurs_sar' => $kursSar,
                    'kurs_usd' => $kursUsd,
                    'tl_count' => $tlCount,
                    'tl_fee' => $tlFee,
                    'guide_count' => $guideCount,
                    'guide_fee' => $guideFee,
                    'target_margin' => $marginPercent,
                    'rounding_step' => $hppProfitRounding,
                    'hpp_total' => $totalCostIdr,
                    'estimated_hpp' => $roomSummary['QUAD']['hpp'],
                    'price_quinta' => $roomSummary['QUINTA']['publish_price'],
                    'price_quad' => $roomSummary['QUAD']['publish_price'],
                    'price_triple' => $roomSummary['TRIPLE']['publish_price'],
                    'price_double' => $roomSummary['DOUBLE']['publish_price'],
                    'hpp_breakdown' => json_encode($breakdown),
                    'status' => $nextHppStatus,
                    'updated_at' => now(),
                ];

                if ($canUpdate) {
                    $hppId = $latestHpp->id;

                    DB::table('product_hpps')
                        ->where('id', $hppId)
                        ->update($hppValues);
                } else {
                    $version = ((int) DB::table('product_hpps')
                        ->where('product_id', $proposal->id)
                        ->max('version')) + 1;

                    $hppId = DB::table('product_hpps')->insertGetId(
                        array_merge($hppValues, [
                            'product_id' => $proposal->id,
                            'version' => $version,
                            'created_by' => auth()->id(),
                            'created_at' => now(),
                        ])
                    );
                }

                DB::table('product_hpp_components')
                    ->where('product_hpp_id', $hppId)
                    ->delete();

                $componentRows = [];

                foreach ($componentsMap as $key => $component) {
                    $master = $masterComponents->get($key);

                    if (!$master) {
                        continue;
                    }

                    $componentRows[] = [
                        'product_hpp_id' => $hppId,
                        'master_hpp_id' => $master->id,
                        'component_code' => $key,
                        'component_name' => $master->name,
                        'quantity' => $component['quantity'],
                        'unit' => $component['basis'],
                        'rate' => $component['rate'],
                        'currency' => $component['currency'],
                        'exchange_rate' => $component['exchange_rate'],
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
                        'duration_days' => (int) ($breakdown['settings']['duration_days'] ?? $proposal->duration_days),
                        'departure_city' => request('departure_city', $proposal->departure_city),
                        'departure_date' => request('departure_date', $proposal->departure_date),
                        'price_quinta' => $roomSummary['QUINTA']['publish_price'],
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
        } catch (ValidationException $e) {
            throw $e;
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
        int $durationDays,
        int $muthawwifDays
    ): float {
        $key = strtolower($key);
        $basis = strtolower(trim($basis));

        return match ($key) {
            'hotel_madinah' => ceil($pax / 4) * $nightsMadinah,
            'hotel_makkah' => ceil($pax / 4) * $nightsMakkah,
            'muthowwif', 'muthawwif' => $muthawwifDays,
            default => match (true) {
                str_contains($basis, 'pax') => $pax,
                str_contains($basis, 'hari') => $durationDays,
                str_contains($basis, 'group') => 1,
                str_contains($basis, 'kamar') => ceil($pax / 4),
                default => 1,
            },
        };
    }

    private function getRoomComponentQuantity(
        string $key,
        string $basis,
        int $pax,
        int $occupancy,
        int $nightsMadinah,
        int $nightsMakkah,
        int $durationDays,
        int $muthawwifDays
    ): float {
        $key = strtolower($key);
        $basis = strtolower(trim($basis));
        $rooms = (int) ceil($pax / $occupancy);

        return match ($key) {
            'hotel_madinah' => $rooms * $nightsMadinah,
            'hotel_makkah' => $rooms * $nightsMakkah,
            'muthowwif', 'muthawwif' => $muthawwifDays,
            default => match (true) {
                str_contains($basis, 'pax') => $pax,
                str_contains($basis, 'hari') => $durationDays,
                str_contains($basis, 'group') => 1,
                str_contains($basis, 'kamar') => $rooms,
                default => 1,
            },
        };
    }

    private function roundUp(float $value, int $step): int
    {
        if ($step <= 0) {
            return (int) ceil($value);
        }

        return (int) (ceil($value / $step) * $step);
    }

    private function buildRoomTypes(
        Product $proposal,
        $hpp = null,
        array $breakdown = []
    ): array {
        $summary = $breakdown['room_summary'] ?? [];

        return collect(self::ROOM_TYPES)->map(function ($occupancy, $code) use (
            $summary,
            $proposal,
            $hpp
        ) {
            $fallbackPublish = match ($code) {
                'QUINTA' => $hpp->price_quinta ?? $proposal->price_quinta ?? 0,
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

    private function extractHotels(array $hotels, string $destination): string
    {
        $names = [];

        foreach ($hotels as $hotel) {
            if (is_string($hotel)) {
                $name = trim($hotel);
                $location = strtolower($name);
            } elseif (is_array($hotel)) {
                $name = trim((string) (
                    $hotel['nama_hotel']
                    ?? $hotel['name']
                    ?? $hotel['hotel_name']
                    ?? '-'
                ));

                $location = strtolower(implode(' ', array_filter([
                    $hotel['kota'] ?? null,
                    $hotel['nama_kota'] ?? null,
                    $hotel['city'] ?? null,
                    $hotel['lokasi'] ?? null,
                    $hotel['area'] ?? null,
                    $hotel['wilayah'] ?? null,
                    $hotel['tipe'] ?? null,
                    $hotel['jenis'] ?? null,
                    $name,
                ])));
            } else {
                continue;
            }

            if ($name !== '' && str_contains($location, strtolower($destination))) {
                $names[] = $name;
            }
        }

        return implode(', ', array_unique($names));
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
}
