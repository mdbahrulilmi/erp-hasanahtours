<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MasterDataController extends Controller
{
    private array $config = [
        'airlines' => [
            'title' => 'Airlines',
            'table' => 'master_airlines',
            'columns' => ['name', 'is_active'],
            'labels' => ['Nama Maskapai', 'Status'],
        ],
        'countries' => [
            'title' => 'Negara',
            'table' => 'master_countries',
            'columns' => ['name', 'is_active'],
            'labels' => ['Nama Negara', 'Status'],
        ],
        'cities' => [
            'title' => 'Kota',
            'table' => 'master_cities',
            'columns' => ['name', 'is_active'],
            'labels' => ['Nama Kota', 'Status'],
        ],
        'departures' => [
            'title' => 'Keberangkatan',
            'table' => 'master_departures',
            'columns' => ['name', 'is_active'],
            'labels' => ['Titik Keberangkatan', 'Status'],
        ],
        'destinations' => [
            'title' => 'Tujuan',
            'table' => 'master_destinations',
            'columns' => ['name', 'is_active'],
            'labels' => ['Kota Tujuan', 'Status'],
        ],
        'hotels' => [
            'title' => 'Hotel',
            'table' => 'master_hotels',
            'columns' => ['name', 'distance', 'latitude', 'longitude', 'star', 'address', 'is_active'],
            'labels' => ['Nama Hotel', 'Jarak', 'Latitude', 'Longitude', 'Bintang', 'Alamat', 'Status'],
        ],
        'package-types' => [
            'title' => 'Tipe Paket',
            'table' => 'master_package_types',
            'columns' => ['name', 'type', 'is_active'],
            'labels' => ['Nama Paket', 'Tipe Paket', 'Status'],
        ],
    ];

    public function index(string $type)
    {
        abort_unless(isset($this->config[$type]), 404);
        $meta = $this->config[$type];

        $rows = DB::table($meta['table'])->orderByDesc('id')->paginate(15);

        return view('master.index', compact('type', 'meta', 'rows'));
    }

    public function store(Request $request, string $type)
    {
        abort_unless(isset($this->config[$type]), 404);
        $meta = $this->config[$type];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'distance' => ['nullable', 'string', 'max:50'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'star' => ['nullable', 'integer', 'min:1', 'max:5'],
            'address' => ['nullable', 'string'],
            'type' => ['required_if:type_required,1', 'nullable', 'string', 'max:100'],
            'bonus' => ['nullable', 'string', 'max:255'],
        ]);

        if ($type === 'package-types') {
            $request->validate(['type' => ['required', 'string', 'max:100']]);
        }

        $payload = array_intersect_key($validated, array_flip($meta['columns']));
        $payload['is_active'] = $request->boolean('is_active', true);
        $payload['created_at'] = now();
        $payload['updated_at'] = now();

        DB::table($meta['table'])->insert($payload);

        return back()->with('success', $meta['title'] . ' berhasil ditambahkan.');
    }

    public function destroy(string $type, int $id)
    {
        abort_unless(isset($this->config[$type]), 404);
        $meta = $this->config[$type];

        DB::table($meta['table'])->where('id', $id)->delete();

        return back()->with('success', $meta['title'] . ' berhasil dihapus.');
    }

    public function update(Request $request, string $type, int $id)
    {
        abort_unless(isset($this->config[$type]), 404);
        $meta = $this->config[$type];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'distance' => ['nullable', 'string', 'max:50'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'star' => ['nullable', 'integer', 'min:1', 'max:5'],
            'address' => ['nullable', 'string'],
            'bonus' => ['nullable', 'string', 'max:255'],
            'type' => $type === 'package-types' ? ['required', 'string', 'max:100'] : ['nullable', 'string', 'max:100'],
        ];

        $validated = $request->validate($rules);

        $payload = array_intersect_key($validated, array_flip($meta['columns']));
        $payload['is_active'] = $request->boolean('is_active');
        $payload['updated_at'] = now();

        DB::table($meta['table'])->where('id', $id)->update($payload);

        return back()->with('success', $meta['title'] . ' berhasil diperbarui.');
    }

    public function toggle(string $type, int $id)
    {
        abort_unless(isset($this->config[$type]), 404);
        $meta = $this->config[$type];

        $row = DB::table($meta['table'])->where('id', $id)->first();
        abort_unless($row, 404);

        DB::table($meta['table'])->where('id', $id)->update([
            'is_active' => ! (bool) $row->is_active,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Status ' . $meta['title'] . ' berhasil diubah.');
    }
}
