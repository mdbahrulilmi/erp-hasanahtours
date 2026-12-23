<?php

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductCatalogController extends Controller
{
    public function index(Request $request)
    {
        $baseQuery = Product::query()
            ->where('status', 'approved')
            ->where('is_catalog_published', true);

        $query = clone $baseQuery;

        if ($request->filled('q')) {
            $search = trim($request->q);

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('departure_city', 'like', "%{$search}%")
                    ->orWhere('arrival_city', 'like', "%{$search}%");
            });
        }

        if ($request->filled('package_type_id')) {
            $query->where('category', $request->package_type_id);
        }

        if ($request->filled('departure_month')) {
            $query->whereMonth('departure_date', $request->departure_month);
        }

        $products = $query
            ->orderByRaw('departure_date IS NULL')
            ->orderBy('departure_date')
            ->paginate(12)
            ->withQueryString();

        $packageTypes = DB::table('master_package_types')
            ->orderBy('name')
            ->get();

        $totalPackages = (clone $baseQuery)->count();

        $activePackages = (clone $baseQuery)
            ->where(function ($q) {
                $q->whereNull('departure_date')
                    ->orWhereDate('departure_date', '>=', today());
            })
            ->count();

        $finishedPackages = (clone $baseQuery)
            ->whereNotNull('departure_date')
            ->whereDate('departure_date', '<', today())
            ->count();

        return view('products.catalog.index', compact(
            'products',
            'packageTypes',
            'totalPackages',
            'activePackages',
            'finishedPackages'
        ));
    }

    public function show(Product $product)
    {
        abort_unless(
            $product->status === 'approved' && $product->is_catalog_published,
            404
        );

        $prices = collect([
            'QUINTA' => $product->price_quinta,
            'QUAD' => $product->price_quad,
            'TRIPLE' => $product->price_triple,
            'DOUBLE' => $product->price_double,
        ])->filter(fn ($price) => $price !== null && $price > 0);

        return view('products.catalog.show', compact(
            'product',
            'prices'
        ));
    }
}
