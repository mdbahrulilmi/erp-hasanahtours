<?php

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
}
