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

            $component->active = (bool) ($setting['active'] ?? true);

            return $component;
        });

        $roomTypes = [
            'QUNTA' => [
                'label' => 'Quinta',
                'occupancy' => 5,
                'price' => $hpp->price_quinta,
            ],
            'QUAD' => [
                'label' => 'Quad',
                'occupancy' => 4,
                'price' => $hpp->price_quad,
            ],
            'TRIPLE' => [
                'label' => 'Triple',
                'occupancy' => 3,
                'price' => $hpp->price_triple,
            ],
            'DOUBLE' => [
                'label' => 'Double',
                'occupancy' => 2,
                'price' => $hpp->price_double,
            ],
        ];

        foreach ($roomTypes as $code => &$room) {
            $room['hpp'] = $roomSummary[$code]['hpp'] ?? 0;
            $room['margin'] = $roomSummary[$code]['margin'] ?? 0;
            $room['publish_price'] = $roomSummary[$code]['publish_price'] ?? $room['price'];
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
