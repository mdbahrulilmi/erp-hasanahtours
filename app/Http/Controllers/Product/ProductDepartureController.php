<?php

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ProductDepartureController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'date'  => ['nullable', 'date_format:Y-m-d'],
        ]);

        // Hanya paket published yang berangkat hari ini atau setelahnya
        $upcoming = Product::query()
            ->where('status', 'approved')
            ->where('is_catalog_published', true)
            ->whereDate('departure_date', '>=', today());

        $nearest = (clone $upcoming)->orderBy('departure_date')->first();
        $nearestDate = $nearest ? Carbon::parse($nearest->departure_date) : null;

        $nearestProducts = $nearestDate
            ? (clone $upcoming)->whereDate('departure_date', $nearestDate)->orderBy('title')->get()
            : collect();

        $selectedDate = $request->filled('date')
            ? Carbon::createFromFormat('!Y-m-d', $request->date)
            : null;

        // Bulan kalender: tanggal dipilih > bulan dipilih > keberangkatan terdekat
        $month = match (true) {
            $selectedDate !== null    => $selectedDate->copy(),
            $request->filled('month') => Carbon::createFromFormat('!Y-m', $request->month),
            default                   => ($nearestDate ?? today())->copy(),
        };
        $month->startOfMonth();

        $inMonth = fn ($q) => $q
            ->whereYear('departure_date', $month->year)
            ->whereMonth('departure_date', $month->month);

        // ['2027-01-12' => 3, ...]
        $calendarCounts = $inMonth(clone $upcoming)
            ->pluck('departure_date')
            ->countBy(fn ($date) => Carbon::parse($date)->toDateString());

        $list = clone $upcoming;

        if ($selectedDate) {
            $list->whereDate('departure_date', $selectedDate);
        } elseif ($request->filled('month')) {
            $inMonth($list);
        }

        $products = $list
            ->orderBy('departure_date')
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

        $within30Days = (clone $upcoming)
            ->whereDate('departure_date', '<=', today()->addDays(30))
            ->count();

        return view('products.departures.index', compact(
            'products',
            'nearestDate',
            'nearestProducts',
            'month',
            'selectedDate',
            'calendarCounts',
            'within30Days'
        ));
    }
}
