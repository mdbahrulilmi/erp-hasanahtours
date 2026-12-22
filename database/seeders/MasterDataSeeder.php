<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $airlines = [
            'Garuda Indonesia',
            'Saudi Arabian Airlines',
            'Emirates',
            'Qatar Airways',
            'Etihad Airways',
            'Lion Air',
            'Batik Air',
        ];

        foreach ($airlines as $name) {
            DB::table('master_airlines')->updateOrInsert(
                ['name' => $name],
                ['is_active' => true, 'updated_at' => $now, 'created_at' => $now]
            );
        }

        $countries = [
            'Indonesia',
            'Saudi Arabia',
            'United Arab Emirates',
            'Qatar',
        ];

        foreach ($countries as $name) {
            DB::table('master_countries')->updateOrInsert(
                ['name' => $name],
                ['is_active' => true, 'updated_at' => $now, 'created_at' => $now]
            );
        }

        $cities = [
            'Jakarta',
            'Surabaya',
            'Yogyakarta',
            'Semarang',
            'Bandung',
            'Makkah',
            'Madinah',
            'Jeddah',
        ];

        foreach ($cities as $name) {
            DB::table('master_cities')->updateOrInsert(
                ['name' => $name],
                ['is_active' => true, 'updated_at' => $now, 'created_at' => $now]
            );
        }

        $departures = [
            'Jakarta',
            'Surabaya',
            'Yogyakarta',
            'Semarang',
            'Bandung',
        ];

        foreach ($departures as $name) {
            DB::table('master_departures')->updateOrInsert(
                ['name' => $name],
                ['is_active' => true, 'updated_at' => $now, 'created_at' => $now]
            );
        }

        $destinations = [
            'Jeddah',
            'Madinah',
        ];

        foreach ($destinations as $name) {
            DB::table('master_destinations')->updateOrInsert(
                ['name' => $name],
                ['is_active' => true, 'updated_at' => $now, 'created_at' => $now]
            );
        }

        $cityIds = DB::table('master_cities')
            ->pluck('id', 'name');

        $hotels = [
            [
                'name' => 'Hotel Makkah Contoh 1',
                'city' => 'Makkah',
                'distance' => '300 meter',
                'star' => 5,
            ],
            [
                'name' => 'Hotel Makkah Contoh 2',
                'city' => 'Makkah',
                'distance' => '500 meter',
                'star' => 4,
            ],
            [
                'name' => 'Hotel Makkah Contoh 3',
                'city' => 'Makkah',
                'distance' => '700 meter',
                'star' => 3,
            ],
            [
                'name' => 'Hotel Madinah Contoh 1',
                'city' => 'Madinah',
                'distance' => '200 meter',
                'star' => 5,
            ],
            [
                'name' => 'Hotel Madinah Contoh 2',
                'city' => 'Madinah',
                'distance' => '400 meter',
                'star' => 4,
            ],
            [
                'name' => 'Hotel Madinah Contoh 3',
                'city' => 'Madinah',
                'distance' => '600 meter',
                'star' => 3,
            ],
            [
                'name' => 'Hotel Jeddah Contoh 1',
                'city' => 'Jeddah',
                'distance' => '1 km',
                'star' => 4,
            ],
            [
                'name' => 'Hotel Jeddah Contoh 2',
                'city' => 'Jeddah',
                'distance' => '2 km',
                'star' => 3,
            ],
        ];

        foreach ($hotels as $hotel) {
            DB::table('master_hotels')->updateOrInsert(
                [
                    'name' => $hotel['name'],
                    'city_id' => $cityIds[$hotel['city']],
                ],
                [
                    'distance' => $hotel['distance'],
                    'star' => $hotel['star'],
                    'latitude' => null,
                    'longitude' => null,
                    'address' => null,
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        $packageTypes = [
            [
                'name' => 'Umrah',
                'type' => 'umrah',
            ],
            [
                'name' => 'Haji Khusus',
                'type' => 'haji',
            ],
            [
                'name' => 'Wisata Halal',
                'type' => 'wisata',
            ],
        ];

        foreach ($packageTypes as $packageType) {
            DB::table('master_package_types')->updateOrInsert(
                ['name' => $packageType['name']],
                [
                    'type' => $packageType['type'],
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }
}
