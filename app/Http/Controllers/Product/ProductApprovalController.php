<?php

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ProductApprovalController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query()
            ->where('products.status', 'pending');

        if ($request->filled('q')) {
            $search = $request->input('q');

            $query->where(function ($sub) use ($search) {
                $sub->where('products.code', 'like', "%{$search}%")
                    ->orWhere('products.title', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('products.category', $request->input('category'));
        }

        $proposals = $query
            ->latest('products.created_at')
            ->paginate(15)
            ->withQueryString();

        $productIds = $proposals->pluck('id');

        $hppList = DB::table('product_hpps')
            ->whereIn('product_id', $productIds)
            ->where('status', 'pending')
            ->orderByDesc('version')
            ->get()
            ->groupBy('product_id');

        $proposals->getCollection()->transform(function ($product) use ($hppList) {
            $product->hpp = $hppList->get($product->id)?->first();

            return $product;
        });

        $summary = [
            'pending' => Product::where('status', 'pending')->count(),
            'approved' => Product::where('status', 'approved')->count(),
            'revision' => Product::where('status', 'revision')->count(),
        ];

        $categories = Product::where('status', 'pending')
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('products.approvals.index', compact(
            'proposals',
            'summary',
            'categories'
        ));
    }

    public function show(Product $product)
    {
        abort_unless($product->status === 'pending', 404);

        $hpp = DB::table('product_hpps')
            ->where('product_id', $product->id)
            ->where('status', 'pending')
            ->orderByDesc('version')
            ->first();

        abort_unless($hpp, 404);

        $components = DB::table('product_hpp_components')
            ->where('product_hpp_id', $hpp->id)
            ->orderBy('id')
            ->get();

        $breakdown = $this->decodeArray($hpp->hpp_breakdown);
        $componentSettings = $breakdown['components'] ?? [];
        $roomSummary = $breakdown['room_summary'] ?? [];

        $components = $components->map(function ($component) use ($componentSettings) {
            $setting = $componentSettings[$component->component_code] ?? [];
            $component->active = (bool) ($setting['active'] ?? $component->is_active ?? true);
            return $component;
        });

        $pax = (int) ($hpp->target_pax ?? 0);
        $foc = (int) ($hpp->foc_pax ?? 0);
        $paidPax = $pax - $foc;

        $marginPercent = (float) ($hpp->gross_margin_percent ?? 0);
        $hppStep = (int) ($hpp->hpp_profit_rounding ?? 1);
        $publishStep = (int) ($hpp->publish_rounding ?? 1);

        $totalCostQuad = (float) ($hpp->hpp_total ?? 0);

        $roomTypes = [
            'QUINTA' => [
                'label' => 'Quinta',
                'occupancy' => 5,
                'price' => (float) ($hpp->price_quinta ?? 0),
            ],
            'QUAD' => [
                'label' => 'Quad',
                'occupancy' => 4,
                'price' => (float) ($hpp->price_quad ?? 0),
            ],
            'TRIPLE' => [
                'label' => 'Triple',
                'occupancy' => 3,
                'price' => (float) ($hpp->price_triple ?? 0),
            ],
            'DOUBLE' => [
                'label' => 'Double',
                'occupancy' => 2,
                'price' => (float) ($hpp->price_double ?? 0),
            ],
        ];

        foreach ($roomTypes as $code => &$room) {
            $saved = $roomSummary[$code] ?? [];

            $roomHpp = (float) ($saved['hpp'] ?? 0);
            $roomMargin = (float) ($saved['margin'] ?? 0);
            $roomPrice = (float) ($saved['publish_price'] ?? $room['price']);

            if ($roomHpp <= 0 && $paidPax > 0) {
                $totalCost = 0;

                foreach ($components as $component) {
                    if (!$component->active) {
                        continue;
                    }

                    $componentData = $componentSettings[$component->component_code] ?? [];

                    $basis = strtolower(trim((string) (
                        $componentData['basis'] ?? ''
                    )));

                    $key = strtolower((string) $component->component_code);

                    $quantity = $this->getApprovalComponentQuantity(
                        $basis,
                        $key,
                        $pax,
                        $room['occupancy'],
                        (int) ($hpp->nights_madinah ?? 0),
                        (int) ($hpp->nights_makkah ?? 0),
                        (int) ($breakdown['settings']['duration_days'] ?? $product->duration_days ?? 1),
                        (int) ($hpp->muthawwif_days ?? 0)
                    );

                    $totalCost += (float) $component->rate_idr * $quantity;
                }

                $totalCost += (float) ($breakdown['settings']['tl_total'] ?? 0);
                $totalCost += (float) ($breakdown['settings']['guide_total'] ?? 0);

                $rawHpp = $totalCost / $paidPax;

                $roomHpp = $hppStep > 0
                    ? (int) (ceil($rawHpp / $hppStep) * $hppStep)
                    : (int) ceil($rawHpp);

                $roomMargin = $marginPercent > 0 && $marginPercent < 100
                    ? ($hppStep > 0
                        ? (int) (ceil(($roomHpp * ($marginPercent / (100 - $marginPercent))) / $hppStep) * $hppStep)
                        : (int) ceil($roomHpp * ($marginPercent / (100 - $marginPercent))))
                    : 0;

                if ($roomPrice <= 0) {
                    $rawPrice = $roomHpp + $roomMargin;

                    $roomPrice = $publishStep > 0
                        ? (int) (ceil($rawPrice / $publishStep) * $publishStep)
                        : (int) ceil($rawPrice);
                }
            }

            $room['hpp'] = $roomHpp;
            $room['margin'] = $roomMargin;
            $room['publish_price'] = $roomPrice;
            $room['price'] = $roomPrice;
        }

        unset($room);

        $hotels = $this->decodeArray($product->hotels);

        return view('products.approvals.show', compact(
            'product',
            'hpp',
            'components',
            'roomTypes',
            'hotels'
        ));
    }

    private function getApprovalComponentQuantity(
        string $basis,
        string $key,
        int $pax,
        int $occupancy,
        int $nightsMadinah,
        int $nightsMakkah,
        int $durationDays,
        int $muthawwifDays
    ): float {
        $rooms = (int) ceil($pax / max(1, $occupancy));

        $isHotel = str_contains($key, 'hotel')
            || str_contains($key, 'akomodasi')
            || str_contains($key, 'penginapan');

        if ($isHotel && (str_contains($key, 'madinah') || str_contains($key, 'medina'))) {
            return $rooms * $nightsMadinah;
        }

        if ($isHotel && (str_contains($key, 'makkah') || str_contains($key, 'mekah') || str_contains($key, 'mecca'))) {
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

    public function approve(Request $request, Product $product)
    {
        $validated = $request->validate([
            'approval_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($product, $validated) {
            $product = Product::query()
                ->whereKey($product->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($product->status === 'pending', 422, 'Paket sudah diproses atau tidak lagi menunggu approval.');

            $hpp = DB::table('product_hpps')
                ->where('product_id', $product->id)
                ->where('status', 'pending')
                ->orderByDesc('version')
                ->lockForUpdate()
                ->first();

            abort_unless($hpp, 422, 'Data HPP pending tidak ditemukan.');

            $now = now();

            DB::table('product_hpps')
                ->where('id', $hpp->id)
                ->update([
                    'status' => 'approved',
                    'updated_at' => $now,
                ]);

            $product->update([
                'price_quinta' => $hpp->price_quinta,
                'price_quad' => $hpp->price_quad,
                'price_triple' => $hpp->price_triple,
                'price_double' => $hpp->price_double,

                'status' => 'approved',
                'is_catalog_published' => true,

                'approval_notes' => $validated['approval_notes'] ?? null,
                'approved_by' => Auth::id(),
                'approved_at' => $now,
            ]);
        });

        return redirect()
            ->route('products.approvals.index')
            ->with('success', 'Paket berhasil di-approve dan dipublikasikan ke Catalog.');
    }

    public function revision(Request $request, Product $product)
    {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        DB::transaction(function () use ($product, $validated) {
            $product = Product::query()
                ->whereKey($product->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $product->status === 'pending',
                422,
                'Paket sudah diproses atau tidak lagi menunggu approval.'
            );

            $hpp = DB::table('product_hpps')
                ->where('product_id', $product->id)
                ->where('status', 'pending')
                ->orderByDesc('version')
                ->lockForUpdate()
                ->first();

            abort_unless($hpp, 422, 'Data HPP pending tidak ditemukan.');

            $now = now();

            DB::table('product_hpps')
                ->where('id', $hpp->id)
                ->update([
                    'status' => 'revision',
                    'approval_notes' => $validated['notes'],
                    'approved_by' => null,
                    'approved_at' => null,
                    'updated_at' => $now,
                ]);

            $product->update([
                'status' => 'revision',
                'approval_notes' => $validated['notes'],
                'approved_by' => null,
                'approved_at' => null,
            ]);
        });

        return redirect()
            ->route('products.approvals.index')
            ->with('success', 'Pengajuan HPP berhasil dikembalikan untuk revisi.');
    }

    public function reject(Request $request, Product $product)
    {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        DB::transaction(function () use ($product, $validated) {
            $product = Product::query()
                ->whereKey($product->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $product->status === 'pending',
                422,
                'Paket sudah diproses atau tidak lagi menunggu approval.'
            );

            $hpp = DB::table('product_hpps')
                ->where('product_id', $product->id)
                ->where('status', 'pending')
                ->orderByDesc('version')
                ->lockForUpdate()
                ->first();

            abort_unless($hpp, 422, 'Data HPP pending tidak ditemukan.');

            $now = now();

            DB::table('product_hpps')
                ->where('id', $hpp->id)
                ->update([
                    'status' => 'rejected',
                    'approval_notes' => $validated['notes'],
                    'updated_at' => $now,
                ]);

            $product->update([
                'status' => 'rejected',
                'approval_notes' => $validated['notes'],
                'is_catalog_published' => false,
            ]);
        });

        return redirect()
            ->route('products.approvals.index')
            ->with('success', 'Pengajuan HPP berhasil ditolak.');
    }
}
