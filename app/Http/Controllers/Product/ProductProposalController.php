<?php

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use JsonException;

class ProductProposalController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->string('status')->toString();
        $channel = $request->string('channel')->toString();
        $search = trim($request->string('q')->toString());

        $query = DB::table('products')->orderByDesc('id');

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('airline', 'like', "%{$search}%");
            });
        }

        $products = $query->paginate(12)->withQueryString();

        $products->getCollection()->transform(function ($row) {
            $row->published_decoded = $this->decodeJson($row->published);
            $row->hotels_decoded = $this->decodeJson($row->hotels);
            $row->hpp_breakdown_decoded = $this->decodeJson($row->hpp_breakdown);
            $row->available_slot = max(0, (int) $row->quota - (int) $row->filled_slot);

            return $row;
        });

        $counts = [
            'all' => DB::table('products')->count(),
            'draft' => DB::table('products')->where('status', 'draft')->count(),
            'diajukan' => DB::table('products')->where('status', 'diajukan')->count(),
            'menunggu_approval' => DB::table('products')->where('status', 'menunggu_approval')->count(),
            'direvisi' => DB::table('products')->where('status', 'direvisi')->count(),
            'disetujui' => DB::table('products')->where('status', 'disetujui')->count(),
        ];

        return view('products.proposals.index', compact(
            'products',
            'counts',
            'status',
            'channel',
            'search'
        ));
    }

    public function create()
    {
        $airlines = DB::table('master_airlines')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $departures = DB::table('master_departures')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $destinations = DB::table('master_destinations')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $cities = DB::table('master_cities')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $countries = DB::table('master_countries')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $hotels = DB::table('master_hotels')
            ->join('master_cities', 'master_hotels.city_id', '=', 'master_cities.id')
            ->where('master_hotels.is_active', true)
            ->where('master_cities.is_active', true)
            ->orderBy('master_hotels.name')
            ->get([
                'master_hotels.id',
                'master_hotels.name',
                'master_hotels.city_id',
                'master_cities.name as city_name',
                'master_hotels.distance',
                'master_hotels.star',
                'master_hotels.address',
                'master_hotels.latitude',
                'master_hotels.longitude',
            ]);

        $hotelsMakkah = $hotels->filter(fn ($hotel) => strtolower($hotel->city_name) === 'makkah')->values();
        $hotelsMadinah = $hotels->filter(fn ($hotel) => strtolower($hotel->city_name) === 'madinah')->values();
        $hotelsJeddah = $hotels->filter(fn ($hotel) => strtolower($hotel->city_name) === 'jeddah')->values();

        $packageTypes = DB::table('master_package_types')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        $categories = $packageTypes->pluck('name')->unique()->values()->all();

        $product = null;
        $isEdit = false;

        return view('products.proposals.form', compact(
            'airlines',
            'departures',
            'destinations',
            'cities',
            'countries',
            'hotels',
            'hotelsMakkah',
            'hotelsMadinah',
            'hotelsJeddah',
            'packageTypes',
            'categories',
            'product',
            'isEdit'
        ));
    }

    public function store(Request $request)
    {
        $data = $this->validatedPayload($request);

        $imagePath = $request->file('image')?->store('products/images', 'public');
        $itineraryPath = $request->file('itinerary')?->store('products/itineraries', 'public');

        try {
            $code = DB::transaction(function () use ($request, $data, $imagePath, $itineraryPath) {
                $now = now();
                $code = $this->generateCode();

                DB::table('products')->insert([
                    'code' => $code,
                    'title' => $data['title'],
                    'category' => $data['category'],
                    'duration_days' => $data['duration_days'],
                    'departure_date' => $data['departure_date'] ?? null,
                    'airline' => $data['airline'] ?? null,
                    'departure_city' => $data['departure_city'] ?? null,
                    'arrival_city' => $data['arrival_city'] ?? null,
                    'flight_code' => $data['flight_code'] ?? null,
                    'quota' => $data['quota'],
                    'filled_slot' => min($data['quota'], $data['filled_slot'] ?? 0),
                    'hotels' => $this->encodeJson($this->normalizeJsonArray($request->input('hotels'))),
                    'hpp_breakdown' => $this->encodeJson($this->normalizeJsonArray($request->input('hpp_breakdown'))),
                    'image_url' => $imagePath ? Storage::disk('public')->url($imagePath) : null,
                    'itinerary_url' => $itineraryPath ? Storage::disk('public')->url($itineraryPath) : null,
                    'status' => 'draft',
                    'is_catalog_published' => false,
                    'notes' => $data['notes'] ?? null,
                    'created_by' => $request->user()?->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                return $code;
            });
        } catch (\Throwable $e) {
            if ($imagePath) Storage::disk('public')->delete($imagePath);
            if ($itineraryPath) Storage::disk('public')->delete($itineraryPath);

            throw $e;
        }

        return redirect()
            ->route('products.proposals.index')
            ->with('success', "Pengajuan produk {$code} berhasil disimpan sebagai draft.");
    }

    public function edit(int $id)
    {
        $product = DB::table('products')->where('id', $id)->first();

        abort_unless($product, 404);

        if ($product->status === 'disetujui') {
            return redirect()
                ->route('products.proposals.index')
                ->withErrors(['product' => 'Produk yang sudah disetujui tidak bisa diedit.']);
        }

        $product->published_decoded = $this->decodeJson($product->published);
        $product->hotels_decoded = $this->decodeJson($product->hotels);
        $product->hpp_breakdown_decoded = $this->decodeJson($product->hpp_breakdown);

        $airlines = DB::table('master_airlines')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $departures = DB::table('master_departures')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $destinations = DB::table('master_destinations')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $cities = DB::table('master_cities')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $countries = DB::table('master_countries')->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $hotels = DB::table('master_hotels')
            ->join('master_cities', 'master_hotels.city_id', '=', 'master_cities.id')
            ->where('master_hotels.is_active', true)
            ->where('master_cities.is_active', true)
            ->orderBy('master_hotels.name')
            ->get([
                'master_hotels.id',
                'master_hotels.name',
                'master_hotels.city_id',
                'master_cities.name as city_name',
                'master_hotels.distance',
                'master_hotels.star',
                'master_hotels.address',
                'master_hotels.latitude',
                'master_hotels.longitude',
            ]);

        $hotelsMakkah = $hotels->filter(fn ($hotel) => strtolower($hotel->city_name) === 'makkah')->values();
        $hotelsMadinah = $hotels->filter(fn ($hotel) => strtolower($hotel->city_name) === 'madinah')->values();
        $hotelsJeddah = $hotels->filter(fn ($hotel) => strtolower($hotel->city_name) === 'jeddah')->values();

        $packageTypes = DB::table('master_package_types')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'type']);
        $categories = $packageTypes->pluck('name')->unique()->values()->all();

        $isEdit = true;

        return view('products.proposals.form', compact(
            'airlines',
            'departures',
            'destinations',
            'cities',
            'countries',
            'hotels',
            'hotelsMakkah',
            'hotelsMadinah',
            'hotelsJeddah',
            'packageTypes',
            'categories',
            'product',
            'isEdit'
        ));
    }

    public function update(Request $request, int $id)
    {
        $row = DB::table('products')->where('id', $id)->first();

        abort_unless($row, 404);

        if ($row->status === 'disetujui') {
            return back()->withErrors(['product' => 'Produk yang sudah disetujui tidak bisa diedit.']);
        }

        $data = $this->validatedPayload($request);

        $newImagePath = $request->file('image')?->store('products/images', 'public');
        $newItineraryPath = $request->file('itinerary')?->store('products/itineraries', 'public');

        $oldImagePath = $this->storagePath($row->image_url);
        $oldItineraryPath = $this->storagePath($row->itinerary_url);

        try {
            DB::transaction(function () use ($request, $data, $row, $id, $newImagePath, $newItineraryPath) {
                $existingPublished = $this->decodeJson($row->published);

                $hotels = $request->exists('hotels')
                    ? $this->normalizeJsonArray($request->input('hotels'))
                    : $this->decodeJson($row->hotels);

                $hppBreakdown = $request->exists('hpp_breakdown')
                    ? $this->normalizeJsonArray($request->input('hpp_breakdown'))
                    : $this->decodeJson($row->hpp_breakdown);

                $filledSlot = $request->exists('filled_slot')
                    ? ($data['filled_slot'] ?? 0)
                    : (int) $row->filled_slot;

                DB::table('products')->where('id', $id)->update([
                    'title' => $data['title'],
                    'category' => $data['category'],
                    'duration_days' => $data['duration_days'],
                    'departure_date' => $data['departure_date'] ?? null,
                    'airline' => $data['airline'] ?? null,
                    'departure_city' => $data['departure_city'] ?? null,
                    'arrival_city' => $data['arrival_city'] ?? null,
                    'flight_code' => $data['flight_code'] ?? null,
                    'quota' => $data['quota'],
                    'filled_slot' => min($data['quota'], $filledSlot),
                    'hotels' => $this->encodeJson($hotels),
                    'hpp_breakdown' => $this->encodeJson($hppBreakdown),
                    'image_url' => $newImagePath
                        ? Storage::disk('public')->url($newImagePath)
                        : $row->image_url,
                    'itinerary_url' => $newItineraryPath
                        ? Storage::disk('public')->url($newItineraryPath)
                        : $row->itinerary_url,
                    'notes' => $data['notes'] ?? null,
                    'updated_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            if ($newImagePath) Storage::disk('public')->delete($newImagePath);
            if ($newItineraryPath) Storage::disk('public')->delete($newItineraryPath);

            throw $e;
        }

        if ($newImagePath && $oldImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        if ($newItineraryPath && $oldItineraryPath) {
            Storage::disk('public')->delete($oldItineraryPath);
        }

        return redirect()
            ->route('products.proposals.index')
            ->with('success', "Produk {$row->code} berhasil diperbarui.");
    }

    public function submit(int $id)
    {
        $row = DB::table('products')->where('id', $id)->first();

        abort_unless($row, 404);

        if (!in_array($row->status, ['draft', 'direvisi'], true)) {
            return back()->withErrors([
                'product' => 'Hanya status draft atau revisi yang bisa diajukan.',
            ]);
        }

        DB::table('products')->where('id', $id)->update([
            'status' => 'diajukan',
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('products.proposals.index')
            ->with('success', "Pengajuan {$row->code} dikirim ke antrean HPP.");
    }

    public function duplicate(Request $request, int $id)
    {
        $row = DB::table('products')->where('id', $id)->first();

        abort_unless($row, 404);

        $newCode = DB::transaction(function () use ($request, $row) {
            $code = $this->generateCode();
            $now = now();

            DB::table('products')->insert([
                'code' => $code,
                'title' => $row->title . ' (Salinan)',
                'category' => $row->category,
                'duration_days' => $row->duration_days,
                'departure_date' => $row->departure_date,
                'airline' => $row->airline,
                'departure_city' => $row->departure_city,
                'arrival_city' => $row->arrival_city,
                'flight_code' => $row->flight_code,
                'quota' => $row->quota,
                'filled_slot' => 0,
                'estimated_hpp' => $row->estimated_hpp,
                'hotels' => $row->hotels,
                'hpp_breakdown' => $row->hpp_breakdown,
                'image_url' => $row->image_url,
                'itinerary_url' => $row->itinerary_url,
                'status' => 'draft',
                'is_catalog_published' => false,
                'notes' => $row->notes,
                'created_by' => $request->user()?->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return $code;
        });

        return redirect()
            ->route('products.proposals.index')
            ->with('success', "Duplikat berhasil dibuat dengan kode {$newCode}.");
    }

    public function destroy(int $id)
    {
        $row = DB::table('products')->where('id', $id)->first();

        abort_unless($row, 404);

        if ($row->status === 'disetujui') {
            return back()->withErrors([
                'product' => 'Produk yang sudah disetujui tidak bisa dihapus.',
            ]);
        }

        DB::transaction(function () use ($id) {
            DB::table('products')->where('id', $id)->delete();
        });

        return redirect()
            ->route('products.proposals.index')
            ->with('success', "Pengajuan produk {$row->code} berhasil dihapus.");
    }

    private function validatedPayload(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => [
                'required',
                Rule::in(
                    DB::table('master_package_types')
                        ->where('is_active', true)
                        ->pluck('name')
                        ->unique()
                        ->values()
                        ->all()
                ),
            ],
            'duration_days' => ['required', 'integer', 'min:1', 'max:60'],
            'departure_date' => ['nullable', 'date'],
            'airline' => ['nullable', 'string', 'max:100'],
            'departure_city' => ['nullable', 'string', 'max:100'],
            'arrival_city' => ['nullable', 'string', 'max:100'],
            'flight_code' => ['nullable', 'string', 'max:40'],
            'quota' => ['required', 'integer', 'min:1', 'max:5000'],
            'filled_slot' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'estimated_hpp' => ['nullable', 'numeric', 'min:0'],
            'hpp_total' => ['nullable', 'numeric', 'min:0'],
            'price_infant' => ['nullable', 'numeric', 'min:0'],
            'price_quad' => ['nullable', 'numeric', 'min:0'],
            'price_triple' => ['nullable', 'numeric', 'min:0'],
            'price_double' => ['nullable', 'numeric', 'min:0'],
            'price_equipment' => ['nullable', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'itinerary' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'hotels' => ['nullable'],
            'hpp_breakdown' => ['nullable'],
            'published' => ['nullable', 'array'],
            'published.*.active' => ['nullable', 'boolean'],
            'published.*.url' => ['nullable', 'url', 'max:500'],
        ]);
    }

    private function normalizeJsonArray(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if ($raw === null || trim((string) $raw) === '') {
            return [];
        }

        if (!is_string($raw)) {
            throw ValidationException::withMessages([
                'hotels' => 'Format data harus berupa JSON Array.',
            ]);
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages([
                'hotels' => 'Format JSON tidak valid.',
            ]);
        }

        if (!is_array($decoded) || !array_is_list($decoded)) {
            throw ValidationException::withMessages([
                'hotels' => 'Data harus berupa JSON Array.',
            ]);
        }

        return $decoded;
    }

    private function decodeJson(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : [];
        } catch (JsonException) {
            return [];
        }
    }

    private function encodeJson(array $data): string
    {
        return json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
    }

    private function storagePath(?string $url): ?string
    {
        if (!$url) {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH);

        if (!$path) {
            return null;
        }

        $path = ltrim($path, '/');

        if (str_starts_with($path, 'storage/')) {
            return substr($path, strlen('storage/'));
        }

        return null;
    }

    private function generateCode(): string
    {
        do {
            $code = 'PRD-' . now()->format('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while (DB::table('products')->where('code', $code)->exists());

        return $code;
    }
}
