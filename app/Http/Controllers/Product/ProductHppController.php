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

        $counts = ['all' => (clone $countsQuery)->count()];

        foreach ($statuses as $status) {
            $counts[$status] = (clone $countsQuery)
                ->where('status', $status)
                ->count();
        }

        $proposals = $query->latest()->paginate(15)->withQueryString();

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

        $savedRows = $hpp
            ? DB::table('product_hpp_components')
                ->where('product_hpp_id', $hpp->id)
                ->get()
                ->keyBy('component_code')
            : collect();

        $hotels = $this->decodeArray($proposal->hotels);
        $hotelMadinah = $this->extractHotels($hotels, 'madinah');
        $hotelMakkah = $this->extractHotels($hotels, 'makkah');

        $masterComponents = DB::table('master_hpp')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $components = $masterComponents->map(function ($master) use (
            $proposal,
            $savedComponents,
            $savedRows,
            $hotelMadinah,
            $hotelMakkah,
            $hpp
        ) {
            $code = $master->code;
            $saved = $savedComponents[$code] ?? [];
            $savedRow = $savedRows->get($code);

            $currencies = $this->decodeArray($master->allowed_currencies);

            if (!$currencies) {
                $currencies = ['IDR', 'SAR', 'USD'];
            }

            $defaultCurrency = in_array('IDR', $currencies, true)
                ? 'IDR'
                : ($currencies[0] ?? 'IDR');

            if ($hpp) {
                $active = (bool) (
                    $savedRow->is_active
                    ?? $saved['active']
                    ?? false
                );
            } else {
                $active = $this->hasProductSource(
                    $code,
                    $proposal,
                    $hotelMadinah,
                    $hotelMakkah
                );
            }

            $description = match (strtolower($code)) {
                'tiket_pesawat' => $proposal->airline
                    ? 'Maskapai: '.$proposal->airline
                    : null,
                'hotel_madinah' => $hotelMadinah
                    ? 'Hotel: '.$hotelMadinah
                    : null,
                'hotel_makkah' => $hotelMakkah
                    ? 'Hotel: '.$hotelMakkah
                    : null,
                default => $master->description,
            };

            return [
                'key' => $code,
                'label' => $master->name,
                'category' => $master->category,
                'unit' => $master->unit,
                'basis' => $master->calculation_basis,
                'description' => $description,
                'currencies' => $currencies,
                'currency' => $savedRow->currency
                    ?? $saved['currency']
                    ?? $defaultCurrency,
                'active' => $active,
                'rate' => (float) (
                    $savedRow->rate
                    ?? $saved['rate']
                    ?? 0
                ),
            ];
        })->values()->all();

        $settings = $breakdown['settings'] ?? [];
        $roomTypes = $this->buildRoomTypes($proposal, $hpp, $breakdown);

        return view('products.hpp.form', compact(
            'proposal',
            'components',
            'roomTypes',
            'hpp',
            'breakdown',
            'settings',
            'hotelMadinah',
            'hotelMakkah'
        ));
    }

    private function hasProductSource(
        string $code,
        Product $proposal,
        string $hotelMadinah,
        string $hotelMakkah
    ): bool {
        return match (strtolower($code)) {
            'tiket_pesawat' => filled($proposal->airline),
            'hotel_madinah' => filled($hotelMadinah),
            'hotel_makkah' => filled($hotelMakkah),
            default => false,
        };
    }

    public function update(Request $request, Product $proposal)
    {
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
                'components.*.currency' => ['required', 'string', 'in:IDR,SAR,USD'],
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

            foreach ($data['components'] as $row) {
                $key = $row['key'];
                $master = $masterComponents->get($key);

                if (!$master) {
                    throw ValidationException::withMessages([
                        'components' => "Komponen {$key} tidak ditemukan atau sudah tidak aktif.",
                    ]);
                }

                $allowedCurrencies = $this->decodeArray($master->allowed_currencies);

                if ($allowedCurrencies && !in_array($row['currency'], $allowedCurrencies, true)) {
                    throw ValidationException::withMessages([
                        'components' => "Mata uang {$row['currency']} tidak diizinkan untuk {$master->name}.",
                    ]);
                }

                $active = filter_var(
                    $row['active'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                );

                $currency = $row['currency'];
                $rate = (float) ($row['rate'] ?? 0);

                $exchangeRate = match ($currency) {
                    'SAR' => $kursSar,
                    'USD' => $kursUsd,
                    default => 1,
                };

                $quantity = $this->getComponentQuantity(
                    $master->calculation_basis,
                    $pax,
                    self::ROOM_TYPES['QUAD'],
                    $nightsMadinah,
                    $nightsMakkah,
                    $durationDays,
                    $muthawwifDays,
                    $key
                );

                $subtotal = $active
                    ? $rate * $exchangeRate * $quantity
                    : 0;

                $componentsMap[$key] = [
                    'active' => $active,
                    'name' => $master->name,
                    'category' => $master->category,
                    'unit' => $master->unit,
                    'basis' => $master->calculation_basis,
                    'currency' => $currency,
                    'rate' => $rate,
                    'exchange_rate' => $exchangeRate,
                    'rate_idr' => $rate * $exchangeRate,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];
            }

            $tlCount = (int) ($data['tl_count'] ?? 0);
            $tlFee = (float) ($data['tl_fee'] ?? 0);
            $tlAllowance = (float) ($data['tl_allowance'] ?? 0);

            $guideCount = (int) ($data['guide_count'] ?? 0);
            $guideFee = (float) ($data['guide_fee'] ?? 0);
            $guideAllowance = (float) ($data['guide_allowance'] ?? 0);

            $tlTotal = $tlCount * ($tlFee + $tlAllowance);
            $guideTotal = $guideCount * ($guideFee + $guideAllowance);

            $roomSummary = [];

            foreach (self::ROOM_TYPES as $code => $occupancy) {
                $roomTotal = $tlTotal + $guideTotal;
                $roomComponentDetails = [];

                foreach ($componentsMap as $key => $component) {
                    if (!$component['active']) {
                        continue;
                    }

                    $quantity = $this->getComponentQuantity(
                        $component['basis'],
                        $pax,
                        $occupancy,
                        $nightsMadinah,
                        $nightsMakkah,
                        $durationDays,
                        $muthawwifDays,
                        $key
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
                    $hppPerPax * ($marginPercent / (100 - $marginPercent)),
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

            $totalCostIdr = $roomSummary['QUAD']['total_cost'];

            $submitToDirector = $data['action'] === 'submit_director';
            $nextProductStatus = $submitToDirector ? 'pending' : 'submitted';
            $nextHppStatus = $submitToDirector ? 'pending' : 'draft';

            $hotels = $this->decodeArray($proposal->hotels);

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
                'hotel_madinah' => $this->extractHotels($hotels, 'madinah'),
                'hotel_makkah' => $this->extractHotels($hotels, 'makkah'),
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

            $departureCity = $data['departure_city'] ?? $proposal->departure_city;
            $departureDate = $data['departure_date'] ?? $proposal->departure_date;

            DB::transaction(function () use (
                $proposal,
                $componentsMap,
                $breakdown,
                $roomSummary,
                $totalCostIdr,
                $pax,
                $foc,
                $nightsMadinah,
                $nightsMakkah,
                $muthawwifDays,
                $kursSar,
                $kursUsd,
                $tlCount,
                $tlFee,
                $tlAllowance,
                $guideCount,
                $guideFee,
                $guideAllowance,
                $marginPercent,
                $hppProfitRounding,
                $publishRounding,
                $nextProductStatus,
                $nextHppStatus,
                $departureCity,
                $departureDate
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
                    'muthawwif_days' => $muthawwifDays,
                    'foc_pax' => $foc,
                    'hotel_madinah' => $breakdown['settings']['hotel_madinah'],
                    'hotel_makkah' => $breakdown['settings']['hotel_makkah'],
                    'airline' => $breakdown['settings']['airline'],
                    'kurs_sar' => $kursSar,
                    'kurs_usd' => $kursUsd,
                    'tl_count' => $tlCount,
                    'tl_fee' => $tlFee,
                    'tl_allowance' => $tlAllowance,
                    'guide_count' => $guideCount,
                    'guide_fee' => $guideFee,
                    'guide_allowance' => $guideAllowance,
                    'gross_margin_percent' => $marginPercent,
                    'hpp_profit_rounding' => $hppProfitRounding,
                    'publish_rounding' => $publishRounding,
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
                    $componentRows[] = [
                        'product_hpp_id' => $hppId,
                        'master_hpp_id' => DB::table('master_hpp')
                            ->where('code', $key)
                            ->value('id'),
                        'component_code' => $key,
                        'component_name' => $component['name'],
                        'category' => $component['category'],
                        'is_active' => $component['active'],
                        'quantity' => $component['quantity'],
                        'unit' => $component['unit'],
                        'rate' => $component['rate'],
                        'currency' => $component['currency'],
                        'exchange_rate' => $component['exchange_rate'],
                        'rate_idr' => $component['rate_idr'],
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
                        'duration_days' => $breakdown['settings']['duration_days'],
                        'departure_city' => $departureCity,
                        'departure_date' => $departureDate,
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
        string $basis,
        int $pax,
        int $occupancy,
        int $nightsMadinah,
        int $nightsMakkah,
        int $durationDays,
        int $muthawwifDays,
        ?string $componentKey = null
    ): float {
        $basis = strtolower(trim($basis));
        $normalizedKey = preg_replace(
            '/[^a-z0-9]/',
            '',
            strtolower((string) $componentKey)
        );

        $rooms = (int) ceil($pax / max(1, $occupancy));

        $isHotel = str_contains($normalizedKey, 'hotel')
            || str_contains($normalizedKey, 'akomodasi')
            || str_contains($normalizedKey, 'penginapan');

        $isMadinah = str_contains($normalizedKey, 'madinah')
            || str_contains($normalizedKey, 'medina');

        $isMakkah = str_contains($normalizedKey, 'makkah')
            || str_contains($normalizedKey, 'mekah')
            || str_contains($normalizedKey, 'mecca');

        if ($isHotel && $isMadinah) {
            return $rooms * $nightsMadinah;
        }

        if ($isHotel && $isMakkah) {
            return $rooms * $nightsMakkah;
        }

        return match ($basis) {
            'pax', 'jamaah', 'orang' => $pax,
            'group', 'grup', 'paket' => 1,
            'room', 'kamar' => $rooms,
            'room_night', 'kamar_malam' => $rooms * ($nightsMadinah + $nightsMakkah),
            'room_night_madinah', 'kamar_malam_madinah' => $rooms * $nightsMadinah,
            'room_night_makkah', 'kamar_malam_makkah' => $rooms * $nightsMakkah,
            'night_madinah', 'malam_madinah' => $nightsMadinah,
            'night_makkah', 'malam_makkah' => $nightsMakkah,
            'muthawwif_day', 'hari_muthawwif' => $muthawwifDays,
            'day', 'hari', 'duration_day' => $durationDays,
            default => 1,
        };
    }

    private function roundUp(float $value, int $step): int
    {
        return $step > 0
            ? (int) (ceil($value / $step) * $step)
            : (int) ceil($value);
    }

    private function buildRoomTypes(
        Product $proposal,
        $hpp = null,
        array $breakdown = []
    ): array {
        $summary = $breakdown['room_summary'] ?? [];

        if (!is_array($summary)) {
            $summary = [];
        }

        return collect(self::ROOM_TYPES)
            ->map(function ($occupancy, $code) use ($summary, $proposal, $hpp) {
                $room = $summary[$code] ?? [];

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
                    'hpp' => (float) ($room['hpp'] ?? 0),
                    'margin' => (float) ($room['margin'] ?? 0),
                    'margin_percent' => (float) (
                        $room['margin_percent']
                        ?? ($hpp->gross_margin_percent ?? 0)
                    ),
                    'publish_price' => (float) (
                        $room['publish_price']
                        ?? $fallbackPublish
                    ),
                    'total_cost' => (float) ($room['total_cost'] ?? 0),
                    'paid_pax' => (int) ($room['paid_pax'] ?? 0),
                    'hpp_raw' => (float) ($room['hpp_raw'] ?? 0),
                    'components' => $room['components'] ?? [],
                ];
            })
            ->values()
            ->all();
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
                    ?? ''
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

    public function templates(Product $proposal)
    {
        $templates = DB::table('product_hpps as h')
            ->join('products as p', 'p.id', '=', 'h.product_id')
            ->where('h.product_id', '!=', $proposal->id)
            ->whereNotNull('h.hpp_breakdown')
            ->whereRaw('h.version = (
                SELECT MAX(latest.version)
                FROM product_hpps as latest
                WHERE latest.product_id = h.product_id
            )')
            ->orderByDesc('h.updated_at')
            ->limit(5)
            ->select([
                'h.id',
                'h.product_id',
                'h.version',
                'h.package_code',
                'h.package_name',
                'h.status',
                'h.updated_at',
                'p.code as product_code',
                'p.title as product_title',
            ])
            ->get();

        return response()->json([
            'data' => $templates,
        ]);
    }

    public function loadTemplate(Product $proposal, int $hppId)
    {
        $source = DB::table('product_hpps')
            ->where('id', $hppId)
            ->where('product_id', '!=', $proposal->id)
            ->whereNotNull('hpp_breakdown')
            ->first();

        abort_if(!$source, 404, 'HPP tersimpan tidak ditemukan.');

        $breakdown = $this->decodeArray($source->hpp_breakdown);
        $savedBreakdownComponents = $breakdown['components'] ?? [];

        $componentRows = DB::table('product_hpp_components')
            ->where('product_hpp_id', $source->id)
            ->get();

        $components = [];

        foreach ($componentRows as $component) {
            $key = $component->component_code
                ?: $component->component_name;

            $components[$key] = [
                'active' => (bool) $component->is_active,
                'currency' => $component->currency,
                'rate' => (float) $component->rate,
            ];
        }

        if (empty($components)) {
            foreach ($savedBreakdownComponents as $key => $component) {
                $components[$key] = [
                    'active' => (bool) ($component['active'] ?? false),
                    'currency' => $component['currency'] ?? 'IDR',
                    'rate' => (float) ($component['rate'] ?? 0),
                ];
            }
        }

        $savedSettings = $breakdown['settings'] ?? [];

        return response()->json([
            'data' => [
                'source' => [
                    'package_code' => $source->package_code,
                    'package_name' => $source->package_name,
                    'version' => $source->version,
                ],
                'settings' => [
                    'foc_pax' => $source->foc_pax,
                    'kurs_usd' => $source->kurs_usd,
                    'kurs_sar' => $source->kurs_sar,
                    'nights_madinah' => $source->nights_madinah,
                    'nights_makkah' => $source->nights_makkah,
                    'muthawwif_days' => $source->muthawwif_days,
                    'tl_count' => $source->tl_count,
                    'tl_fee' => $source->tl_fee,
                    'tl_allowance' => $source->tl_allowance,
                    'guide_count' => $source->guide_count,
                    'guide_fee' => $source->guide_fee,
                    'guide_allowance' => $source->guide_allowance,
                    'gross_margin_percent' => $source->gross_margin_percent,
                    'hpp_profit_rounding' => $source->hpp_profit_rounding,
                    'publish_rounding' => $source->publish_rounding,
                    'extra' => $savedSettings,
                ],
                'components' => $components,
            ],
        ]);
    }
}
